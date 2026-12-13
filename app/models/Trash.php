<?php
// Éléments supprimés logiquement, et suppression définitive (administrateur seulement).
// Règle pour les données liées : BLOCAGE, sauf les lignes d'une location qui sont effacées avec elle.
// Voir docs/suppression.md.
class Trash
{
    // type dans l'adresse => [table, libellé]
    public const TYPES = [
        'clients'    => ['customers', 'Client'],
        'produits'   => ['products', 'Produit'],
        'categories' => ['categories', 'Catégorie'],
        'commandes'  => ['orders', 'Location'],
    ];

    /** Type dans l'adresse => type d'élément du journal (audit_logs.target_type) */
    public const LOG_TYPES = ['clients' => 'client', 'produits' => 'produit', 'categories' => 'categorie', 'commandes' => 'location'];

    /**
     * Tous les éléments supprimés logiquement, par type (4 requêtes, quel que soit le nombre de lignes),
     * avec l'auteur de la suppression retrouvé dans le journal (sous-requête : pas de N+1).
     */
    public static function all(): array
    {
        $by = fn (string $logType, string $alias) => "(SELECT u.name FROM audit_logs a JOIN users u ON u.id = a.user_id
                 WHERE a.action = 'suppression_logique' AND a.target_type = '$logType' AND a.target_id = $alias.id
                 ORDER BY a.id DESC LIMIT 1) AS deleted_by";
        return [
            'clients' => db()->query(
                "SELECT c.id, c.last_name || ' ' || c.first_name || ' (permis ' || c.license_number || ')' AS label, c.deleted_at, {$by('client', 'c')}
                 FROM customers c WHERE c.deleted_at IS NOT NULL ORDER BY c.deleted_at DESC"
            )->fetchAll(),
            'produits' => db()->query(
                "SELECT p.id, p.name || COALESCE(' (' || p.plate || ')', '') AS label, p.deleted_at, {$by('produit', 'p')}
                 FROM products p WHERE p.deleted_at IS NOT NULL ORDER BY p.deleted_at DESC"
            )->fetchAll(),
            'categories' => db()->query(
                "SELECT g.id, g.name AS label, g.deleted_at, {$by('categorie', 'g')}
                 FROM categories g WHERE g.deleted_at IS NOT NULL ORDER BY g.deleted_at DESC"
            )->fetchAll(),
            'commandes' => db()->query(
                "SELECT o.id, 'N° ' || o.id || ' — ' || c.last_name || ' ' || c.first_name || ' (' || o.start_date || ')' AS label,
                        o.deleted_at, {$by('location', 'o')}
                 FROM orders o JOIN customers c ON c.id = o.customer_id
                 WHERE o.deleted_at IS NOT NULL ORDER BY o.deleted_at DESC"
            )->fetchAll(),
        ];
    }

    /** Un élément supprimé logiquement, ou null. */
    public static function find(string $type, int $id): ?array
    {
        foreach (self::all()[$type] ?? [] as $row) {
            if ((int) $row['id'] === $id) {
                return $row;
            }
        }
        return null;
    }

    /**
     * Raison pour laquelle la suppression définitive est refusée, ou null si elle est possible.
     * Les données liées ne sont jamais effacées en cascade, sauf les lignes d'une location.
     */
    public static function blocker(string $type, int $id): ?string
    {
        $count = function (string $sql) use ($id): int {
            $stmt = db()->prepare($sql);
            $stmt->execute([$id]);
            return (int) $stmt->fetchColumn();
        };

        switch ($type) {
            case 'clients':
                $n = $count('SELECT COUNT(*) FROM orders WHERE customer_id = ?');
                return $n > 0 ? "Ce client figure sur $n location(s). Elles font partie de l'historique : le client ne peut pas être effacé." : null;
            case 'produits':
                $n = $count('SELECT COUNT(DISTINCT order_id) FROM order_lines WHERE product_id = ?');
                return $n > 0 ? "Ce produit figure sur $n location(s). Elles font partie de l'historique : le produit ne peut pas être effacé." : null;
            case 'categories':
                $n = $count('SELECT COUNT(*) FROM products WHERE category_id = ?');
                return $n > 0 ? "$n produit(s), supprimé(s) ou non, sont encore rattachés à cette catégorie. Effacez-les ou changez leur catégorie d'abord." : null;
            case 'commandes':
                return null; // ses lignes sont effacées avec elle
        }
        return 'Type inconnu.';
    }

    /** Suppression définitive (DELETE). Retourne false si l'élément n'est pas dans la corbeille ou est bloqué. */
    public static function purge(string $type, int $id): bool
    {
        if (!isset(self::TYPES[$type]) || self::find($type, $id) === null || self::blocker($type, $id) !== null) {
            return false;
        }
        $table = self::TYPES[$type][0]; // nom de table issu de la liste blanche ci-dessus
        $pdo = db();
        $pdo->beginTransaction();
        try {
            if ($type === 'commandes') {
                // Cascade volontaire : une ligne de location n'a pas de sens sans sa location
                $pdo->prepare('DELETE FROM order_lines WHERE order_id = ?')->execute([$id]);
                $pdo->prepare('DELETE FROM order_status_history WHERE order_id = ?')->execute([$id]);
            }
            $stmt = $pdo->prepare("DELETE FROM $table WHERE id = ? AND deleted_at IS NOT NULL");
            $stmt->execute([$id]);
            $pdo->commit();
            return $stmt->rowCount() === 1;
        } catch (PDOException $e) {
            $pdo->rollBack();
            if ($e->getCode() === '23000') {
                return false; // la clé étrangère (ON DELETE RESTRICT) a bloqué : dernier filet de sécurité
            }
            throw $e;
        }
    }

    // --- Restauration (niveau 3, partie 2) ---
    // Règle pour les données liées : PAS de restauration en cascade.
    // - Restaurer un élément ne restaure jamais ce qui dépend de lui (un client restauré ne ramène pas ses locations supprimées).
    // - Un élément ne peut pas revenir si un élément dont IL dépend est encore à la corbeille
    //   (produit dont la catégorie est supprimée, location dont le client ou un produit est supprimé) :
    //   il faut restaurer le parent d'abord. On ne crée jamais un élément « actif » qui pointe vers un élément supprimé.
    // - Un élément ne peut pas revenir s'il entre en conflit avec un élément actif (même permis, même immatriculation, même nom).

    /** Raison pour laquelle la restauration est refusée, ou null si elle est possible. */
    public static function restoreBlocker(string $type, int $id): ?string
    {
        $one = function (string $sql, array $args) {
            $stmt = db()->prepare($sql);
            $stmt->execute($args);
            return $stmt->fetch() ?: null;
        };
        switch ($type) {
            case 'clients':
                $other = $one('SELECT o.last_name, o.first_name FROM customers c JOIN customers o
                               ON o.license_number = c.license_number AND o.id <> c.id AND o.deleted_at IS NULL WHERE c.id = ?', [$id]);
                return $other ? 'un client actif (' . $other['last_name'] . ' ' . $other['first_name'] . ') a déjà ce numéro de permis.' : null;
            case 'categories':
                $other = $one('SELECT o.id FROM categories c JOIN categories o
                               ON lower(o.name) = lower(c.name) AND o.id <> c.id AND o.deleted_at IS NULL WHERE c.id = ?', [$id]);
                return $other ? 'une catégorie active porte déjà ce nom.' : null;
            case 'produits':
                $cat = $one('SELECT g.name FROM products p JOIN categories g ON g.id = p.category_id
                             WHERE p.id = ? AND g.deleted_at IS NOT NULL', [$id]);
                if ($cat) {
                    return 'sa catégorie « ' . $cat['name'] . ' » est elle aussi à la corbeille : restaurez-la d\'abord.';
                }
                $other = $one('SELECT o.name FROM products p JOIN products o
                               ON upper(o.plate) = upper(p.plate) AND o.id <> p.id AND o.deleted_at IS NULL WHERE p.id = ?', [$id]);
                return $other ? 'un véhicule actif (' . $other['name'] . ') a déjà cette immatriculation.' : null;
            case 'commandes':
                $c = $one('SELECT c.last_name, c.first_name FROM orders o JOIN customers c ON c.id = o.customer_id
                           WHERE o.id = ? AND c.deleted_at IS NOT NULL', [$id]);
                if ($c) {
                    return 'son client (' . $c['last_name'] . ' ' . $c['first_name'] . ') est à la corbeille : restaurez-le d\'abord.';
                }
                $p = $one('SELECT p.name FROM order_lines l JOIN products p ON p.id = l.product_id
                           WHERE l.order_id = ? AND p.deleted_at IS NOT NULL LIMIT 1', [$id]);
                return $p ? 'le produit « ' . $p['name'] . ' » de cette location est à la corbeille : restaurez-le d\'abord.' : null;
        }
        return 'Type inconnu.';
    }

    /** Restaure l'élément (deleted_at remis à NULL). Retourne false s'il n'est pas (ou plus) dans la corbeille. */
    public static function restore(string $type, int $id): bool
    {
        if (!isset(self::TYPES[$type]) || self::restoreBlocker($type, $id) !== null) {
            return false;
        }
        $table = self::TYPES[$type][0]; // nom de table issu de la liste blanche
        try {
            $stmt = db()->prepare("UPDATE $table SET deleted_at = NULL WHERE id = ? AND deleted_at IS NOT NULL");
            $stmt->execute([$id]);
            return $stmt->rowCount() === 1;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                return false; // index unique (permis, immatriculation, nom) : dernier filet de sécurité
            }
            throw $e;
        }
    }

    /** Nombre total d'éléments dans la corbeille (affiché dans le menu). */
    public static function count(): int
    {
        return (int) db()->query(
            'SELECT (SELECT COUNT(*) FROM customers WHERE deleted_at IS NOT NULL) + (SELECT COUNT(*) FROM products WHERE deleted_at IS NOT NULL)
                  + (SELECT COUNT(*) FROM categories WHERE deleted_at IS NOT NULL) + (SELECT COUNT(*) FROM orders WHERE deleted_at IS NOT NULL)'
        )->fetchColumn();
    }
}

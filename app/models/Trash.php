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

    /** Tous les éléments supprimés logiquement, par type (4 requêtes, quel que soit le nombre de lignes). */
    public static function all(): array
    {
        return [
            'clients' => db()->query(
                "SELECT id, last_name || ' ' || first_name AS label, deleted_at FROM customers
                 WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC"
            )->fetchAll(),
            'produits' => db()->query(
                "SELECT id, name || COALESCE(' (' || plate || ')', '') AS label, deleted_at FROM products
                 WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC"
            )->fetchAll(),
            'categories' => db()->query(
                "SELECT id, name AS label, deleted_at FROM categories
                 WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC"
            )->fetchAll(),
            'commandes' => db()->query(
                "SELECT o.id, 'N° ' || o.id || ' — ' || c.last_name || ' ' || c.first_name || ' (' || o.start_date || ')' AS label,
                        o.deleted_at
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
}

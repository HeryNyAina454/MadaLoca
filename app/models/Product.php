<?php
// Accès aux données des produits : véhicules et options (requêtes préparées uniquement)
class Product
{
    public const PER_PAGE = 10;

    public const KINDS = ['vehicule' => 'Véhicule', 'option' => 'Option'];
    public const STATUSES = ['disponible' => 'Disponible', 'maintenance' => 'En maintenance'];

    public const MAX_PRICE = 10000000; // 10 millions d'Ariary par jour : au-delà, c'est une erreur de saisie
    public const MAX_STOCK = 999;

    // Nombre d'exemplaires disponibles MAINTENANT, calculé par la base (expression réutilisée par la liste et
    // par le tableau de bord : les deux affichent donc le même nombre). Sont indisponibles :
    // - les exemplaires d'une location « en cours » (sortis, même si le retour est en retard),
    // - ceux d'une location « réservée » dont la période contient aujourd'hui,
    // - tout le stock d'un produit en maintenance.
    // Le paramètre :today (date du jour) doit être lié par la requête qui utilise l'expression.
    public const AVAILABLE_SQL = "(CASE WHEN p.status = 'maintenance' THEN 0 ELSE p.stock - COALESCE((
            SELECT SUM(l.quantity) FROM order_lines l JOIN orders o ON o.id = l.order_id
            WHERE l.product_id = p.id AND o.deleted_at IS NULL
              AND (o.status = 'en_cours' OR (o.status = 'reservee' AND o.start_date <= :today AND o.end_date >= :today))
        ), 0) END)";

    /** Condition « stock bas » : un seuil est défini et le disponible est inférieur ou égal au seuil. */
    public const LOW_STOCK_SQL = 'p.low_stock_threshold IS NOT NULL AND ' . self::AVAILABLE_SQL . ' <= p.low_stock_threshold';

    // Colonnes de tri autorisées (liste blanche)
    public const SORTS = [
        'nom'       => 'p.name',
        'categorie' => 'c.name',
        'prix'      => 'p.daily_price',
        'stock'     => 'p.stock',
        'etat'      => 'p.status',
    ];

    /**
     * Liste filtrée, triée et paginée côté serveur, avec le nom de la catégorie (jointure : pas de N+1).
     * $f : q (nom ou immatriculation), categorie, type, etat.
     */
    public static function search(array $f, string $sortKey, string $dir, int $page): array
    {
        $where = ['p.deleted_at IS NULL'];
        $params = [];
        if (($f['q'] ?? '') !== '') {
            $where[] = "(p.name LIKE :q ESCAPE '\\' OR p.plate LIKE :q ESCAPE '\\')";
            $params[':q'] = like_pattern($f['q']);
        }
        if (($f['categorie'] ?? '') !== '') {
            $where[] = 'p.category_id = :cat';
            $params[':cat'] = (int) $f['categorie'];
        }
        if (($f['type'] ?? '') !== '') {
            $where[] = 'p.kind = :kind';
            $params[':kind'] = $f['type'];
        }
        if (($f['etat'] ?? '') !== '') {
            $where[] = 'p.status = :status';
            $params[':status'] = $f['etat'];
        }
        if (($f['alerte'] ?? '') === 'stock_bas') {
            $where[] = self::LOW_STOCK_SQL;
        }
        $where = implode(' AND ', $where);
        $params[':today'] = date('Y-m-d');
        $from = 'FROM products p JOIN categories c ON c.id = p.category_id';

        $count = db()->prepare("SELECT COUNT(*) $from WHERE $where");
        $count->execute(str_contains($where, ':today') ? $params : array_diff_key($params, [':today' => 1]));
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, $page), $pages);

        $column = self::SORTS[$sortKey] ?? self::SORTS['nom'];
        $direction = $dir === 'desc' ? 'DESC' : 'ASC';

        $stmt = db()->prepare(
            "SELECT p.*, c.name AS category_name, " . self::AVAILABLE_SQL . " AS available_now $from WHERE $where
             ORDER BY $column $direction, p.id ASC
             LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $name => $value) {
            $stmt->bindValue($name, $value);
        }
        $stmt->bindValue(':limit', self::PER_PAGE, PDO::PARAM_INT);
        $stmt->bindValue(':offset', ($page - 1) * self::PER_PAGE, PDO::PARAM_INT);
        $stmt->execute();

        return [$stmt->fetchAll(), $total, $page, $pages];
    }

    public static function find(int $id): ?array
    {
        $stmt = db()->prepare(
            'SELECT p.*, c.name AS category_name
             FROM products p JOIN categories c ON c.id = p.category_id
             WHERE p.id = ? AND p.deleted_at IS NULL'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function plateTaken(string $plate, ?int $exceptId = null): bool
    {
        $stmt = db()->prepare(
            'SELECT COUNT(*) FROM products WHERE upper(plate) = upper(?) AND deleted_at IS NULL AND id != ?'
        );
        $stmt->execute([$plate, $exceptId ?? 0]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** Nettoie et valide les champs reçus. Retourne [valeurs nettoyées, erreurs par champ]. */
    public static function validate(array $input, ?int $exceptId = null): array
    {
        $v = [];
        foreach (['name', 'kind', 'category_id', 'plate', 'daily_price', 'stock', 'status', 'low_stock_threshold'] as $field) {
            $v[$field] = trim((string) ($input[$field] ?? ''));
        }
        $v['plate'] = strtoupper(preg_replace('/\s+/', ' ', $v['plate']));
        $errors = [];

        if (str_len($v['name']) < 2 || str_len($v['name']) > 100) {
            $errors['name'] = 'Le nom doit contenir entre 2 et 100 caractères.';
        }

        if (!isset(self::KINDS[$v['kind']])) {
            $errors['kind'] = 'Choisissez « Véhicule » ou « Option ».';
        }

        if (!ctype_digit($v['category_id']) || Category::find((int) $v['category_id']) === null) {
            $errors['category_id'] = 'Choisissez une catégorie dans la liste.';
        }

        if ($v['kind'] === 'vehicule') {
            if ($v['plate'] === '') {
                $errors['plate'] = "L'immatriculation est obligatoire pour un véhicule.";
            } elseif (!preg_match('/^[A-Z0-9 -]{4,15}$/', $v['plate'])) {
                $errors['plate'] = "L'immatriculation ne contient que des lettres, des chiffres, des espaces ou des tirets (4 à 15 caractères, exemple : 1234 TAA).";
            } elseif (self::plateTaken($v['plate'], $exceptId)) {
                $errors['plate'] = 'Cette immatriculation est déjà utilisée par un autre véhicule.';
            }
        } else {
            $v['plate'] = ''; // une option n'a pas d'immatriculation
        }

        // Nombres entiers uniquement : « 12,5 » ou « -3 » sont refusés
        if (!preg_match('/^\d{1,9}$/', $v['daily_price']) || (int) $v['daily_price'] > self::MAX_PRICE) {
            $errors['daily_price'] = 'Le prix par jour est un nombre entier d\'Ariary, entre 0 et ' . number_format(self::MAX_PRICE, 0, ',', ' ') . '.';
        }

        if (!preg_match('/^\d{1,4}$/', $v['stock']) || (int) $v['stock'] > self::MAX_STOCK) {
            $errors['stock'] = 'Le stock est un nombre entier entre 0 et ' . self::MAX_STOCK . '.';
        } elseif ($v['kind'] === 'vehicule' && (int) $v['stock'] > 1) {
            $errors['stock'] = 'Un véhicule correspond à une seule immatriculation : son stock vaut 0 ou 1.';
        }

        if (!isset(self::STATUSES[$v['status']])) {
            $errors['status'] = 'Choisissez un état dans la liste.';
        }

        // Seuil d'alerte facultatif : vide = pas d'alerte
        if ($v['low_stock_threshold'] !== '' && (!preg_match('/^\d{1,4}$/', $v['low_stock_threshold']) || (int) $v['low_stock_threshold'] > self::MAX_STOCK)) {
            $errors['low_stock_threshold'] = 'Le seuil d\'alerte est un nombre entier entre 0 et ' . self::MAX_STOCK . ', ou vide pour ne pas avoir d\'alerte.';
        }

        return [$v, $errors];
    }

    private static function params(array $v): array
    {
        return [
            (int) $v['category_id'], $v['kind'], $v['name'],
            $v['plate'] === '' ? null : $v['plate'],
            (int) $v['daily_price'], (int) $v['stock'], $v['status'],
            $v['low_stock_threshold'] === '' ? null : (int) $v['low_stock_threshold'],
        ];
    }

    public static function create(array $v): int
    {
        $stmt = db()->prepare(
            'INSERT INTO products (category_id, kind, name, plate, daily_price, stock, status, low_stock_threshold)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute(self::params($v));
        return (int) db()->lastInsertId();
    }

    public static function update(int $id, array $v): void
    {
        $stmt = db()->prepare(
            'UPDATE products
             SET category_id = ?, kind = ?, name = ?, plate = ?, daily_price = ?, stock = ?, status = ?, low_stock_threshold = ?
             WHERE id = ? AND deleted_at IS NULL'
        );
        $stmt->execute(array_merge(self::params($v), [$id]));
    }

    // --- Suppression ---

    /** Le produit figure-t-il sur une location en brouillon, réservée ou en cours ? */
    public static function inActiveOrders(int $id): bool
    {
        $stmt = db()->prepare(
            "SELECT COUNT(*) FROM order_lines l JOIN orders o ON o.id = l.order_id
             WHERE l.product_id = ? AND o.deleted_at IS NULL AND o.status IN ('brouillon', 'reservee', 'en_cours')"
        );
        $stmt->execute([$id]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** Suppression logique : le produit disparaît des listes, les anciennes locations le gardent. */
    public static function softDelete(int $id): void
    {
        db()->prepare('UPDATE products SET deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL')
            ->execute([$id]);
    }
}

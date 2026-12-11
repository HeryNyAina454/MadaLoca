<?php
// Accès aux données des clients (requêtes préparées uniquement)
class Customer
{
    public const PER_PAGE = 5;

    // Colonnes de tri autorisées : le nom reçu dans l'adresse est traduit, jamais copié dans le SQL
    public const SORTS = [
        'nom'      => 'last_name',
        'prenom'   => 'first_name',
        'creation' => 'created_at',
    ];

    public const ACTIVE_ORDER_STATUSES = ['reservee', 'en_cours'];

    /** Liste paginée : [lignes, total de lignes, page réelle, nombre de pages]. */
    public static function paginate(string $q, string $sortKey, string $dir, int $page): array
    {
        $where = 'deleted_at IS NULL';
        $params = [];
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where .= " AND (first_name LIKE :q ESCAPE '\\' OR last_name LIKE :q ESCAPE '\\'
                        OR phone LIKE :q ESCAPE '\\' OR license_number LIKE :q ESCAPE '\\')";
            $params[':q'] = $like;
        }

        $count = db()->prepare("SELECT COUNT(*) FROM customers WHERE $where");
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, $page), $pages);

        $column = self::SORTS[$sortKey] ?? self::SORTS['nom'];
        $direction = $dir === 'desc' ? 'DESC' : 'ASC';

        // id en second critère : l'ordre reste stable quand deux lignes ont la même valeur
        $stmt = db()->prepare(
            "SELECT * FROM customers WHERE $where
             ORDER BY $column $direction, id ASC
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
        $stmt = db()->prepare('SELECT * FROM customers WHERE id = ? AND deleted_at IS NULL');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** Locations du client avec leur total, en une seule requête (pas de N+1). */
    public static function orders(int $customerId): array
    {
        $stmt = db()->prepare(
            "SELECT o.id, o.start_date, o.end_date, o.status,
                    COALESCE(SUM(l.unit_price * l.quantity), 0)
                      * (CAST(julianday(o.end_date) - julianday(o.start_date) AS INTEGER) + 1) AS total
             FROM orders o
             LEFT JOIN order_lines l ON l.order_id = o.id
             WHERE o.customer_id = ? AND o.deleted_at IS NULL
             GROUP BY o.id
             ORDER BY o.start_date DESC, o.id DESC"
        );
        $stmt->execute([$customerId]);
        return $stmt->fetchAll();
    }

    public static function hasActiveOrders(int $customerId): bool
    {
        $marks = implode(',', array_fill(0, count(self::ACTIVE_ORDER_STATUSES), '?'));
        $stmt = db()->prepare(
            "SELECT COUNT(*) FROM orders WHERE customer_id = ? AND deleted_at IS NULL AND status IN ($marks)"
        );
        $stmt->execute(array_merge([$customerId], self::ACTIVE_ORDER_STATUSES));
        return (int) $stmt->fetchColumn() > 0;
    }

    public static function licenseTaken(string $license, ?int $exceptId = null): bool
    {
        $stmt = db()->prepare(
            'SELECT COUNT(*) FROM customers WHERE license_number = ? AND deleted_at IS NULL AND id != ?'
        );
        $stmt->execute([$license, $exceptId ?? 0]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** Nettoie et valide les champs reçus. Retourne [valeurs nettoyées, erreurs par champ]. */
    public static function validate(array $input, ?int $exceptId = null): array
    {
        $v = [];
        foreach (['first_name', 'last_name', 'phone', 'email', 'address', 'license_number'] as $field) {
            $v[$field] = trim((string) ($input[$field] ?? ''));
        }
        $errors = [];

        if ($v['first_name'] === '') {
            $errors['first_name'] = 'Le prénom est obligatoire.';
        } elseif (str_len($v['first_name']) > 100) {
            $errors['first_name'] = 'Le prénom ne doit pas dépasser 100 caractères.';
        }

        if ($v['last_name'] === '') {
            $errors['last_name'] = 'Le nom est obligatoire.';
        } elseif (str_len($v['last_name']) > 100) {
            $errors['last_name'] = 'Le nom ne doit pas dépasser 100 caractères.';
        }

        if ($v['phone'] === '') {
            $errors['phone'] = 'Le numéro de téléphone est obligatoire.';
        } elseif (!preg_match('/^[0-9+().\s-]+$/', $v['phone']) || str_len($v['phone']) > 30) {
            $errors['phone'] = 'Le téléphone ne doit contenir que des chiffres, des espaces et les signes + ( ) . - (30 caractères au plus).';
        }

        if ($v['email'] !== '' && !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = "L'adresse e-mail n'est pas valide (exemple : nom@exemple.mg).";
        }

        if (str_len($v['address']) > 255) {
            $errors['address'] = "L'adresse ne doit pas dépasser 255 caractères.";
        }

        if ($v['license_number'] === '') {
            $errors['license_number'] = 'Le numéro de permis est obligatoire.';
        } elseif (str_len($v['license_number']) > 50) {
            $errors['license_number'] = 'Le numéro de permis ne doit pas dépasser 50 caractères.';
        } elseif (self::licenseTaken($v['license_number'], $exceptId)) {
            $errors['license_number'] = 'Ce numéro de permis est déjà enregistré pour un autre client.';
        }

        return [$v, $errors];
    }

    public static function create(array $v): int
    {
        $stmt = db()->prepare(
            'INSERT INTO customers (first_name, last_name, phone, email, address, license_number)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $v['first_name'], $v['last_name'], $v['phone'],
            $v['email'] === '' ? null : $v['email'],
            $v['address'] === '' ? null : $v['address'],
            $v['license_number'],
        ]);
        return (int) db()->lastInsertId();
    }

    public static function update(int $id, array $v): void
    {
        $stmt = db()->prepare(
            "UPDATE customers
             SET first_name = ?, last_name = ?, phone = ?, email = ?, address = ?,
                 license_number = ?, updated_at = CURRENT_TIMESTAMP
             WHERE id = ? AND deleted_at IS NULL"
        );
        $stmt->execute([
            $v['first_name'], $v['last_name'], $v['phone'],
            $v['email'] === '' ? null : $v['email'],
            $v['address'] === '' ? null : $v['address'],
            $v['license_number'], $id,
        ]);
    }

    /** Suppression logique : la ligne reste en base pour garder l'historique. */
    public static function softDelete(int $id): void
    {
        $stmt = db()->prepare('UPDATE customers SET deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL');
        $stmt->execute([$id]);
    }
}

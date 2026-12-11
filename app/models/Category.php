<?php
// Accès aux données des catégories (requêtes préparées uniquement)
class Category
{
    /** Toutes les catégories avec leur nombre de produits (une seule requête, pas de N+1). */
    public static function allWithCounts(): array
    {
        return db()->query(
            "SELECT c.*, COUNT(p.id) AS product_count
             FROM categories c
             LEFT JOIN products p ON p.category_id = c.id AND p.deleted_at IS NULL
             WHERE c.deleted_at IS NULL
             GROUP BY c.id
             ORDER BY c.name"
        )->fetchAll();
    }

    /** Liste simple pour les menus déroulants : [id => nom]. */
    public static function options(): array
    {
        $rows = db()->query('SELECT id, name FROM categories WHERE deleted_at IS NULL ORDER BY name')->fetchAll();
        return array_column($rows, 'name', 'id');
    }

    public static function find(int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM categories WHERE id = ? AND deleted_at IS NULL');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function nameTaken(string $name, ?int $exceptId = null): bool
    {
        $stmt = db()->prepare('SELECT COUNT(*) FROM categories WHERE lower(name) = lower(?) AND deleted_at IS NULL AND id != ?');
        $stmt->execute([$name, $exceptId ?? 0]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** Retourne [valeurs nettoyées, erreurs par champ]. */
    public static function validate(array $input, ?int $exceptId = null): array
    {
        $v = [
            'name'        => trim((string) ($input['name'] ?? '')),
            'description' => trim((string) ($input['description'] ?? '')),
        ];
        $errors = [];

        if (str_len($v['name']) < 2 || str_len($v['name']) > 60) {
            $errors['name'] = 'Le nom doit contenir entre 2 et 60 caractères.';
        } elseif (self::nameTaken($v['name'], $exceptId)) {
            $errors['name'] = 'Une catégorie porte déjà ce nom.';
        }

        if (str_len($v['description']) > 255) {
            $errors['description'] = 'La description ne doit pas dépasser 255 caractères.';
        }

        return [$v, $errors];
    }

    public static function create(array $v): int
    {
        $stmt = db()->prepare('INSERT INTO categories (name, description) VALUES (?, ?)');
        $stmt->execute([$v['name'], $v['description'] === '' ? null : $v['description']]);
        return (int) db()->lastInsertId();
    }

    public static function update(int $id, array $v): void
    {
        $stmt = db()->prepare('UPDATE categories SET name = ?, description = ? WHERE id = ? AND deleted_at IS NULL');
        $stmt->execute([$v['name'], $v['description'] === '' ? null : $v['description'], $id]);
    }

    // --- Suppression ---

    /** Nombre de produits (non supprimés) encore rangés dans la catégorie. */
    public static function activeProductCount(int $id): int
    {
        $stmt = db()->prepare('SELECT COUNT(*) FROM products WHERE category_id = ? AND deleted_at IS NULL');
        $stmt->execute([$id]);
        return (int) $stmt->fetchColumn();
    }

    /** Suppression logique : refusée tant que des produits utilisent la catégorie. */
    public static function softDelete(int $id): void
    {
        db()->prepare('UPDATE categories SET deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL')
            ->execute([$id]);
    }
}

<?php
// Locations (commandes) et leurs lignes (requêtes préparées uniquement)
class Order
{
    public const PER_PAGE = 10;
    public const MAX_DAYS = 90;     // durée maximale d'une location
    public const MAX_QTY = 99;      // quantité maximale sur une ligne

    // Libellés des statuts (correspondance avec la fiche : draft, validated, delivered, cancelled)
    public const STATUSES = [
        'brouillon' => 'Brouillon',   // draft
        'reservee'  => 'Réservée',    // validated
        'en_cours'  => 'En cours',    // delivered : le véhicule est remis au client
        'rendue'    => 'Rendue',      // le véhicule est revenu (location terminée)
        'annulee'   => 'Annulée',     // cancelled
    ];

    // Groupes de statuts utilisés à la fois par le filtre de la liste et par le tableau de bord
    public const STATUS_GROUPS = [
        'ca'      => ['label' => 'Comptées dans le chiffre d\'affaires (réservée, en cours, rendue)',
                      'statuses' => ['reservee', 'en_cours', 'rendue']],
        'attente' => ['label' => 'En attente (brouillon, réservée)',
                      'statuses' => ['brouillon', 'reservee']],
    ];

    // Changements de statut autorisés : statut actuel => [nouveau statut => libellé du bouton]
    public const TRANSITIONS = [
        'brouillon' => ['reservee' => 'Valider la réservation', 'annulee' => 'Annuler la location'],
        'reservee'  => ['en_cours' => 'Remettre le véhicule',   'annulee' => 'Annuler la location'],
        'en_cours'  => ['rendue'   => 'Enregistrer le retour'],
        'rendue'    => [],
        'annulee'   => [],
    ];

    // Location en retard (calculé par la base, même condition pour l'alerte et pour la liste filtrée) :
    // - « en cours » dont la date de fin est passée : le véhicule n'est pas rentré ;
    // - « réservée » dont la date de début est passée : le véhicule n'a pas été remis (client absent ou oubli de saisie).
    public const LATE_SQL = "((o.status = 'en_cours' AND o.end_date < :today) OR (o.status = 'reservee' AND o.start_date < :today))";

    /** Même règle en PHP, pour signaler une ligne de la liste. */
    public static function isLate(array $o): bool
    {
        $today = date('Y-m-d');
        return ($o['status'] === 'en_cours' && $o['end_date'] < $today) || ($o['status'] === 'reservee' && $o['start_date'] < $today);
    }

    // Statuts où les lignes et les dates peuvent encore changer
    public const EDITABLE_STATUSES = ['brouillon', 'reservee'];

    // Statuts qui bloquent un véhicule ou une option sur la période (un brouillon ne bloque rien)
    public const BLOCKING_STATUSES = ['reservee', 'en_cours'];

    public const MANAGER_ROLES = ['gestionnaire', 'administrateur'];

    // --- Droits (vérifiés côté serveur, dans le contrôleur) ---

    /** Modifier les lignes et les dates : sa propre location pour l'utilisateur, toutes pour le gestionnaire. */
    public static function canEdit(array $order, array $user): bool
    {
        if (!in_array($order['status'], self::EDITABLE_STATUSES, true)) {
            return false;
        }
        return in_array($user['role'], self::MANAGER_ROLES, true) || (int) $order['user_id'] === (int) $user['id'];
    }

    /** Changer le statut : l'annulation est réservée au gestionnaire et à l'administrateur. */
    public static function canChangeStatus(array $order, array $user, string $to): bool
    {
        if (!isset(self::TRANSITIONS[$order['status']][$to])) {
            return false;
        }
        $isManager = in_array($user['role'], self::MANAGER_ROLES, true);
        if ($to === 'annulee') {
            return $isManager;
        }
        return $isManager || (int) $order['user_id'] === (int) $user['id'];
    }

    /** Statuts proposés à cet utilisateur pour cette location. */
    public static function allowedTransitions(array $order, array $user): array
    {
        $out = [];
        foreach (self::TRANSITIONS[$order['status']] ?? [] as $to => $label) {
            if (self::canChangeStatus($order, $user, $to)) {
                $out[$to] = $label;
            }
        }
        return $out;
    }

    // --- Lecture ---

    // Colonnes de tri autorisées : le nom reçu dans l'adresse est traduit, jamais copié dans le SQL
    public const SORTS = [
        'numero'   => 'o.id',
        'client'   => 'c.last_name',
        'debut'    => 'o.start_date',
        'fin'      => 'o.end_date',
        'statut'   => 'o.status',
        'total'    => 'o.total',
        'creation' => 'o.created_at',
    ];

    /**
     * Clause WHERE et paramètres pour les filtres d'une liste de locations.
     * Utilisée par la liste ET par le tableau de bord : les totaux sont donc calculés de la même façon.
     * $f : q (texte), statut (un statut ou un groupe de STATUS_GROUPS), du, au (dates de début), user_id.
     */
    public static function filterWhere(array $f): array
    {
        $where = ['o.deleted_at IS NULL'];
        $params = [];
        if (($f['q'] ?? '') !== '') {
            $where[] = "(c.last_name LIKE :q ESCAPE '\\' OR c.first_name LIKE :q ESCAPE '\\'
                         OR c.phone LIKE :q ESCAPE '\\' OR CAST(o.id AS TEXT) = :qid)";
            $params[':q'] = like_pattern($f['q']);
            $params[':qid'] = ltrim($f['q'], '#');
        }
        if (isset(self::STATUS_GROUPS[$f['statut'] ?? ''])) {
            $f['statuts'] = self::STATUS_GROUPS[$f['statut']]['statuses'];
            $f['statut'] = '';
        }
        if (($f['statut'] ?? '') !== '') {
            $where[] = 'o.status = :statut';
            $params[':statut'] = $f['statut'];
        } elseif (!empty($f['statuts'])) {
            $marks = [];
            foreach (array_values($f['statuts']) as $i => $st) {
                $marks[] = ":st$i";
                $params[":st$i"] = $st;
            }
            $where[] = 'o.status IN (' . implode(',', $marks) . ')';
        }
        if (($f['du'] ?? '') !== '') {
            $where[] = 'o.start_date >= :du';
            $params[':du'] = $f['du'];
        }
        if (($f['au'] ?? '') !== '') {
            $where[] = 'o.start_date <= :au';
            $params[':au'] = $f['au'];
        }
        if (!empty($f['user_id'])) {
            $where[] = 'o.user_id = :uid';
            $params[':uid'] = (int) $f['user_id'];
        }
        if (($f['retard'] ?? '') === '1') {
            $where[] = self::LATE_SQL;
            $params[':today'] = date('Y-m-d');
        }
        return [implode(' AND ', $where), $params];
    }

    /**
     * Liste filtrée, triée et paginée côté serveur (seule la page demandée est chargée).
     * Retourne [lignes, nombre total, page réelle, nombre de pages, somme des totaux filtrés].
     */
    public static function search(array $f, string $sortKey, string $dir, int $page): array
    {
        [$where, $params] = self::filterWhere($f);
        $from = 'FROM orders o JOIN customers c ON c.id = o.customer_id JOIN users u ON u.id = o.user_id';

        $count = db()->prepare("SELECT COUNT(*), COALESCE(SUM(o.total), 0) $from WHERE $where");
        $count->execute($params);
        [$total, $sum] = $count->fetch(PDO::FETCH_NUM);
        $total = (int) $total;

        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, $page), $pages);

        $column = self::SORTS[$sortKey] ?? self::SORTS['debut'];
        $direction = $dir === 'asc' ? 'ASC' : 'DESC';

        $stmt = db()->prepare(
            "SELECT o.*, c.first_name, c.last_name, u.name AS user_name
             $from WHERE $where
             ORDER BY $column $direction, o.id $direction
             LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $name => $value) {
            $stmt->bindValue($name, $value);
        }
        $stmt->bindValue(':limit', self::PER_PAGE, PDO::PARAM_INT);
        $stmt->bindValue(':offset', ($page - 1) * self::PER_PAGE, PDO::PARAM_INT);
        $stmt->execute();

        return [$stmt->fetchAll(), $total, $page, $pages, (int) $sum];
    }

    /**
     * Locations (non supprimées), triées par numéro, avec le nom du client.
     * Données brutes de la base : chaque sortie (pages web, API v1, API v2) les met en forme à sa façon.
     * Paramètres facultatifs (ajout compatible : sans paramètre, le résultat est le même qu'avant) :
     * $status filtre sur un statut, $limit et $offset découpent la liste en pages.
     */
    public static function all(?string $status = null, ?int $limit = null, int $offset = 0): array
    {
        $sql = 'SELECT o.*, c.first_name, c.last_name
                FROM orders o JOIN customers c ON c.id = o.customer_id
                WHERE o.deleted_at IS NULL';
        if ($status !== null) {
            $sql .= ' AND o.status = :statut';
        }
        $sql .= ' ORDER BY o.id';
        if ($limit !== null) {
            $sql .= ' LIMIT :limite OFFSET :decalage';
        }

        $stmt = db()->prepare($sql);
        if ($status !== null) {
            $stmt->bindValue(':statut', $status);
        }
        if ($limit !== null) {
            $stmt->bindValue(':limite', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':decalage', $offset, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Nombre de locations (non supprimées), éventuellement pour un seul statut. */
    public static function countAll(?string $status = null): int
    {
        $sql = 'SELECT COUNT(*) FROM orders o WHERE o.deleted_at IS NULL';
        if ($status !== null) {
            $sql .= ' AND o.status = :statut';
        }
        $stmt = db()->prepare($sql);
        if ($status !== null) {
            $stmt->bindValue(':statut', $status);
        }
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    /** Une location avec son client et l'employé qui l'a saisie (une seule requête). */
    public static function find(int $id): ?array
    {
        $stmt = db()->prepare(
            "SELECT o.*, c.first_name, c.last_name, c.phone, c.license_number, c.deleted_at AS customer_deleted_at,
                    u.name AS user_name,
                    CAST(julianday(o.end_date) - julianday(o.start_date) AS INTEGER) + 1 AS days
             FROM orders o
             JOIN customers c ON c.id = o.customer_id
             JOIN users u     ON u.id = o.user_id
             WHERE o.id = ? AND o.deleted_at IS NULL"
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** Lignes d'une location avec le nom du produit (jointure : pas de requête par ligne). */
    public static function lines(int $orderId): array
    {
        $stmt = db()->prepare(
            "SELECT l.*, p.name AS product_name, p.kind, p.plate
             FROM order_lines l JOIN products p ON p.id = l.product_id
             WHERE l.order_id = ?
             ORDER BY p.kind DESC, p.name"
        );
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }

    /**
     * Produits proposés dans le formulaire : [id => libellé avec le prix actuel].
     * $alsoIds : produits déjà sur la location, gardés même s'ils sont passés en maintenance.
     */
    public static function productOptions(array $alsoIds = []): array
    {
        $ids = array_values(array_filter(array_map('intval', $alsoIds)));
        $extra = $ids ? ' OR id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')' : '';
        $stmt = db()->prepare(
            "SELECT id, name, plate, daily_price FROM products
             WHERE deleted_at IS NULL AND (status = 'disponible'$extra)
             ORDER BY kind DESC, name"
        );
        $stmt->execute($ids);
        $rows = $stmt->fetchAll();
        $out = [];
        foreach ($rows as $r) {
            $out[$r['id']] = $r['name'] . ($r['plate'] ? ' (' . $r['plate'] . ')' : '') . ' — ' . ariary($r['daily_price']) . ' / jour';
        }
        return $out;
    }

    /** Clients proposés dans le formulaire : [id => « Nom Prénom »]. */
    public static function customerOptions(): array
    {
        $rows = db()->query(
            'SELECT id, first_name, last_name FROM customers WHERE deleted_at IS NULL ORDER BY last_name, first_name'
        )->fetchAll();
        $out = [];
        foreach ($rows as $r) {
            $out[$r['id']] = $r['last_name'] . ' ' . $r['first_name'];
        }
        return $out;
    }

    /** Quantité d'un produit déjà prise par d'autres locations qui chevauchent la période. */
    public static function bookedQuantity(int $productId, string $start, string $end, int $exceptOrderId = 0): int
    {
        $marks = implode(',', array_fill(0, count(self::BLOCKING_STATUSES), '?'));
        $stmt = db()->prepare(
            "SELECT COALESCE(SUM(l.quantity), 0)
             FROM order_lines l JOIN orders o ON o.id = l.order_id
             WHERE l.product_id = ? AND o.id != ? AND o.deleted_at IS NULL
               AND o.status IN ($marks)
               AND o.start_date <= ? AND o.end_date >= ?"  // deux périodes se chevauchent
        );
        $stmt->execute(array_merge([$productId, $exceptOrderId], self::BLOCKING_STATUSES, [$end, $start]));
        return (int) $stmt->fetchColumn();
    }

    // --- Validation ---

    private static function validDate(string $d): bool
    {
        $dt = DateTime::createFromFormat('!Y-m-d', $d);
        return $dt !== false && $dt->format('Y-m-d') === $d;
    }

    /**
     * Nettoie et valide une location et ses lignes.
     * Retourne [valeurs, lignes [product_id => quantité], erreurs].
     * Les erreurs de lignes sont rangées sous 'line_N' (N = rang de la ligne dans le formulaire).
     */
    public static function validate(array $input, ?array $existing = null): array
    {
        $v = [
            'customer_id' => trim((string) ($input['customer_id'] ?? '')),
            'start_date'  => trim((string) ($input['start_date'] ?? '')),
            'end_date'    => trim((string) ($input['end_date'] ?? '')),
        ];
        $errors = [];

        if (!ctype_digit($v['customer_id']) || Customer::find((int) $v['customer_id']) === null) {
            $errors['customer_id'] = 'Choisissez un client dans la liste.';
        }

        $today = date('Y-m-d');
        $startOk = self::validDate($v['start_date']);
        $endOk = self::validDate($v['end_date']);
        if (!$startOk) {
            $errors['start_date'] = 'Indiquez une date de début valide (jour/mois/année).';
        } elseif ($existing === null && $v['start_date'] < $today) {
            // À la création seulement : une location déjà commencée peut être corrigée
            $errors['start_date'] = 'La date de début ne peut pas être dans le passé.';
        }
        if (!$endOk) {
            $errors['end_date'] = 'Indiquez une date de fin valide (jour/mois/année).';
        } elseif ($startOk && $v['end_date'] < $v['start_date']) {
            $errors['end_date'] = 'La date de fin doit être le même jour ou après la date de début.';
        } elseif ($startOk) {
            $days = (int) (new DateTime($v['start_date']))->diff(new DateTime($v['end_date']))->days + 1;
            if ($days > self::MAX_DAYS) {
                $errors['end_date'] = 'Une location dure au plus ' . self::MAX_DAYS . ' jours.';
            }
        }

        // Lignes : deux tableaux parallèles line_product[] et line_qty[]
        $products = (array) ($input['line_product'] ?? []);
        $qtys = (array) ($input['line_qty'] ?? []);
        $lines = [];
        $rows = [];  // ce que l'on réaffiche en cas d'erreur
        foreach ($products as $i => $pid) {
            $pid = trim((string) $pid);
            $qty = trim((string) ($qtys[$i] ?? ''));
            if ($pid === '' && ($qty === '' || $qty === '1')) {
                continue; // ligne laissée vide
            }
            $n = count($rows);
            $rows[] = ['product_id' => $pid, 'quantity' => $qty];

            $product = ctype_digit($pid) ? Product::find((int) $pid) : null;
            if ($product === null) {
                $errors["line_$n"] = 'Choisissez un produit.';
                continue;
            }
            if (!preg_match('/^\d{1,2}$/', $qty) || (int) $qty < 1 || (int) $qty > self::MAX_QTY) {
                $errors["line_$n"] = 'La quantité est un nombre entier entre 1 et ' . self::MAX_QTY . '.';
                continue;
            }
            if (isset($lines[(int) $pid])) {
                $errors["line_$n"] = '« ' . $product['name'] . ' » figure déjà sur une autre ligne : modifiez plutôt sa quantité.';
                continue;
            }
            $alreadyInOrder = $existing !== null && self::hasProduct((int) $existing['id'], (int) $pid);
            if ($product['status'] !== 'disponible' && !$alreadyInOrder) {
                $errors["line_$n"] = '« ' . $product['name'] . ' » est en maintenance.';
                continue;
            }
            if ($startOk && $endOk && !isset($errors['end_date'])) {
                $free = (int) $product['stock'] - self::bookedQuantity((int) $pid, $v['start_date'], $v['end_date'], (int) ($existing['id'] ?? 0));
                if ((int) $qty > $free) {
                    $errors["line_$n"] = $free > 0
                        ? '« ' . $product['name'] . " » : seulement $free disponible(s) sur cette période."
                        : '« ' . $product['name'] . ' » est déjà loué sur cette période.';
                    continue;
                }
            }
            $lines[(int) $pid] = (int) $qty;
        }

        if ($rows === []) {
            $errors['lines'] = 'Ajoutez au moins une ligne (un véhicule ou une option).';
        }

        $v['rows'] = $rows;
        return [$v, $lines, $errors];
    }

    public static function hasProduct(int $orderId, int $productId): bool
    {
        $stmt = db()->prepare('SELECT COUNT(*) FROM order_lines WHERE order_id = ? AND product_id = ?');
        $stmt->execute([$orderId, $productId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    // --- Écriture ---

    /** Crée une location et ses lignes en une seule transaction. */
    public static function create(array $v, array $lines, int $userId): int
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO orders (customer_id, user_id, start_date, end_date, status) VALUES (?, ?, ?, ?, 'brouillon')"
            );
            $stmt->execute([(int) $v['customer_id'], $userId, $v['start_date'], $v['end_date']]);
            $id = (int) $pdo->lastInsertId();
            self::saveLines($id, $lines);   // recalcule aussi le total
            self::recordStatus($id, null, 'brouillon', $userId);
            $pdo->commit();
            return $id;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** Modifie le client, les dates et les lignes, puis recalcule le total. */
    public static function update(int $id, array $v, array $lines): void
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'UPDATE orders SET customer_id = ?, start_date = ?, end_date = ?, updated_at = CURRENT_TIMESTAMP
                 WHERE id = ? AND deleted_at IS NULL'
            );
            $stmt->execute([(int) $v['customer_id'], $v['start_date'], $v['end_date'], $id]);
            self::saveLines($id, $lines);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Remplace les lignes de la location.
     * Le prix unitaire est COPIÉ depuis le produit au moment de l'ajout ; une ligne déjà présente
     * garde son ancien prix, même si le tarif du produit a changé depuis.
     */
    private static function saveLines(int $orderId, array $lines): void
    {
        $pdo = db();
        $old = $pdo->prepare('SELECT product_id, unit_price FROM order_lines WHERE order_id = ?');
        $old->execute([$orderId]);
        $oldPrices = array_column($old->fetchAll(), 'unit_price', 'product_id');

        $pdo->prepare('DELETE FROM order_lines WHERE order_id = ?')->execute([$orderId]);

        $price = $pdo->prepare('SELECT daily_price FROM products WHERE id = ?');
        $insert = $pdo->prepare(
            'INSERT INTO order_lines (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)'
        );
        foreach ($lines as $productId => $qty) {
            if (isset($oldPrices[$productId])) {
                $unit = (int) $oldPrices[$productId];
            } else {
                $price->execute([$productId]);
                $unit = (int) $price->fetchColumn();
            }
            $insert->execute([$orderId, $productId, $qty, $unit]);
        }

        self::recalculateTotal($orderId);
    }

    /** total = somme(prix unitaire x quantité) x nombre de jours (dates incluses). */
    public static function recalculateTotal(int $orderId): void
    {
        $stmt = db()->prepare(
            "UPDATE orders SET total =
                (SELECT COALESCE(SUM(unit_price * quantity), 0) FROM order_lines WHERE order_id = :id)
                * (CAST(julianday(end_date) - julianday(start_date) AS INTEGER) + 1)
             WHERE id = :id"
        );
        $stmt->bindValue(':id', $orderId, PDO::PARAM_INT);
        $stmt->execute();
    }

    /** Messages d'erreur si un produit de la location n'est plus libre sur sa période (avant de valider). */
    public static function availabilityErrors(array $order): array
    {
        $errors = [];
        foreach (self::lines((int) $order['id']) as $l) {
            $product = db()->prepare('SELECT stock FROM products WHERE id = ?');
            $product->execute([$l['product_id']]);
            $stock = (int) $product->fetchColumn();
            $free = $stock - self::bookedQuantity((int) $l['product_id'], $order['start_date'], $order['end_date'], (int) $order['id']);
            if ((int) $l['quantity'] > $free) {
                $errors[] = '« ' . $l['product_name'] . ' » n\'est plus disponible sur cette période.';
            }
        }
        return $errors;
    }

    /**
     * Change le statut ET l'inscrit dans l'historique, dans une seule transaction :
     * impossible d'avoir un changement sans sa ligne d'historique, ou l'inverse.
     */
    public static function changeStatus(int $id, string $from, string $to, int $userId): bool
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            // La condition sur l'ancien statut évite d'appliquer deux fois le même changement
            $stmt = $pdo->prepare(
                'UPDATE orders SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND status = ? AND deleted_at IS NULL'
            );
            $stmt->execute([$to, $id, $from]);
            if ($stmt->rowCount() !== 1) {
                $pdo->rollBack();
                return false;
            }
            self::recordStatus($id, $from, $to, $userId);
            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    private static function recordStatus(int $orderId, ?string $from, string $to, int $userId): void
    {
        db()->prepare('INSERT INTO order_status_history (order_id, old_status, new_status, user_id) VALUES (?, ?, ?, ?)')
            ->execute([$orderId, $from, $to, $userId]);
    }

    /** Historique des statuts, du plus ancien au plus récent (une seule requête, avec le nom de l'auteur). */
    public static function statusHistory(int $orderId): array
    {
        $stmt = db()->prepare(
            'SELECT h.old_status, h.new_status, h.created_at, u.name AS user_name, u.role AS user_role
             FROM order_status_history h JOIN users u ON u.id = h.user_id
             WHERE h.order_id = ? ORDER BY h.created_at, h.id'
        );
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }

    // --- Suppression ---

    // Seules les locations sans valeur comptable peuvent être supprimées (brouillon ou annulée)
    public const DELETABLE_STATUSES = ['brouillon', 'annulee'];

    public static function softDelete(int $id): void
    {
        db()->prepare('UPDATE orders SET deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL')
            ->execute([$id]);
    }
}

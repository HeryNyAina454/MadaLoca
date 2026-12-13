<?php
// Indicateurs du tableau de bord.
// Tous les chiffres passent par Order::filterWhere, la même fonction que la liste des locations :
// chaque indicateur a un lien vers la liste filtrée qui affiche exactement le même total.
class Dashboard
{
    public const PERIODS = [
        '7j'          => '7 derniers jours',
        '30j'         => '30 derniers jours',
        'mois'        => 'Ce mois-ci',
        'mois-dernier' => 'Le mois dernier',
        'annee'       => 'Cette année',
    ];

    /** Dates [du, au] d'une période prédéfinie. */
    public static function periodDates(string $key): array
    {
        $today = new DateTimeImmutable('today');
        switch ($key) {
            case '7j':
                return [$today->modify('-6 days')->format('Y-m-d'), $today->format('Y-m-d')];
            case '30j':
                return [$today->modify('-29 days')->format('Y-m-d'), $today->format('Y-m-d')];
            case 'mois-dernier':
                return [$today->modify('first day of last month')->format('Y-m-d'), $today->modify('last day of last month')->format('Y-m-d')];
            case 'annee':
                return [$today->format('Y-01-01'), $today->format('Y-12-31')];
            case 'mois':
            default:
                return [$today->modify('first day of this month')->format('Y-m-d'), $today->modify('last day of this month')->format('Y-m-d')];
        }
    }

    /** Nombre de locations et somme des totaux pour des filtres donnés (même requête que la liste). */
    public static function countAndSum(array $filters): array
    {
        [$where, $params] = Order::filterWhere($filters);
        $stmt = db()->prepare(
            "SELECT COUNT(*) AS n, COALESCE(SUM(o.total), 0) AS amount
             FROM orders o JOIN customers c ON c.id = o.customer_id JOIN users u ON u.id = o.user_id
             WHERE $where"
        );
        $stmt->execute($params);
        $row = $stmt->fetch();
        return ['n' => (int) $row['n'], 'amount' => (int) $row['amount']];
    }

    /**
     * Chiffre d'affaires par jour (ou par mois si la période dépasse 62 jours), jours vides compris.
     * Retourne une liste de ['label' => ..., 'amount' => ..., 'n' => ...].
     */
    public static function revenueSeries(string $from, string $to): array
    {
        $byMonth = (new DateTime($from))->diff(new DateTime($to))->days > 62;
        [$where, $params] = Order::filterWhere(['statut' => 'ca', 'du' => $from, 'au' => $to]);
        $bucket = $byMonth ? "substr(o.start_date, 1, 7)" : 'o.start_date';

        // Requête principale du tableau de bord
        $stmt = db()->prepare(
            "SELECT $bucket AS bucket, COUNT(*) AS n, SUM(o.total) AS amount
             FROM orders o JOIN customers c ON c.id = o.customer_id JOIN users u ON u.id = o.user_id
             WHERE $where
             GROUP BY bucket
             ORDER BY bucket"
        );
        $stmt->execute($params);
        $rows = [];
        foreach ($stmt->fetchAll() as $r) {
            $rows[$r['bucket']] = $r;
        }

        // On complète avec des zéros : un jour sans location doit apparaître sur le graphique
        $series = [];
        $cursor = new DateTime($from);
        $end = new DateTime($to);
        $step = $byMonth ? '+1 month' : '+1 day';
        if ($byMonth) {
            $cursor->modify('first day of this month');
        }
        while ($cursor <= $end) {
            $key = $cursor->format($byMonth ? 'Y-m' : 'Y-m-d');
            $series[] = [
                'key'    => $key,
                'label'  => $byMonth ? $cursor->format('m/Y') : $cursor->format('d/m'),
                'amount' => (int) ($rows[$key]['amount'] ?? 0),
                'n'      => (int) ($rows[$key]['n'] ?? 0),
            ];
            $cursor->modify($step);
        }
        return [$series, $byMonth];
    }

    /** Locations en cours dont la date de retour est dépassée. */
    /**
     * Alertes du tableau de bord, calculées par la base (COUNT + quelques exemples).
     * Chaque alerte a un lien vers la liste filtrée qui applique EXACTEMENT la même condition SQL.
     */
    public static function alerts(): array
    {
        $today = date('Y-m-d');

        $stmt = db()->prepare(
            'SELECT p.id, p.name, p.low_stock_threshold, ' . Product::AVAILABLE_SQL . ' AS available_now
             FROM products p WHERE p.deleted_at IS NULL AND ' . Product::LOW_STOCK_SQL . ' ORDER BY p.name'
        );
        $stmt->execute([':today' => $today]);
        $lowStock = $stmt->fetchAll();

        [$where, $params] = Order::filterWhere(['retard' => '1']);
        $stmt = db()->prepare(
            "SELECT o.id, o.status, o.start_date, o.end_date, c.first_name, c.last_name
             FROM orders o JOIN customers c ON c.id = o.customer_id JOIN users u ON u.id = o.user_id
             WHERE $where ORDER BY o.end_date"
        );
        $stmt->execute($params);
        $late = $stmt->fetchAll();

        return [
            'stock_bas' => ['items' => $lowStock, 'link' => list_url('/produits', ['alerte' => 'stock_bas'])],
            'retard'    => ['items' => $late,     'link' => list_url('/commandes', ['retard' => '1'])],
        ];
    }
}

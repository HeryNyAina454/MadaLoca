<?php
// Tableau de bord : gestionnaire et administrateur
class DashboardController
{
    public function index(): void
    {
        $qs = query_data();
        $period = filter_param('periode', array_keys(Dashboard::PERIODS));
        $from = date_param('du');
        $to = date_param('au');

        if ($from === '' || $to === '' || $to < $from) {
            // Période prédéfinie (ce mois-ci par défaut)
            $period = $period !== '' ? $period : 'mois';
            [$from, $to] = Dashboard::periodDates($period);
        } else {
            $period = '';
        }
        // Période limitée à 3 ans pour garder un graphique lisible
        if ((new DateTime($from))->diff(new DateTime($to))->days > 3 * 366) {
            $from = (new DateTime($to))->modify('-3 years')->format('Y-m-d');
        }

        $today = date('Y-m-d');
        $todayFilters  = ['statut' => 'ca', 'du' => $today, 'au' => $today];
        $periodFilters = ['statut' => 'ca', 'du' => $from, 'au' => $to];
        $pendingFilters = ['statut' => 'attente'];

        [$series, $byMonth] = Dashboard::revenueSeries($from, $to);

        page('dashboard/index', [
            'period'   => $period,
            'from'     => $from,
            'to'       => $to,
            'today'    => Dashboard::countAndSum($todayFilters),
            'revenue'  => Dashboard::countAndSum($periodFilters),
            'pending'  => Dashboard::countAndSum($pendingFilters),
            'late'     => Dashboard::lateReturns(),
            'series'   => $series,
            'byMonth'  => $byMonth,
            // Liens vers la liste filtrée : elle doit afficher les mêmes nombres
            'links'    => [
                'today'   => list_url('/commandes', $todayFilters),
                'revenue' => list_url('/commandes', $periodFilters),
                'pending' => list_url('/commandes', $pendingFilters),
            ],
        ], 200, 'Tableau de bord');
    }
}

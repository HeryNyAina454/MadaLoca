<?php
// Graphique en barres dessiné en SVG côté serveur : aucune bibliothèque, fonctionne sans JavaScript.
$max = max(1, max(array_column($series, 'amount') ?: [0]));
// Graduation « ronde » : 1, 2 ou 5 x 10^n
$raw = $max / 4;
$pow = 10 ** floor(log10($raw));
$step = (($raw / $pow) <= 1 ? 1 : (($raw / $pow) <= 2 ? 2 : (($raw / $pow) <= 5 ? 5 : 10))) * $pow;
$top = $step * ceil($max / $step);
$W = 720; $H = 260; $left = 90; $bottom = 40; $plotW = $W - $left - 10; $plotH = $H - $bottom - 10;
$n = count($series);
$slot = $plotW / max(1, $n);
$labelEvery = max(1, (int) ceil($n / 12)); // au plus 12 étiquettes sur l'axe horizontal
$short = fn ($v) => $v >= 1000000 ? rtrim(rtrim(number_format($v / 1000000, 1, ',', ''), '0'), ',') . ' M' : ($v >= 1000 ? round($v / 1000) . ' k' : (string) $v);
?>
<h1>Tableau de bord</h1>

<form class="toolbar filters" method="get" action="/tableau-de-bord" aria-label="Choix de la période">
    <div class="filter">
        <label for="periode">Période</label>
        <select id="periode" name="periode" onchange="this.form.du.value=''; this.form.au.value=''; this.form.submit()">
            <?= select_options(Dashboard::PERIODS, $period, $period === '' ? 'Dates choisies' : null) ?>
        </select>
    </div>
    <div class="filter">
        <label for="du">Du</label>
        <input id="du" type="date" name="du" value="<?= e($period === '' ? $from : '') ?>">
    </div>
    <div class="filter">
        <label for="au">Au</label>
        <input id="au" type="date" name="au" value="<?= e($period === '' ? $to : '') ?>">
    </div>
    <div class="filter buttons"><button type="submit">Afficher</button></div>
</form>
<p class="hint">Période affichée : du <strong><?= e($from) ?></strong> au <strong><?= e($to) ?></strong> (date de début des locations).</p>

<div class="kpis">
    <a class="kpi" href="<?= e($links['today']) ?>">
        <span class="kpi-label">Locations du jour</span>
        <span class="kpi-value"><?= (int) $today['n'] ?></span>
        <span class="kpi-sub">qui commencent aujourd'hui — <?= e(ariary($today['amount'])) ?></span>
    </a>
    <a class="kpi" href="<?= e($links['revenue']) ?>">
        <span class="kpi-label">Chiffre d'affaires de la période</span>
        <span class="kpi-value"><?= e(ariary($revenue['amount'])) ?></span>
        <span class="kpi-sub"><?= (int) $revenue['n'] ?> location<?= $revenue['n'] > 1 ? 's' : '' ?> réservée(s), en cours ou rendue(s)</span>
    </a>
    <a class="kpi" href="<?= e($links['pending']) ?>">
        <span class="kpi-label">Locations en attente</span>
        <span class="kpi-value"><?= (int) $pending['n'] ?></span>
        <span class="kpi-sub">brouillons et réservations — <?= e(ariary($pending['amount'])) ?></span>
    </a>
</div>
<p class="hint">Chaque carte ouvre la liste des locations avec les mêmes filtres : le nombre et le montant total y sont identiques.</p>

<?php if ($late): ?>
    <div class="flash flash-error" role="alert">
        Attention : <?= count($late) ?> véhicule<?= count($late) > 1 ? 's' : '' ?> en retard de retour :
        <?php foreach ($late as $i => $l): ?>
            <?= $i ? ', ' : '' ?><a href="/commandes/<?= (int) $l['id'] ?>">n° <?= (int) $l['id'] ?></a>
            (<?= e($l['first_name'] . ' ' . $l['last_name']) ?>, prévu le <?= e($l['end_date']) ?>)
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<h2>Chiffre d'affaires par <?= $byMonth ? 'mois' : 'jour' ?></h2>
<?php if ($revenue['n'] === 0): ?>
    <div class="empty">
        <p>Aucune location comptée dans le chiffre d'affaires sur cette période.</p>
        <p>Choisissez une période plus large ou <a href="/commandes/nouvelle">créez une location</a>.</p>
    </div>
<?php else: ?>
<figure class="chart">
    <svg viewBox="0 0 <?= $W ?> <?= $H ?>" role="img" aria-labelledby="chart-title chart-desc">
        <title id="chart-title">Chiffre d'affaires par <?= $byMonth ? 'mois' : 'jour' ?>, du <?= e($from) ?> au <?= e($to) ?></title>
        <desc id="chart-desc">Diagramme en barres. Total de la période : <?= e(ariary($revenue['amount'])) ?>. Le détail est dans le tableau sous le graphique.</desc>
        <?php for ($v = 0; $v <= $top; $v += $step): $y = 10 + $plotH - $plotH * $v / $top; ?>
            <line x1="<?= $left ?>" x2="<?= $W - 10 ?>" y1="<?= $y ?>" y2="<?= $y ?>" class="grid"/>
            <text x="<?= $left - 8 ?>" y="<?= $y + 4 ?>" text-anchor="end" class="axis"><?= e($short($v)) ?></text>
        <?php endfor; ?>
        <?php foreach ($series as $i => $p): $h = $plotH * $p['amount'] / $top; $x = $left + $i * $slot; ?>
            <rect x="<?= round($x + $slot * 0.15, 1) ?>" y="<?= round(10 + $plotH - $h, 1) ?>" width="<?= round($slot * 0.7, 1) ?>" height="<?= round($h, 1) ?>" class="bar">
                <title><?= e($p['label']) ?> : <?= e(ariary($p['amount'])) ?> (<?= (int) $p['n'] ?> location<?= $p['n'] > 1 ? 's' : '' ?>)</title>
            </rect>
            <?php if ($i % $labelEvery === 0): ?>
                <text x="<?= round($x + $slot / 2, 1) ?>" y="<?= $H - $bottom + 18 ?>" text-anchor="middle" class="axis"><?= e($p['label']) ?></text>
            <?php endif; ?>
        <?php endforeach; ?>
        <line x1="<?= $left ?>" x2="<?= $W - 10 ?>" y1="<?= 10 + $plotH ?>" y2="<?= 10 + $plotH ?>" class="baseline"/>
        <text x="<?= $left - 8 ?>" y="<?= $H - 4 ?>" text-anchor="end" class="axis">Ariary</text>
    </svg>
    <figcaption>Montant total des locations réservées, en cours ou rendues, selon leur date de début.</figcaption>
</figure>

<details>
    <summary>Voir les données du graphique</summary>
    <div class="table-wrap">
    <table>
        <thead><tr><th><?= $byMonth ? 'Mois' : 'Jour' ?></th><th class="num">Locations</th><th class="num">Chiffre d'affaires</th></tr></thead>
        <tbody>
        <?php foreach ($series as $p): if ($p['n'] === 0) { continue; } ?>
            <tr><td><?= e($p['key']) ?></td><td class="num"><?= (int) $p['n'] ?></td><td class="num"><?= e(ariary($p['amount'])) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th>Total</th><td class="num"><?= (int) $revenue['n'] ?></td><td class="num"><strong><?= e(ariary($revenue['amount'])) ?></strong></td></tr></tfoot>
    </table>
    </div>
</details>
<?php endif; ?>

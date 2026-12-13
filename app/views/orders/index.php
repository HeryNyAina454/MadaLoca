<?php $base = '/commandes'; ?>
<div class="head">
    <h1><?= e(t('Locations')) ?></h1>
    <a class="btn" href="/commandes/nouvelle"><?= e(t('Nouvelle location')) ?></a>
</div>

<form class="toolbar filters" method="get" action="/commandes" role="search" data-autosubmit>
    <div class="filter">
        <label for="q"><?= e(t('Rechercher')) ?></label>
        <input id="q" type="search" name="q" value="<?= e($params['q']) ?>" placeholder="Client, téléphone ou n°" data-debounce>
    </div>
    <div class="filter">
        <label for="statut">Statut</label>
        <select id="statut" name="statut">
            <?= select_options(Order::STATUSES, $params['statut'], 'Tous') ?>
            <optgroup label="Groupes">
                <?= select_options(array_map(fn ($g) => $g['label'], Order::STATUS_GROUPS), $params['statut']) ?>
            </optgroup>
        </select>
    </div>
    <div class="filter">
        <label for="du">Début à partir du</label>
        <input id="du" type="date" name="du" value="<?= e($params['du']) ?>">
    </div>
    <div class="filter">
        <label for="au">jusqu'au</label>
        <input id="au" type="date" name="au" value="<?= e($params['au']) ?>">
    </div>
    <div class="filter check">
        <input id="mes" type="checkbox" name="mes" value="1" <?= $params['mes'] === '1' ? 'checked' : '' ?>>
        <label for="mes">Mes locations</label>
    </div>
    <div class="filter check">
        <input id="retard" type="checkbox" name="retard" value="1" <?= $params['retard'] === '1' ? 'checked' : '' ?>>
        <label for="retard">En retard</label>
    </div>
    <input type="hidden" name="tri" value="<?= e($params['tri']) ?>">
    <input type="hidden" name="ordre" value="<?= e($params['ordre']) ?>">
    <div class="filter buttons">
        <button type="submit"><?= e(t('Filtrer')) ?></button>
        <?php if ($filtered): ?><a href="/commandes"><?= e(t('Effacer les filtres')) ?></a><?php endif; ?>
    </div>
</form>

<?php if ($total === 0): ?>
    <div class="empty">
        <?php if ($filtered): ?>
            <p>Aucune location ne correspond à ces critères.</p>
            <p>Modifiez la recherche ou les filtres, ou <a href="/commandes">affichez toutes les locations</a>.</p>
        <?php else: ?>
            <p>Aucune location pour le moment.</p>
            <p><a class="btn" href="/commandes/nouvelle">Créer la première location</a></p>
        <?php endif; ?>
    </div>
<?php else: ?>
    <p class="count" aria-live="polite">
        <?= (int) $total ?> location<?= $total > 1 ? 's' : '' ?> — montant total : <strong><?= e(ariary($sum)) ?></strong> — page <?= (int) $page ?> sur <?= (int) $pages ?>
    </p>
    <div class="table-wrap">
    <table class="stack">
        <thead>
            <tr>
                <?= sort_header($base, $params, 'numero', 'N°') ?>
                <?= sort_header($base, $params, 'client', 'Client') ?>
                <?= sort_header($base, $params, 'debut', 'Du') ?>
                <?= sort_header($base, $params, 'fin', 'Au') ?>
                <?= sort_header($base, $params, 'statut', 'Statut') ?>
                <?= sort_header($base, $params, 'total', 'Total', 'num') ?>
                <th>Saisie par</th>
                <th><span class="sr-only">Actions</span></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
            <tr>
                <td data-label="N°"><?= (int) $o['id'] ?></td>
                <td data-label="Client"><?= e($o['last_name'] . ' ' . $o['first_name']) ?></td>
                <td data-label="Du"><?= e($o['start_date']) ?></td>
                <td data-label="Au"><?= e($o['end_date']) ?></td>
                <td data-label="Statut"><?php $status = $o['status']; include __DIR__ . '/_status.php'; ?>
                    <?php if (Order::isLate($o)): ?><span class="badge badge-warn"><span aria-hidden="true">⚠ </span>en retard</span><?php endif; ?></td>
                <td class="num" data-label="Total"><?= e(ariary($o['total'])) ?></td>
                <td data-label="Saisie par"><?= e($o['user_name']) ?></td>
                <td class="row-link"><a href="/commandes/<?= (int) $o['id'] ?>">Voir le détail</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?= pager($base, $params, $page, $pages) ?>
<?php endif; ?>

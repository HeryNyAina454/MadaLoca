<?php $base = '/clients'; ?>
<div class="head">
    <h1><?= e(t('Clients')) ?></h1>
    <a class="btn" href="/clients/nouveau"><?= e(t('Nouveau client')) ?></a>
</div>

<form class="toolbar filters" method="get" action="/clients" role="search" data-autosubmit>
    <div class="filter">
        <label for="q"><?= e(t('Rechercher')) ?></label>
        <input id="q" type="search" name="q" value="<?= e($params['q']) ?>" placeholder="Nom, prénom, téléphone, permis" data-debounce>
    </div>
    <input type="hidden" name="tri" value="<?= e($params['tri']) ?>">
    <input type="hidden" name="ordre" value="<?= e($params['ordre']) ?>">
    <div class="filter buttons">
        <button type="submit"><?= e(t('Rechercher')) ?></button>
        <?php if ($params['q'] !== ''): ?><a href="/clients">Effacer la recherche</a><?php endif; ?>
    </div>
</form>

<?php if ($total === 0): ?>
    <div class="empty">
        <?php if ($params['q'] !== ''): ?>
            <p>Aucun client ne correspond à « <?= e($params['q']) ?> ».</p>
            <p>Vérifiez l'orthographe ou <a href="/clients">affichez tous les clients</a>.</p>
        <?php else: ?>
            <p>Aucun client pour le moment.</p>
            <p><a class="btn" href="/clients/nouveau">Créer le premier client</a></p>
        <?php endif; ?>
    </div>
<?php else: ?>
    <p class="count" aria-live="polite"><?= (int) $total ?> client<?= $total > 1 ? 's' : '' ?> — page <?= (int) $page ?> sur <?= (int) $pages ?></p>
    <div class="table-wrap">
    <table class="stack">
        <thead>
            <tr>
                <?= sort_header($base, $params, 'nom', 'Nom') ?>
                <?= sort_header($base, $params, 'prenom', 'Prénom') ?>
                <?= sort_header($base, $params, 'telephone', 'Téléphone') ?>
                <?= sort_header($base, $params, 'permis', 'Permis') ?>
                <th><span class="sr-only">Actions</span></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($customers as $c): ?>
            <tr>
                <td data-label="Nom"><?= e($c['last_name']) ?></td>
                <td data-label="Prénom"><?= e($c['first_name']) ?></td>
                <td data-label="Téléphone"><?= e($c['phone']) ?></td>
                <td data-label="Permis"><?= e($c['license_number']) ?></td>
                <td class="row-link"><a href="/clients/<?= (int) $c['id'] ?>">Voir la fiche</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?= pager($base, $params, $page, $pages) ?>
<?php endif; ?>

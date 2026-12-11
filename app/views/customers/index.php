<?php $base = '/clients'; ?>
<div class="head">
    <h1>Clients</h1>
    <a class="btn" href="/clients/nouveau">Nouveau client</a>
</div>

<form class="toolbar filters" method="get" action="/clients" role="search" data-autosubmit>
    <div class="filter">
        <label for="q">Rechercher</label>
        <input id="q" type="search" name="q" value="<?= e($params['q']) ?>" placeholder="Nom, prénom, téléphone, permis" data-debounce>
    </div>
    <input type="hidden" name="tri" value="<?= e($params['tri']) ?>">
    <input type="hidden" name="ordre" value="<?= e($params['ordre']) ?>">
    <div class="filter buttons">
        <button type="submit">Rechercher</button>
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
    <table>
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
                <td><?= e($c['last_name']) ?></td>
                <td><?= e($c['first_name']) ?></td>
                <td><?= e($c['phone']) ?></td>
                <td><?= e($c['license_number']) ?></td>
                <td><a href="/clients/<?= (int) $c['id'] ?>">Voir la fiche</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?= pager($base, $params, $page, $pages) ?>
<?php endif; ?>

<?php
$base = '/clients';
$sortLabels = ['nom' => 'Nom', 'prenom' => 'Prénom', 'creation' => 'Date de création'];
?>
<div class="head">
    <h1>Clients</h1>
    <a class="btn" href="/clients/nouveau">Nouveau client</a>
</div>

<form class="toolbar" method="get" action="/clients">
    <label for="q">Rechercher</label>
    <input id="q" type="search" name="q" value="<?= e($params['q']) ?>" placeholder="Nom, prénom, téléphone, permis">
    <label for="tri">Trier par</label>
    <select id="tri" name="tri">
        <?php foreach ($sortLabels as $key => $label): ?>
            <option value="<?= e($key) ?>" <?= $params['tri'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="ordre" aria-label="Ordre du tri">
        <option value="asc" <?= $params['ordre'] === 'asc' ? 'selected' : '' ?>>Croissant</option>
        <option value="desc" <?= $params['ordre'] === 'desc' ? 'selected' : '' ?>>Décroissant</option>
    </select>
    <button type="submit">Appliquer</button>
    <?php if ($params['q'] !== ''): ?>
        <a href="/clients">Effacer la recherche</a>
    <?php endif; ?>
</form>

<?php if ($total === 0): ?>
    <div class="empty">
        <?php if ($params['q'] !== ''): ?>
            <p>Aucun client ne correspond à « <?= e($params['q']) ?> ».</p>
            <p><a href="/clients">Voir tous les clients</a></p>
        <?php else: ?>
            <p>Aucun client pour le moment.</p>
            <p><a class="btn" href="/clients/nouveau">Créer le premier client</a></p>
        <?php endif; ?>
    </div>
<?php else: ?>
    <p class="count"><?= (int) $total ?> client<?= $total > 1 ? 's' : '' ?> — page <?= (int) $page ?> sur <?= (int) $pages ?></p>
    <div class="table-wrap">
    <table>
        <thead>
            <tr><th>Nom</th><th>Prénom</th><th>Téléphone</th><th>Permis</th><th><span class="sr-only">Actions</span></th></tr>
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

    <?php if ($pages > 1): ?>
    <nav class="pager" aria-label="Pagination">
        <?php if ($page > 1): ?>
            <a href="<?= e(list_url($base, $params, ['page' => $page - 1])) ?>">← Précédent</a>
        <?php endif; ?>
        <?php for ($p = 1; $p <= $pages; $p++): ?>
            <?php if ($p === $page): ?>
                <span class="current" aria-current="page"><?= $p ?></span>
            <?php else: ?>
                <a href="<?= e(list_url($base, $params, ['page' => $p])) ?>"><?= $p ?></a>
            <?php endif; ?>
        <?php endfor; ?>
        <?php if ($page < $pages): ?>
            <a href="<?= e(list_url($base, $params, ['page' => $page + 1])) ?>">Suivant →</a>
        <?php endif; ?>
    </nav>
    <?php endif; ?>
<?php endif; ?>

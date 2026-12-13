<?php $base = '/produits'; ?>
<div class="head">
    <h1><?= e(t('Produits')) ?></h1>
    <?php if ($canEdit): ?>
        <a class="btn" href="/produits/nouveau"><?= e(t('Nouveau produit')) ?></a>
    <?php endif; ?>
</div>

<form class="toolbar filters" method="get" action="/produits" role="search" data-autosubmit>
    <div class="filter">
        <label for="q"><?= e(t('Rechercher')) ?></label>
        <input id="q" type="search" name="q" value="<?= e($params['q']) ?>" placeholder="Nom ou immatriculation" data-debounce>
    </div>
    <div class="filter">
        <label for="categorie">Catégorie</label>
        <select id="categorie" name="categorie"><?= select_options($categories, $params['categorie'], 'Toutes') ?></select>
    </div>
    <div class="filter">
        <label for="type">Type</label>
        <select id="type" name="type"><?= select_options(Product::KINDS, $params['type'], 'Tous') ?></select>
    </div>
    <div class="filter">
        <label for="etat">État</label>
        <select id="etat" name="etat"><?= select_options(Product::STATUSES, $params['etat'], 'Tous') ?></select>
    </div>
    <div class="filter check">
        <input id="alerte" type="checkbox" name="alerte" value="stock_bas" <?= $params['alerte'] === 'stock_bas' ? 'checked' : '' ?>>
        <label for="alerte">Stock bas seulement</label>
    </div>
    <input type="hidden" name="tri" value="<?= e($params['tri']) ?>">
    <input type="hidden" name="ordre" value="<?= e($params['ordre']) ?>">
    <div class="filter buttons">
        <button type="submit"><?= e(t('Filtrer')) ?></button>
        <?php if ($filtered): ?><a href="/produits"><?= e(t('Effacer les filtres')) ?></a><?php endif; ?>
    </div>
</form>

<?php if ($total === 0): ?>
    <div class="empty">
        <?php if ($filtered): ?>
            <p>Aucun produit ne correspond à ces critères.</p>
            <p>Modifiez la recherche ou les filtres, ou <a href="/produits">affichez tous les produits</a>.</p>
        <?php else: ?>
            <p>Aucun produit pour le moment.</p>
            <?php if ($canEdit): ?>
                <p><a class="btn" href="/produits/nouveau">Créer le premier produit</a></p>
            <?php else: ?>
                <p>Demandez au gestionnaire d'ajouter les véhicules et les options.</p>
            <?php endif; ?>
        <?php endif; ?>
    </div>
<?php else: ?>
    <p class="count" aria-live="polite"><?= (int) $total ?> produit<?= $total > 1 ? 's' : '' ?> — page <?= (int) $page ?> sur <?= (int) $pages ?></p>
    <div class="table-wrap">
    <table class="stack">
        <thead>
            <tr>
                <?= sort_header($base, $params, 'nom', 'Nom') ?>
                <?= sort_header($base, $params, 'categorie', 'Catégorie') ?>
                <th>Type</th>
                <th>Immatriculation</th>
                <?= sort_header($base, $params, 'prix', 'Prix / jour', 'num') ?>
                <?= sort_header($base, $params, 'stock', 'Stock', 'num') ?>
                <th class="num"><abbr title="Exemplaires disponibles maintenant">Dispo.</abbr></th>
                <?= sort_header($base, $params, 'etat', 'État') ?>
                <th><span class="sr-only">Actions</span></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($products as $p): ?>
            <tr>
                <td data-label="Nom"><?= e($p['name']) ?></td>
                <td data-label="Catégorie"><?= e($p['category_name']) ?></td>
                <td data-label="Type"><?= e(Product::KINDS[$p['kind']] ?? $p['kind']) ?></td>
                <td data-label="Immatriculation"><?= $p['plate'] ? e($p['plate']) : '—' ?></td>
                <td class="num" data-label="Prix / jour"><?= e(ariary($p['daily_price'])) ?></td>
                <td class="num" data-label="Stock"><?= (int) $p['stock'] ?></td>
                <td class="num" data-label="Disponibles">
                    <?= (int) $p['available_now'] ?>
                    <?php if ($p['low_stock_threshold'] !== null && (int) $p['available_now'] <= (int) $p['low_stock_threshold']): ?>
                        <span class="badge badge-warn"><span aria-hidden="true">⚠ </span>stock bas</span>
                    <?php endif; ?>
                </td>
                <td data-label="État"><?= e(Product::STATUSES[$p['status']] ?? $p['status']) ?></td>
                <td class="row-link"><a href="/produits/<?= (int) $p['id'] ?>">Voir la fiche</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?= pager($base, $params, $page, $pages) ?>
<?php endif; ?>

<?php $base = '/produits'; ?>
<div class="head">
    <h1>Produits</h1>
    <?php if ($canEdit): ?>
        <a class="btn" href="/produits/nouveau">Nouveau produit</a>
    <?php endif; ?>
</div>

<?php if ($total === 0): ?>
    <div class="empty">
        <p>Aucun produit pour le moment.</p>
        <?php if ($canEdit): ?>
            <p><a class="btn" href="/produits/nouveau">Créer le premier produit</a></p>
        <?php else: ?>
            <p>Demandez au gestionnaire d'ajouter les véhicules et les options.</p>
        <?php endif; ?>
    </div>
<?php else: ?>
    <p class="count"><?= (int) $total ?> produit<?= $total > 1 ? 's' : '' ?> — page <?= (int) $page ?> sur <?= (int) $pages ?></p>
    <div class="table-wrap">
    <table>
        <thead>
            <tr><th>Nom</th><th>Catégorie</th><th>Type</th><th>Immatriculation</th><th class="num">Prix / jour</th><th class="num">Stock</th><th>État</th><th><span class="sr-only">Actions</span></th></tr>
        </thead>
        <tbody>
        <?php foreach ($products as $p): ?>
            <tr>
                <td><?= e($p['name']) ?></td>
                <td><?= e($p['category_name']) ?></td>
                <td><?= e(Product::KINDS[$p['kind']] ?? $p['kind']) ?></td>
                <td><?= $p['plate'] ? e($p['plate']) : '—' ?></td>
                <td class="num"><?= e(ariary($p['daily_price'])) ?></td>
                <td class="num"><?= (int) $p['stock'] ?></td>
                <td><?= e(Product::STATUSES[$p['status']] ?? $p['status']) ?></td>
                <td><a href="/produits/<?= (int) $p['id'] ?>">Voir la fiche</a></td>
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
        <?php for ($n = 1; $n <= $pages; $n++): ?>
            <?php if ($n === $page): ?>
                <span class="current" aria-current="page"><?= $n ?></span>
            <?php else: ?>
                <a href="<?= e(list_url($base, $params, ['page' => $n])) ?>"><?= $n ?></a>
            <?php endif; ?>
        <?php endfor; ?>
        <?php if ($page < $pages): ?>
            <a href="<?= e(list_url($base, $params, ['page' => $page + 1])) ?>">Suivant →</a>
        <?php endif; ?>
    </nav>
    <?php endif; ?>
<?php endif; ?>

<div class="head">
    <h1><?= e(t('Catégories')) ?></h1>
    <?php if ($canEdit): ?>
        <a class="btn" href="/categories/nouvelle"><?= e(t('Nouvelle catégorie')) ?></a>
    <?php endif; ?>
</div>

<?php if ($categories === []): ?>
    <div class="empty">
        <p>Aucune catégorie pour le moment.</p>
        <?php if ($canEdit): ?>
            <p><a class="btn" href="/categories/nouvelle">Créer la première catégorie</a></p>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="table-wrap">
    <table class="stack">
        <thead><tr><th>Nom</th><th>Description</th><th class="num">Produits</th><?= $canEdit ? '<th><span class="sr-only">Actions</span></th>' : '' ?></tr></thead>
        <tbody>
        <?php foreach ($categories as $c): ?>
            <tr>
                <td data-label="Nom"><?= e($c['name']) ?></td>
                <td data-label="Description"><?= $c['description'] ? e($c['description']) : '—' ?></td>
                <td class="num" data-label="Produits"><?= (int) $c['product_count'] ?></td>
                <?php if ($canEdit): ?>
                    <td class="row-actions">
                        <a href="/categories/<?= (int) $c['id'] ?>/modifier">Modifier</a>
                        <a href="/categories/<?= (int) $c['id'] ?>/supprimer">Supprimer</a>
                    </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>

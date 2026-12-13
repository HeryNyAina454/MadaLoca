<div class="head">
    <h1><?= e($product['name']) ?></h1>
    <?php if ($canEdit): ?>
        <div class="actions">
            <a class="btn" href="/produits/<?= (int) $product['id'] ?>/modifier">Modifier</a>
            <a class="btn btn-danger" href="/produits/<?= (int) $product['id'] ?>/supprimer">Supprimer</a>
        </div>
    <?php endif; ?>
</div>

<dl class="details">
    <dt>Catégorie</dt><dd><?= e($product['category_name']) ?></dd>
    <dt>Type</dt><dd><?= e(Product::KINDS[$product['kind']] ?? $product['kind']) ?></dd>
    <?php if ($product['kind'] === 'vehicule'): ?>
        <dt>Immatriculation</dt><dd><?= e($product['plate']) ?></dd>
    <?php endif; ?>
    <dt>Prix par jour</dt><dd><?= e(ariary($product['daily_price'])) ?></dd>
    <dt>Stock</dt><dd><?= (int) $product['stock'] ?> exemplaire<?= $product['stock'] > 1 ? 's' : '' ?></dd>
    <dt>État</dt><dd><?= e(Product::STATUSES[$product['status']] ?? $product['status']) ?></dd>
    <dt>Seuil d'alerte</dt><dd><?= $product['low_stock_threshold'] === null ? 'aucun (pas d\'alerte de stock bas)' : (int) $product['low_stock_threshold'] . ' exemplaire(s) disponible(s) ou moins' ?></dd>
    <dt>Ajouté le</dt><dd><?= e(substr($product['created_at'], 0, 10)) ?></dd>
</dl>

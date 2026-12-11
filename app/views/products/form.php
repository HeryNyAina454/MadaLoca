<h1><?= e($heading) ?></h1>
<?= errors_summary($errors) ?>

<form method="post" action="<?= e($action) ?>" novalidate data-loading="Enregistrement…">
    <?= csrf_field() ?>
    <div class="field">
        <label for="name">Nom <span aria-hidden="true">*</span></label>
        <input id="name" name="name" type="text" value="<?= e($values['name'] ?? '') ?>" required minlength="2" maxlength="100"
               placeholder="Exemple : Toyota Hilux" <?= invalid_attr($errors, 'name') ?>>
        <?= field_error($errors, 'name') ?>
    </div>
    <div class="field">
        <label for="kind">Type <span aria-hidden="true">*</span></label>
        <select id="kind" name="kind" required <?= invalid_attr($errors, 'kind') ?>>
            <?= select_options(Product::KINDS, $values['kind'] ?? '') ?>
        </select>
        <?= field_error($errors, 'kind') ?>
    </div>
    <div class="field">
        <label for="category_id">Catégorie <span aria-hidden="true">*</span></label>
        <select id="category_id" name="category_id" required <?= invalid_attr($errors, 'category_id') ?>>
            <?= select_options($categories, $values['category_id'] ?? '', 'Choisir une catégorie') ?>
        </select>
        <?= field_error($errors, 'category_id') ?>
    </div>
    <div class="field">
        <label for="plate">Immatriculation (véhicules seulement)</label>
        <input id="plate" name="plate" type="text" value="<?= e($values['plate'] ?? '') ?>" maxlength="15"
               placeholder="Exemple : 1234 TAA" <?= invalid_attr($errors, 'plate') ?>>
        <?= field_error($errors, 'plate') ?>
    </div>
    <div class="field">
        <label for="daily_price">Prix par jour, en Ariary <span aria-hidden="true">*</span></label>
        <input id="daily_price" name="daily_price" type="number" inputmode="numeric" min="0" max="<?= Product::MAX_PRICE ?>" step="1"
               value="<?= e($values['daily_price'] ?? '') ?>" required <?= invalid_attr($errors, 'daily_price') ?>>
        <?= field_error($errors, 'daily_price') ?>
    </div>
    <div class="field">
        <label for="stock">Stock (exemplaires louables en même temps) <span aria-hidden="true">*</span></label>
        <input id="stock" name="stock" type="number" inputmode="numeric" min="0" max="<?= Product::MAX_STOCK ?>" step="1"
               value="<?= e($values['stock'] ?? '') ?>" required <?= invalid_attr($errors, 'stock') ?>>
        <?= field_error($errors, 'stock') ?>
        <p class="hint">Un véhicule vaut 1 (ou 0 s'il est indisponible). Une option peut en avoir plusieurs.</p>
    </div>
    <div class="field">
        <label for="status">État <span aria-hidden="true">*</span></label>
        <select id="status" name="status" required <?= invalid_attr($errors, 'status') ?>>
            <?= select_options(Product::STATUSES, $values['status'] ?? '') ?>
        </select>
        <?= field_error($errors, 'status') ?>
    </div>
    <p class="hint">Les champs marqués d'un * sont obligatoires.</p>
    <div class="actions">
        <button type="submit"><?= e($submit) ?></button>
        <a href="<?= e($cancel) ?>">Annuler</a>
    </div>
</form>

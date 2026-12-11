<h1><?= e($heading) ?></h1>
<?= errors_summary($errors) ?>

<form method="post" action="<?= e($action) ?>" novalidate data-loading="Enregistrement…">
    <?= csrf_field() ?>
    <?= isset($values['id']) ? '' : once_field() ?>
    <div class="field">
        <label for="customer_id">Client <span aria-hidden="true">*</span></label>
        <select id="customer_id" name="customer_id" required data-msg="Choisissez un client dans la liste." <?= invalid_attr($errors, 'customer_id') ?>>
            <?= select_options($customers, $values['customer_id'] ?? '', 'Choisir un client') ?>
        </select>
        <?= field_error($errors, 'customer_id') ?>
        <p class="hint">Client absent de la liste ? <a href="/clients/nouveau">Créer le client</a> d'abord.</p>
    </div>
    <div class="field-row">
        <div class="field">
            <label for="start_date">Premier jour <span aria-hidden="true">*</span></label>
            <input id="start_date" name="start_date" type="date" value="<?= e($values['start_date'] ?? '') ?>" required
                   <?= isset($values['id']) ? '' : 'min="' . date('Y-m-d') . '"' ?> data-msg="Indiquez une date de début valide, à partir d'aujourd'hui."
                   <?= invalid_attr($errors, 'start_date') ?>>
            <?= field_error($errors, 'start_date') ?>
        </div>
        <div class="field">
            <label for="end_date">Dernier jour (inclus) <span aria-hidden="true">*</span></label>
            <input id="end_date" name="end_date" type="date" value="<?= e($values['end_date'] ?? '') ?>" required data-msg="Indiquez une date de fin valide."
                   <?= invalid_attr($errors, 'end_date') ?>>
            <?= field_error($errors, 'end_date') ?>
        </div>
    </div>

    <fieldset class="lines" <?= isset($errors['lines']) ? 'aria-describedby="err-lines"' : '' ?>>
        <legend>Véhicules et options <span aria-hidden="true">*</span></legend>
        <?= field_error($errors, 'lines') ?>
        <div id="lines">
        <?php foreach ($values['rows'] as $i => $row): ?>
            <div class="line">
                <div class="field">
                    <label for="line_product_<?= $i ?>">Produit</label>
                    <select id="line_product_<?= $i ?>" name="line_product[]" <?= invalid_attr($errors, "line_$i") ?>>
                        <?= select_options($products, $row['product_id'], 'Choisir un produit') ?>
                    </select>
                </div>
                <div class="field qty">
                    <label for="line_qty_<?= $i ?>">Quantité</label>
                    <input id="line_qty_<?= $i ?>" name="line_qty[]" type="number" inputmode="numeric" min="1" max="<?= Order::MAX_QTY ?>" step="1"
                           value="<?= e($row['quantity']) ?>" data-msg="La quantité est un nombre entier entre 1 et <?= Order::MAX_QTY ?>.">
                </div>
                <?= field_error($errors, "line_$i") ?>
            </div>
        <?php endforeach; ?>
        </div>
        <button type="button" class="btn-secondary" id="add-line">Ajouter une ligne</button>
        <p class="hint">Les lignes laissées sur « Choisir un produit » sont ignorées. Le prix est celui du jour de l'ajout.</p>
    </fieldset>

    <p class="hint">Les champs marqués d'un * sont obligatoires.</p>
    <div class="actions">
        <button type="submit"><?= e($submit) ?></button>
        <a href="<?= e($cancel) ?>">Annuler</a>
    </div>
</form>

<script>
// La date de fin ne peut pas précéder la date de début (même règle que le serveur)
(function () {
    var start = document.getElementById('start_date'), end = document.getElementById('end_date');
    function sync() { end.min = start.value; }
    start.addEventListener('change', sync); sync();
})();
// « Ajouter une ligne » : copie la dernière ligne vide (sans JavaScript, deux lignes vides restent disponibles)
document.getElementById('add-line').addEventListener('click', function () {
    var box = document.getElementById('lines');
    var last = box.querySelector('.line:last-child');
    var copy = last.cloneNode(true);
    var n = box.querySelectorAll('.line').length;
    copy.querySelectorAll('select, input').forEach(function (el) {
        el.id = el.id.replace(/_\d+$/, '_' + n);
        el.removeAttribute('aria-invalid');
        el.removeAttribute('aria-describedby');
        el.value = el.tagName === 'SELECT' ? '' : '1';
    });
    copy.querySelectorAll('label').forEach(function (l) { l.htmlFor = l.htmlFor.replace(/_\d+$/, '_' + n); });
    copy.querySelectorAll('.field-error').forEach(function (p) { p.remove(); });
    box.appendChild(copy);
    copy.querySelector('select').focus();
});
</script>

<h1><?= e($heading) ?></h1>
<?= errors_summary($errors) ?>

<form method="post" action="<?= e($action) ?>" novalidate data-loading="Enregistrement…">
    <?= csrf_field() ?>
    <?= isset($values['id']) ? '' : once_field() ?>
    <div class="field">
        <label for="name">Nom <span aria-hidden="true">*</span></label>
        <input id="name" name="name" data-msg="Le nom doit contenir entre 2 et 60 caractères." type="text" value="<?= e($values['name'] ?? '') ?>" required minlength="2" maxlength="60"
               <?= invalid_attr($errors, 'name') ?>>
        <?= field_error($errors, 'name') ?>
    </div>
    <div class="field">
        <label for="description">Description (facultative)</label>
        <input id="description" name="description" data-msg="La description ne doit pas dépasser 255 caractères." type="text" value="<?= e($values['description'] ?? '') ?>" maxlength="255"
               <?= invalid_attr($errors, 'description') ?>>
        <?= field_error($errors, 'description') ?>
    </div>
    <p class="hint">Les champs marqués d'un * sont obligatoires.</p>
    <div class="actions">
        <button type="submit"><?= e($submit) ?></button>
        <a href="/categories">Annuler</a>
    </div>
</form>

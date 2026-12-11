<?php
// [libellé, type, obligatoire, attributs de validation (les mêmes règles que Customer::validate), message]
$fields = [
    'first_name'     => ['Prénom', 'text', true, 'maxlength="100" autocomplete="given-name"', 'Le prénom est obligatoire (100 caractères au plus).'],
    'last_name'      => ['Nom', 'text', true, 'maxlength="100" autocomplete="family-name"', 'Le nom est obligatoire (100 caractères au plus).'],
    'phone'          => ['Téléphone', 'tel', true, 'maxlength="30" pattern="[0-9+\\(\\)\\.\\s\\-]+" placeholder="034 11 111 11"', 'Le téléphone ne doit contenir que des chiffres, des espaces et les signes + ( ) . - (30 caractères au plus).'],
    'email'          => ['E-mail (facultatif)', 'email', false, 'maxlength="254" placeholder="nom@exemple.mg"', "L'adresse e-mail n'est pas valide (exemple : nom@exemple.mg)."],
    'address'        => ['Adresse (facultative)', 'text', false, 'maxlength="255"', "L'adresse ne doit pas dépasser 255 caractères."],
    'license_number' => ['Numéro de permis', 'text', true, 'maxlength="50"', 'Le numéro de permis est obligatoire (50 caractères au plus).'],
];
?>
<h1><?= e($heading) ?></h1>

<?= errors_summary($errors) ?>

<form method="post" action="<?= e($action) ?>" novalidate data-loading="Enregistrement…">
    <?= csrf_field() ?>
    <?= isset($values['id']) ? '' : once_field() ?>
    <?php foreach ($fields as $name => [$label, $type, $required, $rules, $msg]): ?>
        <div class="field">
            <label for="<?= e($name) ?>"><?= e($label) ?><?= $required ? ' <span aria-hidden="true">*</span>' : '' ?></label>
            <input id="<?= e($name) ?>" name="<?= e($name) ?>" type="<?= e($type) ?>"
                   value="<?= e($values[$name] ?? '') ?>"
                   <?= $required ? 'required' : '' ?> <?= $rules ?> data-msg="<?= e($msg) ?>"
                   <?= isset($errors[$name]) ? 'aria-invalid="true" aria-describedby="err-' . e($name) . '"' : '' ?>>
            <?php if (isset($errors[$name])): ?>
                <p class="field-error" id="err-<?= e($name) ?>">Erreur : <?= e($errors[$name]) ?></p>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
    <p class="hint">Les champs marqués d'un * sont obligatoires.</p>
    <div class="actions">
        <button type="submit"><?= e($submit) ?></button>
        <a href="<?= e($cancel) ?>">Annuler</a>
    </div>
</form>

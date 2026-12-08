<?php
$fields = [
    'first_name'     => ['Prénom', 'text', true],
    'last_name'      => ['Nom', 'text', true],
    'phone'          => ['Téléphone', 'tel', true],
    'email'          => ['E-mail (facultatif)', 'email', false],
    'address'        => ['Adresse (facultative)', 'text', false],
    'license_number' => ['Numéro de permis', 'text', true],
];
?>
<h1><?= e($heading) ?></h1>

<?php if ($errors): ?>
    <div class="flash flash-error" role="alert">
        Le formulaire contient <?= count($errors) ?> erreur<?= count($errors) > 1 ? 's' : '' ?>. Corrigez les champs signalés ci-dessous.
    </div>
<?php endif; ?>

<form method="post" action="<?= e($action) ?>" novalidate onsubmit="var b=this.querySelector('button[type=submit]'); b.disabled=true; b.textContent='Envoi en cours…';">
    <?= csrf_field() ?>
    <?php foreach ($fields as $name => [$label, $type, $required]): ?>
        <div class="field">
            <label for="<?= e($name) ?>"><?= e($label) ?><?= $required ? ' <span aria-hidden="true">*</span>' : '' ?></label>
            <input id="<?= e($name) ?>" name="<?= e($name) ?>" type="<?= e($type) ?>"
                   value="<?= e($values[$name] ?? '') ?>"
                   <?= $required ? 'required' : '' ?>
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

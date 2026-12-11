<?php
$min = User::PASSWORD_MIN_CHARS;
// [libellé, type, autocomplete, attributs de validation (mêmes règles que User::validateRegistration), message]
$fields = [
    'name'             => ['Nom complet', 'text', 'name', 'minlength="2" maxlength="100"', 'Le nom doit contenir entre 2 et 100 caractères.'],
    'email'            => ['Adresse e-mail', 'email', 'username', 'maxlength="254"', "L'adresse e-mail n'est pas valide (exemple : nom@exemple.mg)."],
    'password'         => ['Mot de passe', 'password', 'new-password', 'minlength="' . $min . '"', 'Le mot de passe doit contenir au moins ' . $min . ' caractères.'],
    'password_confirm' => ['Confirmer le mot de passe', 'password', 'new-password', 'data-same-as="password"', 'Confirmez le mot de passe.'],
];
?>
<h1>Inscription</h1>

<?= errors_summary($errors) ?>

<form method="post" action="/inscription" novalidate data-loading="Création du compte…">
    <?= csrf_field() ?>
    <?php foreach ($fields as $name => [$label, $type, $autocomplete, $rules, $msg]): ?>
        <div class="field">
            <label for="<?= e($name) ?>"><?= e($label) ?> <span aria-hidden="true">*</span></label>
            <input id="<?= e($name) ?>" name="<?= e($name) ?>" type="<?= e($type) ?>" autocomplete="<?= e($autocomplete) ?>" required <?= $rules ?> data-msg="<?= e($msg) ?>"
                   <?= $type !== 'password' ? 'value="' . e($values[$name] ?? '') . '"' : '' ?>
                   <?= isset($errors[$name]) ? 'aria-invalid="true" aria-describedby="err-' . e($name) . '"' : '' ?>>
            <?php if (isset($errors[$name])): ?>
                <p class="field-error" id="err-<?= e($name) ?>">Erreur : <?= e($errors[$name]) ?></p>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
    <p class="hint">Mot de passe : au moins <?= (int) $min ?> caractères. Les champs marqués d'un * sont obligatoires.</p>
    <div class="actions">
        <button type="submit">Créer mon compte</button>
        <a href="/connexion">J'ai déjà un compte</a>
    </div>
</form>

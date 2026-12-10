<?php
$min = User::PASSWORD_MIN_CHARS;
$fields = [
    'name'             => ['Nom complet', 'text', 'name'],
    'email'            => ['Adresse e-mail', 'email', 'username'],
    'password'         => ['Mot de passe', 'password', 'new-password'],
    'password_confirm' => ['Confirmer le mot de passe', 'password', 'new-password'],
];
?>
<h1>Inscription</h1>

<?php if ($errors): ?>
    <div class="flash flash-error" role="alert">
        Le formulaire contient <?= count($errors) ?> erreur<?= count($errors) > 1 ? 's' : '' ?>. Corrigez les champs signalés ci-dessous.
    </div>
<?php endif; ?>

<form method="post" action="/inscription" novalidate onsubmit="var b=this.querySelector('button[type=submit]'); b.disabled=true; b.textContent='Envoi en cours…';">
    <?= csrf_field() ?>
    <?php foreach ($fields as $name => [$label, $type, $autocomplete]): ?>
        <div class="field">
            <label for="<?= e($name) ?>"><?= e($label) ?> <span aria-hidden="true">*</span></label>
            <input id="<?= e($name) ?>" name="<?= e($name) ?>" type="<?= e($type) ?>" autocomplete="<?= e($autocomplete) ?>" required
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

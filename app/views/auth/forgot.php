<h1>Mot de passe oublié</h1>

<p>Saisissez l'adresse e-mail de votre compte. Si elle correspond à un compte, vous recevrez un lien
pour choisir un nouveau mot de passe (valable <?= (int) PasswordReset::TTL_MINUTES ?> minutes, utilisable une seule fois).</p>

<?php if ($error): ?>
    <div class="flash flash-error" role="alert">Erreur : <?= e($error) ?></div>
<?php endif; ?>

<form method="post" action="/mot-de-passe/oublie" novalidate data-loading="Envoi…">
    <?= csrf_field() ?>
    <div class="field">
        <label for="email">Adresse e-mail <span aria-hidden="true">*</span></label>
        <input id="email" name="email" type="email" value="<?= e($email) ?>" required maxlength="254" autocomplete="username"
               data-msg="L'adresse e-mail n'est pas valide (exemple : nom@exemple.mg).">
    </div>
    <div class="actions">
        <button type="submit">Recevoir un lien</button>
        <a href="/connexion">Retour à la connexion</a>
    </div>
</form>

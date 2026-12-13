<h1><?= e(t('Connexion')) ?></h1>

<?php if ($error): ?>
    <div class="flash flash-error" role="alert"><?= e(t('Erreur :')) ?> <?= e(t($error)) ?></div>
<?php endif; ?>

<form method="post" action="/connexion" novalidate data-loading="<?= e(t('Connexion…')) ?>">
    <?= csrf_field() ?>
    <div class="field">
        <label for="email"><?= e(t('Adresse e-mail')) ?></label>
        <input id="email" name="email" type="email" value="<?= e($email) ?>" required autocomplete="username">
    </div>
    <div class="field">
        <label for="password"><?= e(t('Mot de passe')) ?></label>
        <input id="password" name="password" type="password" required autocomplete="current-password">
    </div>
    <div class="actions">
        <button type="submit"><?= e(t('Se connecter')) ?></button>
        <a href="/mot-de-passe/oublie"><?= e(t('Mot de passe oublié ?')) ?></a>
        <a href="/inscription"><?= e(t('Créer un compte')) ?></a>
    </div>
</form>

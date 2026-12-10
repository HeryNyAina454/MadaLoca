<h1>Connexion</h1>

<?php if ($error): ?>
    <div class="flash flash-error" role="alert">Erreur : <?= e($error) ?></div>
<?php endif; ?>

<form method="post" action="/connexion" novalidate onsubmit="var b=this.querySelector('button[type=submit]'); b.disabled=true; b.textContent='Connexion…';">
    <?= csrf_field() ?>
    <div class="field">
        <label for="email">Adresse e-mail</label>
        <input id="email" name="email" type="email" value="<?= e($email) ?>" required autocomplete="username">
    </div>
    <div class="field">
        <label for="password">Mot de passe</label>
        <input id="password" name="password" type="password" required autocomplete="current-password">
    </div>
    <div class="actions">
        <button type="submit">Se connecter</button>
        <a href="/inscription">Créer un compte</a>
    </div>
</form>

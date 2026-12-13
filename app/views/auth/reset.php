<?php $min = User::PASSWORD_MIN_CHARS; ?>
<h1>Choisir un nouveau mot de passe</h1>

<?= errors_summary($errors) ?>

<form method="post" action="/mot-de-passe/reinitialiser" novalidate data-loading="Enregistrement…">
    <?= csrf_field() ?>
    <input type="hidden" name="jeton" value="<?= e($token) ?>">
    <div class="field">
        <label for="password">Nouveau mot de passe <span aria-hidden="true">*</span></label>
        <input id="password" name="password" type="password" required minlength="<?= (int) $min ?>" autocomplete="new-password"
               data-msg="Le mot de passe doit contenir au moins <?= (int) $min ?> caractères." <?= invalid_attr($errors, 'password') ?>>
        <?= field_error($errors, 'password') ?>
    </div>
    <div class="field">
        <label for="password_confirm">Confirmer le nouveau mot de passe <span aria-hidden="true">*</span></label>
        <input id="password_confirm" name="password_confirm" type="password" required autocomplete="new-password" data-same-as="password"
               data-msg="Confirmez le mot de passe." data-msg-same="La confirmation ne correspond pas au mot de passe."
               <?= invalid_attr($errors, 'password_confirm') ?>>
        <?= field_error($errors, 'password_confirm') ?>
    </div>
    <p class="hint">Au moins <?= (int) $min ?> caractères. Après le changement, les sessions ouvertes avec l'ancien mot de passe sont fermées.</p>
    <div class="actions"><button type="submit">Enregistrer le nouveau mot de passe</button></div>
</form>

<?php $min = User::PASSWORD_MIN_CHARS; $roleLabels = ['utilisateur' => 'Utilisateur', 'gestionnaire' => 'Gestionnaire', 'administrateur' => 'Administrateur']; ?>
<h1><?= e(t('Mon profil')) ?></h1>

<dl class="details">
    <dt>Rôle</dt><dd><?= e($roleLabels[$user['role']] ?? $user['role']) ?> <span class="hint">(modifiable uniquement par l'administrateur)</span></dd>
    <dt>Compte créé le</dt><dd><?= e(local_time($user['created_at'], 'Y-m-d')) ?></dd>
    <dt>Adresse e-mail</dt>
    <dd>
        <?= e($user['email']) ?>
        <?php if ($user['email_verified_at'] !== null): ?>
            <span class="badge badge-ok">vérifiée</span>
        <?php else: ?>
            <span class="badge badge-warn">non vérifiée</span> <a href="/verification-email">Recevoir un nouveau lien</a>
        <?php endif; ?>
    </dd>
</dl>

<?php if ($pending): ?>
    <div class="flash flash-info" role="status">
        <div>
            Changement d'adresse en attente : un lien de confirmation a été envoyé à <strong><?= e($pending['email']) ?></strong>
            (valable jusqu'au <?= e(local_time($pending['expires_at'])) ?>). Votre adresse actuelle reste utilisée jusqu'à la confirmation.
            <form method="post" action="/profil/email/annuler" class="inline-form">
                <?= csrf_field() ?>
                <button type="submit" class="btn-link">Annuler ce changement</button>
            </form>
        </div>
    </div>
<?php endif; ?>

<h2><?= e(t('Informations')) ?></h2>
<?= errors_summary($errors) ?>
<form method="post" action="/profil" novalidate data-loading="Enregistrement…">
    <?= csrf_field() ?>
    <div class="field">
        <label for="name">Nom complet <span aria-hidden="true">*</span></label>
        <input id="name" name="name" type="text" value="<?= e($values['name']) ?>" required minlength="2" maxlength="100" autocomplete="name"
               data-msg="Le nom doit contenir entre 2 et 100 caractères." <?= invalid_attr($errors, 'name') ?>>
        <?= field_error($errors, 'name') ?>
    </div>
    <div class="field">
        <label for="email">Adresse e-mail <span aria-hidden="true">*</span></label>
        <input id="email" name="email" type="email" value="<?= e($values['email']) ?>" required maxlength="254" autocomplete="username"
               data-msg="L'adresse e-mail n'est pas valide (exemple : nom@exemple.mg)." <?= invalid_attr($errors, 'email') ?>>
        <?= field_error($errors, 'email') ?>
        <p class="hint">Une nouvelle adresse ne remplace l'actuelle qu'après un clic sur le lien qui lui est envoyé.</p>
    </div>
    <div class="field">
        <label for="current_password">Mot de passe actuel (seulement pour changer d'e-mail)</label>
        <input id="current_password" name="current_password" type="password" autocomplete="current-password" <?= invalid_attr($errors, 'current_password') ?>>
        <?= field_error($errors, 'current_password') ?>
    </div>
    <div class="actions"><button type="submit">Enregistrer le profil</button></div>
</form>

<h2><?= e(t('Changer de mot de passe')) ?></h2>
<?= errors_summary($passwordErrors) ?>
<form method="post" action="/profil/mot-de-passe" novalidate data-loading="Enregistrement…">
    <?= csrf_field() ?>
    <div class="field">
        <label for="old_password">Ancien mot de passe <span aria-hidden="true">*</span></label>
        <input id="old_password" name="old_password" type="password" required autocomplete="current-password"
               data-msg="Saisissez votre ancien mot de passe." <?= invalid_attr($passwordErrors, 'old_password') ?>>
        <?= field_error($passwordErrors, 'old_password') ?>
    </div>
    <div class="field">
        <label for="new_password">Nouveau mot de passe <span aria-hidden="true">*</span></label>
        <input id="new_password" name="new_password" type="password" required minlength="<?= (int) $min ?>" autocomplete="new-password"
               data-msg="Le nouveau mot de passe doit contenir au moins <?= (int) $min ?> caractères." <?= invalid_attr($passwordErrors, 'new_password') ?>>
        <?= field_error($passwordErrors, 'new_password') ?>
    </div>
    <div class="field">
        <label for="new_password_confirm">Confirmer le nouveau mot de passe <span aria-hidden="true">*</span></label>
        <input id="new_password_confirm" name="new_password_confirm" type="password" required autocomplete="new-password" data-same-as="new_password"
               data-msg="Confirmez le nouveau mot de passe." data-msg-same="La confirmation ne correspond pas au nouveau mot de passe."
               <?= invalid_attr($passwordErrors, 'new_password_confirm') ?>>
        <?= field_error($passwordErrors, 'new_password_confirm') ?>
    </div>
    <p class="hint">Au moins <?= (int) $min ?> caractères : une phrase de passe facile à retenir convient très bien.</p>
    <div class="actions"><button type="submit">Changer le mot de passe</button></div>
</form>

<h2 id="preferences"><?= e(t('Préférences')) ?></h2>
<form method="post" action="/profil/preferences" data-loading="<?= e(t('Enregistrement…')) ?>">
    <?= csrf_field() ?>
    <div class="field">
        <label for="language"><?= e(t('Langue de l\'interface')) ?></label>
        <select id="language" name="language"><?= select_options(Preference::LANGUAGES, $prefs['language']) ?></select>
    </div>
    <div class="field check-field">
        <input id="notifications" type="checkbox" name="notifications" value="1" <?= $prefs['notifications'] ? 'checked' : '' ?> aria-describedby="notif-hint">
        <label for="notifications"><?= e(t('Recevoir les notifications par e-mail')) ?></label>
    </div>
    <p class="hint" id="notif-hint"><?= e(t('Un e-mail vous prévient quand une autre personne change le statut d\'une location que vous avez saisie. Les e-mails de sécurité (mot de passe, adresse) sont toujours envoyés.')) ?></p>
    <p class="hint"><?= e(t('Vos préférences sont enregistrées sur le serveur : vous les retrouvez sur tous vos navigateurs.')) ?></p>
    <div class="actions"><button type="submit"><?= e(t('Enregistrer les préférences')) ?></button></div>
</form>

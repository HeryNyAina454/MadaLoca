<h1>Confirmez votre adresse e-mail</h1>

<p>Un lien de confirmation a été envoyé à <strong><?= e($user['email']) ?></strong>.
Ouvrez-le pour accéder aux clients, véhicules et locations. Il est valable <?= (int) EmailVerification::TTL_HOURS ?> heures.</p>

<p class="hint">En attendant, vous pouvez seulement consulter et modifier votre profil. Adresse mal saisie ?
Corrigez-la dans <a href="/profil">votre profil</a> : un lien sera envoyé à la nouvelle adresse.</p>

<form method="post" action="/verification-email/renvoyer" data-loading="Envoi…">
    <?= csrf_field() ?>
    <div class="actions">
        <button type="submit" <?= $wait > 0 ? 'aria-describedby="wait-hint"' : '' ?>>Renvoyer le lien</button>
    </div>
    <?php if ($wait > 0): ?>
        <p class="hint" id="wait-hint">Un lien vient d'être envoyé : vous pourrez en demander un autre dans <?= e(VerificationController::delay($wait)) ?>.</p>
    <?php endif; ?>
</form>

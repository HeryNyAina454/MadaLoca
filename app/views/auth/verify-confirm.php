<h1>Confirmer l'adresse e-mail</h1>

<?php if ($row['kind'] === 'changement'): ?>
    <p>Le compte de <strong><?= e($row['name']) ?></strong> utilisera désormais l'adresse <strong><?= e($row['email']) ?></strong>
    pour se connecter et recevoir les e-mails (au lieu de <?= e($row['current_email']) ?>).</p>
<?php else: ?>
    <p>Confirmez que l'adresse <strong><?= e($row['email']) ?></strong> est bien celle du compte de <strong><?= e($row['name']) ?></strong>.</p>
<?php endif; ?>

<form method="post" action="/verification-email/confirmer" data-loading="Confirmation…">
    <?= csrf_field() ?>
    <input type="hidden" name="jeton" value="<?= e($token) ?>">
    <div class="actions"><button type="submit">Confirmer cette adresse</button></div>
</form>

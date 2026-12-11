<?php
// Page de confirmation commune : rien n'est supprimé tant que l'utilisateur n'a pas validé.
// Variables : $heading, $what (élément concerné), $consequence, $blocked (raison du refus ou null),
//             $action (adresse du POST), $button, $cancel, $danger (suppression définitive ?)
?>
<h1><?= e($heading) ?></h1>
<p>Élément concerné : <strong><?= e($what) ?></strong></p>

<?php if ($blocked): ?>
    <div class="flash flash-error" role="alert">Suppression impossible : <?= e($blocked) ?></div>
    <p><a class="btn" href="<?= e($cancel) ?>">Retour</a></p>
<?php else: ?>
    <?php if (!empty($danger)): ?>
        <div class="flash flash-error" role="alert">Attention : cette suppression est définitive et ne peut pas être annulée.</div>
    <?php endif; ?>
    <p><?= e($consequence) ?></p>
    <form method="post" action="<?= e($action) ?>" data-loading="Suppression…">
        <?= csrf_field() ?>
        <div class="actions">
            <button type="submit" class="btn-danger"><?= e($button) ?></button>
            <a href="<?= e($cancel) ?>">Non, annuler</a>
        </div>
    </form>
<?php endif; ?>

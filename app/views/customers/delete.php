<h1>Supprimer ce client ?</h1>
<p>Vous allez supprimer <strong><?= e($customer['first_name'] . ' ' . $customer['last_name']) ?></strong>
   (permis <?= e($customer['license_number']) ?>).</p>

<?php if ($hasActive): ?>
    <div class="flash flash-error" role="alert">
        Erreur : ce client a des locations réservées ou en cours. Il ne peut pas être supprimé tant qu'elles ne sont pas terminées ou annulées.
    </div>
    <p><a class="btn" href="/clients/<?= (int) $customer['id'] ?>">Retour à la fiche</a></p>
<?php else: ?>
    <p>Le client disparaîtra des listes, mais son historique de locations sera conservé.</p>
    <form method="post" action="/clients/<?= (int) $customer['id'] ?>/supprimer"
          onsubmit="var b=this.querySelector('button[type=submit]'); b.disabled=true;">
        <?= csrf_field() ?>
        <div class="actions">
            <button type="submit" class="btn-danger">Oui, supprimer ce client</button>
            <a href="/clients/<?= (int) $customer['id'] ?>">Non, annuler</a>
        </div>
    </form>
<?php endif; ?>

<?php
$statusLabels = ['reservee' => 'Réservée', 'en_cours' => 'En cours', 'rendue' => 'Rendue', 'annulee' => 'Annulée'];
?>
<p><a href="<?= e($back) ?>">← Retour à la liste</a></p>
<div class="head">
    <h1><?= e($customer['first_name'] . ' ' . $customer['last_name']) ?></h1>
    <div class="actions">
        <a class="btn" href="/clients/<?= (int) $customer['id'] ?>/modifier">Modifier</a>
        <?php if ($canDelete): ?>
            <a class="btn btn-danger" href="/clients/<?= (int) $customer['id'] ?>/supprimer">Supprimer</a>
        <?php endif; ?>
    </div>
</div>

<dl class="details">
    <dt>Téléphone</dt><dd><?= e($customer['phone']) ?></dd>
    <dt>E-mail</dt><dd><?= $customer['email'] ? e($customer['email']) : 'Non renseigné' ?></dd>
    <dt>Adresse</dt><dd><?= $customer['address'] ? e($customer['address']) : 'Non renseignée' ?></dd>
    <dt>Numéro de permis</dt><dd><?= e($customer['license_number']) ?></dd>
    <dt>Client depuis le</dt><dd><?= e(substr($customer['created_at'], 0, 10)) ?></dd>
</dl>

<h2>Locations de ce client</h2>
<?php if ($orders === []): ?>
    <div class="empty"><p>Ce client n'a encore aucune location.</p></div>
<?php else: ?>
    <div class="table-wrap">
    <table>
        <thead><tr><th>N°</th><th>Du</th><th>Au</th><th>Statut</th><th>Total</th></tr></thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
            <tr>
                <td><?= (int) $o['id'] ?></td>
                <td><?= e($o['start_date']) ?></td>
                <td><?= e($o['end_date']) ?></td>
                <td><?= e($statusLabels[$o['status']] ?? $o['status']) ?></td>
                <td><?= e(ariary($o['total'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>

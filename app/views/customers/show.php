<?php
?>
<div class="head">
    <h1><?= e($customer['first_name'] . ' ' . $customer['last_name']) ?></h1>
    <div class="actions">
        <a class="btn" href="/commandes/nouvelle?client=<?= (int) $customer['id'] ?>">Nouvelle location</a>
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
    <div class="empty">
        <p>Ce client n'a encore aucune location.</p>
        <p><a class="btn" href="/commandes/nouvelle?client=<?= (int) $customer['id'] ?>">Créer sa première location</a></p>
    </div>
<?php else: ?>
    <div class="table-wrap">
    <table>
        <thead><tr><th>N°</th><th>Du</th><th>Au</th><th>Statut</th><th class="num">Total</th></tr></thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
            <tr>
                <td><a href="/commandes/<?= (int) $o['id'] ?>"><?= (int) $o['id'] ?></a></td>
                <td><?= e($o['start_date']) ?></td>
                <td><?= e($o['end_date']) ?></td>
                <td><?php $status = $o['status']; include __DIR__ . '/../orders/_status.php'; ?></td>
                <td class="num"><?= e(ariary($o['total'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>

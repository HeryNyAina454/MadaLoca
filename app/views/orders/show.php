<div class="head">
    <h1>Location n° <?= (int) $order['id'] ?></h1>
    <?php if ($canEdit): ?>
        <div class="actions">
            <a class="btn" href="/commandes/<?= (int) $order['id'] ?>/modifier">Modifier</a>
        </div>
    <?php endif; ?>
</div>

<dl class="details">
    <dt>Statut</dt><dd><?php $status = $order['status']; include __DIR__ . '/_status.php'; ?></dd>
    <dt>Client</dt>
    <dd>
        <?php if ($order['customer_deleted_at'] === null): ?>
            <a href="/clients/<?= (int) $order['customer_id'] ?>"><?= e($order['first_name'] . ' ' . $order['last_name']) ?></a>
        <?php else: ?>
            <?= e($order['first_name'] . ' ' . $order['last_name']) ?> (client supprimé)
        <?php endif; ?>
        — <?= e($order['phone']) ?>, permis <?= e($order['license_number']) ?>
    </dd>
    <dt>Période</dt><dd>du <?= e($order['start_date']) ?> au <?= e($order['end_date']) ?> (<?= (int) $order['days'] ?> jour<?= $order['days'] > 1 ? 's' : '' ?>)</dd>
    <dt>Saisie par</dt><dd><?= e($order['user_name']) ?>, le <?= e(local_time($order['created_at'])) ?></dd>
</dl>

<h2>Lignes</h2>
<div class="table-wrap">
<table>
    <thead><tr><th>Produit</th><th class="num">Prix unitaire / jour</th><th class="num">Quantité</th><th class="num">Sous-total / jour</th></tr></thead>
    <tbody>
    <?php $perDay = 0; foreach ($lines as $l): $sub = $l['unit_price'] * $l['quantity']; $perDay += $sub; ?>
        <tr>
            <td><?= e($l['product_name']) ?><?= $l['plate'] ? ' (' . e($l['plate']) . ')' : '' ?></td>
            <td class="num"><?= e(ariary($l['unit_price'])) ?></td>
            <td class="num"><?= (int) $l['quantity'] ?></td>
            <td class="num"><?= e(ariary($sub)) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot>
        <tr><th colspan="3">Par jour</th><td class="num"><?= e(ariary($perDay)) ?></td></tr>
        <tr><th colspan="3">Total (<?= e(ariary($perDay)) ?> × <?= (int) $order['days'] ?> jour<?= $order['days'] > 1 ? 's' : '' ?>)</th><td class="num"><strong><?= e(ariary($order['total'])) ?></strong></td></tr>
    </tfoot>
</table>
</div>
<p class="hint">Le prix unitaire est celui du jour où la ligne a été ajoutée : un changement de tarif ne modifie pas cette location.</p>

<h2>Historique des statuts</h2>
<?php if ($history === []): ?>
    <p class="hint">Aucun changement de statut enregistré pour cette location.</p>
<?php else: ?>
    <ol class="timeline">
    <?php foreach ($history as $h): ?>
        <li>
            <time datetime="<?= e(local_time($h['created_at'], 'Y-m-d\TH:i')) ?>"><?= e(local_time($h['created_at'])) ?></time>
            <span class="timeline-what">
                <?php if ($h['old_status'] === null): ?>
                    Création : <?php $status = $h['new_status']; include __DIR__ . '/_status.php'; ?>
                <?php else: ?>
                    <?php $status = $h['old_status']; include __DIR__ . '/_status.php'; ?>
                    <span aria-hidden="true">→</span><span class="sr-only">devient</span>
                    <?php $status = $h['new_status']; include __DIR__ . '/_status.php'; ?>
                <?php endif; ?>
            </span>
            <span class="timeline-who">par <?= e($h['user_name']) ?></span>
        </li>
    <?php endforeach; ?>
    </ol>
<?php endif; ?>

<?php if ($canDelete): ?>
    <p><a class="btn btn-danger" href="/commandes/<?= (int) $order['id'] ?>/supprimer">Supprimer cette location</a></p>
<?php endif; ?>

<?php if ($transitions): ?>
    <h2>Changer le statut</h2>
    <div class="actions">
    <?php foreach ($transitions as $to => $label): ?>
        <form method="post" action="/commandes/<?= (int) $order['id'] ?>/statut" data-loading="Enregistrement…"
              <?= $to === 'annulee' ? 'data-confirm="Annuler définitivement la location n° ' . (int) $order['id'] . ' ?"' : '' ?>>
            <?= csrf_field() ?>
            <input type="hidden" name="status" value="<?= e($to) ?>">
            <button type="submit" class="<?= $to === 'annulee' ? 'btn-danger' : '' ?>"><?= e($label) ?></button>
        </form>
    <?php endforeach; ?>
    </div>
<?php endif; ?>

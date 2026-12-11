<?php $base = '/commandes'; ?>
<div class="head">
    <h1>Locations</h1>
    <a class="btn" href="/commandes/nouvelle">Nouvelle location</a>
</div>

<?php if ($total === 0): ?>
    <div class="empty">
        <p>Aucune location pour le moment.</p>
        <p><a class="btn" href="/commandes/nouvelle">Créer la première location</a></p>
    </div>
<?php else: ?>
    <p class="count"><?= (int) $total ?> location<?= $total > 1 ? 's' : '' ?> — page <?= (int) $page ?> sur <?= (int) $pages ?></p>
    <div class="table-wrap">
    <table>
        <thead>
            <tr><th>N°</th><th>Client</th><th>Du</th><th>Au</th><th>Statut</th><th class="num">Total</th><th>Saisie par</th><th><span class="sr-only">Actions</span></th></tr>
        </thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
            <tr>
                <td><?= (int) $o['id'] ?></td>
                <td><?= e($o['last_name'] . ' ' . $o['first_name']) ?></td>
                <td><?= e($o['start_date']) ?></td>
                <td><?= e($o['end_date']) ?></td>
                <td><?php $status = $o['status']; include __DIR__ . '/_status.php'; ?></td>
                <td class="num"><?= e(ariary($o['total'])) ?></td>
                <td><?= e($o['user_name']) ?></td>
                <td><a href="/commandes/<?= (int) $o['id'] ?>">Voir le détail</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <?php if ($pages > 1): ?>
    <nav class="pager" aria-label="Pagination">
        <?php if ($page > 1): ?>
            <a href="<?= e(list_url($base, $params, ['page' => $page - 1])) ?>">← Précédent</a>
        <?php endif; ?>
        <?php for ($n = 1; $n <= $pages; $n++): ?>
            <?php if ($n === $page): ?>
                <span class="current" aria-current="page"><?= $n ?></span>
            <?php else: ?>
                <a href="<?= e(list_url($base, $params, ['page' => $n])) ?>"><?= $n ?></a>
            <?php endif; ?>
        <?php endfor; ?>
        <?php if ($page < $pages): ?>
            <a href="<?= e(list_url($base, $params, ['page' => $page + 1])) ?>">Suivant →</a>
        <?php endif; ?>
    </nav>
    <?php endif; ?>
<?php endif; ?>

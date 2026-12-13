<h1><?= e(t('Corbeille')) ?></h1>
<p>Éléments supprimés : ils n'apparaissent plus dans les listes mais restent en base.
   Un gestionnaire peut les <strong>restaurer</strong>.
   <?= $isAdmin ? 'Vous pouvez aussi les effacer définitivement, si aucune donnée ne dépend d\'eux.' : 'Seul l\'administrateur peut les effacer définitivement.' ?></p>
<p class="hint">Restaurer un élément ne restaure pas ce qui dépend de lui. Un élément dont le parent est encore à la corbeille
   (produit dont la catégorie est supprimée, location dont le client est supprimé) se restaure après son parent.</p>

<?php $empty = true; foreach (Trash::TYPES as $type => [$table, $label]): if (!$items[$type]) { continue; } $empty = false; ?>
    <h2><?= e($label) ?>s (<?= count($items[$type]) ?>)</h2>
    <div class="table-wrap">
    <table class="stack">
        <thead><tr><th><?= e($label) ?></th><th>Supprimé le</th><th>Par</th><th><span class="sr-only">Actions</span></th></tr></thead>
        <tbody>
        <?php foreach ($items[$type] as $row): ?>
            <tr>
                <td data-label="<?= e($label) ?>"><?= e($row['label']) ?></td>
                <td data-label="Supprimé le" class="nowrap"><?= e(local_time($row['deleted_at'])) ?></td>
                <td data-label="Par"><?= e($row['deleted_by'] ?? '—') ?></td>
                <td>
                    <div class="row-actions">
                        <form method="post" action="/corbeille/<?= e($type) ?>/<?= (int) $row['id'] ?>/restaurer" class="inline-form" data-loading="Restauration…">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn-secondary">Restaurer<span class="sr-only"> <?= e($row['label']) ?></span></button>
                        </form>
                        <?php if ($isAdmin): ?>
                            <a href="/corbeille/<?= e($type) ?>/<?= (int) $row['id'] ?>/supprimer">Supprimer définitivement<span class="sr-only"> <?= e($row['label']) ?></span></a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endforeach; ?>

<?php if ($empty): ?>
    <div class="empty"><p>La corbeille est vide.</p><p>Les éléments supprimés depuis les listes apparaîtront ici.</p></div>
<?php endif; ?>

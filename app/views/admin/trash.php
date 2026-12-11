<h1>Éléments supprimés</h1>
<p>Ces éléments ont été supprimés par un gestionnaire : ils n'apparaissent plus dans les listes mais restent en base.
   Seul l'administrateur peut les effacer définitivement, si aucune donnée ne dépend d'eux.</p>

<?php $empty = true; foreach (Trash::TYPES as $type => [$table, $label]): if (!$items[$type]) { continue; } $empty = false; ?>
    <h2><?= e($label) ?>s (<?= count($items[$type]) ?>)</h2>
    <div class="table-wrap">
    <table>
        <thead><tr><th><?= e($label) ?></th><th>Supprimé le</th><th><span class="sr-only">Actions</span></th></tr></thead>
        <tbody>
        <?php foreach ($items[$type] as $row): ?>
            <tr>
                <td><?= e($row['label']) ?></td>
                <td><?= e(local_time($row['deleted_at'])) ?></td>
                <td><a href="/admin/supprimes/<?= e($type) ?>/<?= (int) $row['id'] ?>">Supprimer définitivement</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endforeach; ?>

<?php if ($empty): ?>
    <div class="empty"><p>Aucun élément supprimé.</p><p>Les éléments supprimés par un gestionnaire apparaîtront ici.</p></div>
<?php endif; ?>

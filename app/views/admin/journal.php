<?php $base = '/admin/journal'; ?>
<h1><?= e(t('Journal des actions sensibles')) ?></h1>
<p class="hint">Connexions, comptes, rôles et suppressions. Le journal ne contient aucun mot de passe ni aucun jeton.
Heures affichées à l'heure de Madagascar.</p>

<form class="toolbar filters" method="get" action="<?= e($base) ?>" role="search" data-autosubmit>
    <div class="filter">
        <label for="action">Action</label>
        <select id="action" name="action"><?= select_options(AuditLog::ACTIONS, $params['action'], 'Toutes') ?></select>
    </div>
    <div class="filter">
        <label for="user">Utilisateur (auteur ou compte visé)</label>
        <select id="user" name="user"><?= select_options($users, $params['user'], 'Tous') ?></select>
    </div>
    <div class="filter">
        <label for="du">Du</label>
        <input id="du" type="date" name="du" value="<?= e($params['du']) ?>">
    </div>
    <div class="filter">
        <label for="au">au</label>
        <input id="au" type="date" name="au" value="<?= e($params['au']) ?>">
    </div>
    <div class="filter buttons">
        <button type="submit"><?= e(t('Filtrer')) ?></button>
        <?php if ($filtered): ?><a href="<?= e($base) ?>"><?= e(t('Effacer les filtres')) ?></a><?php endif; ?>
    </div>
</form>

<?php if ($total === 0): ?>
    <div class="empty">
        <p><?= $filtered ? 'Aucune action ne correspond à ces critères.' : 'Le journal est vide pour le moment.' ?></p>
        <?php if ($filtered): ?><p><a href="<?= e($base) ?>">Afficher tout le journal</a></p><?php endif; ?>
    </div>
<?php else: ?>
    <p class="count" aria-live="polite"><?= (int) $total ?> action<?= $total > 1 ? 's' : '' ?> — page <?= (int) $page ?> sur <?= (int) $pages ?></p>
    <div class="table-wrap">
    <table class="stack">
        <thead>
            <tr><th>Date</th><th>Action</th><th>Auteur</th><th>Élément visé</th><th>Détails</th><th>Adresse IP</th></tr>
        </thead>
        <tbody>
        <?php foreach ($logs as $l): ?>
            <tr>
                <td data-label="Date" class="nowrap"><?= e(local_time($l['created_at'], 'Y-m-d H:i:s')) ?></td>
                <td data-label="Action"><?= e(AuditLog::ACTIONS[$l['action']] ?? $l['action']) ?></td>
                <td data-label="Auteur"><?= $l['user_id'] !== null ? e($l['user_name']) : '<span class="hint">visiteur</span>' ?></td>
                <td data-label="Élément visé">
                    <?php if ($l['target_type'] === 'utilisateur'): ?>
                        Compte : <?= e($l['target_user_name'] ?? ('n° ' . $l['target_id'])) ?>
                    <?php elseif ($l['target_type'] !== null): ?>
                        <?= e(AuditLog::TARGETS[$l['target_type']] ?? $l['target_type']) ?> n° <?= (int) $l['target_id'] ?>
                    <?php else: ?>
                        —
                    <?php endif; ?>
                </td>
                <td data-label="Détails"><?= e($l['details']) ?></td>
                <td data-label="Adresse IP"><?= e($l['ip'] ?? '') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?= pager($base, $params, $page, $pages) ?>
<?php endif; ?>

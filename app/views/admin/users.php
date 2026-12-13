<?php $base = '/admin/utilisateurs'; $roles = UserAdminController::ROLES; ?>
<h1><?= e(t('Utilisateurs')) ?></h1>
<p class="hint">Seul l'administrateur change les rôles. Chaque changement est inscrit dans le <a href="/admin/journal?action=role_modifie">journal</a>.</p>

<form class="toolbar filters" method="get" action="<?= e($base) ?>" role="search" data-autosubmit>
    <div class="filter">
        <label for="q"><?= e(t('Rechercher')) ?></label>
        <input id="q" type="search" name="q" value="<?= e($params['q']) ?>" placeholder="Nom ou e-mail" data-debounce>
    </div>
    <div class="filter">
        <label for="role">Rôle</label>
        <select id="role" name="role"><?= select_options($roles, $params['role'], 'Tous') ?></select>
    </div>
    <div class="filter buttons">
        <button type="submit"><?= e(t('Filtrer')) ?></button>
        <?php if ($params['q'] !== '' || $params['role'] !== ''): ?><a href="<?= e($base) ?>"><?= e(t('Effacer les filtres')) ?></a><?php endif; ?>
    </div>
</form>

<?php if ($total === 0): ?>
    <div class="empty"><p>Aucun compte ne correspond à ces critères.</p><p><a href="<?= e($base) ?>">Afficher tous les comptes</a></p></div>
<?php else: ?>
    <p class="count" aria-live="polite"><?= (int) $total ?> compte<?= $total > 1 ? 's' : '' ?> — page <?= (int) $page ?> sur <?= (int) $pages ?></p>
    <div class="table-wrap">
    <table class="stack">
        <thead><tr><th>Nom</th><th>E-mail</th><th>État</th><th>Rôle</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td data-label="Nom"><?= e($u['name']) ?></td>
                <td data-label="E-mail"><?= e($u['email']) ?></td>
                <td data-label="État">
                    <?= $u['email_verified_at'] !== null ? '<span class="badge badge-ok">e-mail vérifié</span>' : '<span class="badge badge-warn">e-mail non vérifié</span>' ?>
                    <?= $u['locked_until'] !== null && $u['locked_until'] > gmdate('Y-m-d H:i:s') ? '<span class="badge badge-warn">bloqué</span>' : '' ?>
                </td>
                <td data-label="Rôle">
                    <?php if ((int) $u['id'] === $me): ?>
                        <?= e($roles[$u['role']]) ?> <span class="hint">(vous)</span>
                    <?php else: ?>
                        <form method="post" action="<?= e($base . '/' . (int) $u['id'] . '/role') ?>" class="role-form" data-loading="…"
                              data-confirm="Changer le rôle de <?= e($u['name']) ?> ?">
                            <?= csrf_field() ?>
                            <label class="sr-only" for="role-<?= (int) $u['id'] ?>">Rôle de <?= e($u['name']) ?></label>
                            <select id="role-<?= (int) $u['id'] ?>" name="role"><?= select_options($roles, $u['role']) ?></select>
                            <button type="submit" class="btn-secondary">Changer</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?= pager($base, $params, $page, $pages) ?>
<?php endif; ?>

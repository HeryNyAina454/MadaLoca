<?php
// Administrateur : liste des comptes et changement de rôle.
class UserAdminController
{
    public const ROLES = [
        'utilisateur'    => 'Utilisateur',
        'gestionnaire'   => 'Gestionnaire',
        'administrateur' => 'Administrateur',
    ];

    public function index(): void
    {
        $qs = query_data();
        $params = [
            'q'    => mb_substr(trim((string) ($qs['q'] ?? '')), 0, 100),
            'role' => filter_param('role', array_keys(self::ROLES)),
        ];
        [$users, $total, $page, $pages] = User::search($params, max(1, (int) ($qs['page'] ?? 1)));
        $_SESSION['users_list_url'] = $_SERVER['REQUEST_URI'] ?? '/admin/utilisateurs';
        page('admin/users', [
            'users'  => $users,
            'total'  => $total,
            'page'   => $page,
            'pages'  => $pages,
            'params' => $params,
            'me'     => (int) Auth::user()['id'],
            'crumbs' => crumbs(['Utilisateurs', null]),
        ], 200, 'Utilisateurs');
    }

    public function role(string $id): void
    {
        $target = User::find((int) $id);
        if ($target === null) {
            Flight::notFound();
            return;
        }
        if (!csrf_or_403()) {
            return;
        }
        $role = (string) (post_data()['role'] ?? '');
        $back = remembered_list('users_list_url', '/admin/utilisateurs');

        if (!isset(self::ROLES[$role])) {
            flash('error', 'Erreur : rôle inconnu.');
        } elseif ((int) $target['id'] === (int) Auth::user()['id']) {
            // Évite qu'un administrateur se retire ses propres droits et qu'il ne reste plus aucun administrateur
            flash('error', 'Erreur : vous ne pouvez pas changer votre propre rôle. Demandez à un autre administrateur.');
        } elseif ($role === $target['role']) {
            flash('error', 'Erreur : ' . $target['name'] . ' a déjà le rôle « ' . self::ROLES[$role] . ' ».');
        } else {
            User::changeRole((int) $target['id'], $role);
            AuditLog::record('role_modifie', 'utilisateur', (int) $target['id'],
                $target['name'] . ' : ' . self::ROLES[$target['role']] . ' → ' . self::ROLES[$role]);
            flash('success', 'Succès : ' . $target['name'] . ' a maintenant le rôle « ' . self::ROLES[$role] . ' ». Le changement s\'applique dès sa prochaine page.');
        }
        Flight::redirect($back, 303);
    }
}

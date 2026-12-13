<?php
// Administrateur : consultation du journal des actions sensibles.
class AuditController
{
    public function index(): void
    {
        $params = [
            'action' => filter_param('action', array_keys(AuditLog::ACTIONS)),
            'user'   => filter_param('user', array_column(User::options(), 'id')),
            'du'     => date_param('du'),
            'au'     => date_param('au'),
        ];
        [$logs, $total, $page, $pages] = AuditLog::search($params, max(1, (int) (query_data()['page'] ?? 1)));
        page('admin/journal', [
            'logs'     => $logs,
            'total'    => $total,
            'page'     => $page,
            'pages'    => $pages,
            'params'   => $params,
            'users'    => array_column(User::options(), 'label', 'id'),
            'filtered' => implode('', $params) !== '',
            'crumbs'   => crumbs(['Journal des actions', null]),
        ], 200, 'Journal des actions');
    }
}

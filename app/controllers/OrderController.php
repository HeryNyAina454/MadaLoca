<?php
// Locations (commandes) : tous les connectés les consultent ;
// un utilisateur ne modifie que les siennes ; l'annulation est réservée au gestionnaire.
class OrderController
{
    private const LIST_PATH = '/commandes';
    private const BLANK_ROWS = 2; // lignes vides proposées dans le formulaire

    public function index(): void
    {
        $params = list_params(Order::SORTS, 'debut', 'desc');
        $params['statut'] = filter_param('statut', array_merge(array_keys(Order::STATUSES), array_keys(Order::STATUS_GROUPS)));
        $params['du'] = date_param('du');
        $params['au'] = date_param('au');
        $params['mes'] = filter_param('mes', ['1']);
        $params['retard'] = filter_param('retard', ['1']);

        $filters = $params;
        if ($params['mes'] === '1') {
            $filters['user_id'] = (int) Auth::user()['id'];
        }
        [$orders, $total, $page, $pages, $sum] = Order::search($filters, $params['tri'], $params['ordre'], $params['page']);

        // On mémorise la liste (recherche, filtres, tri, page) pour y revenir depuis la fiche
        $_SESSION['commandes_list_url'] = $_SERVER['REQUEST_URI'] ?? self::LIST_PATH;

        unset($params['page']);
        page('orders/index', [
            'orders'   => $orders,
            'total'    => $total,
            'sum'      => $sum,
            'page'     => $page,
            'pages'    => $pages,
            'params'   => $params,
            'filtered' => $params['q'] !== '' || $params['statut'] !== '' || $params['du'] !== ''
                          || $params['au'] !== '' || $params['mes'] !== '' || $params['retard'] !== '',
        ], 200, 'Locations');
    }

    public function show(string $id): void
    {
        $order = $this->findOr404((int) $id);
        if ($order === null) {
            return;
        }
        $user = Auth::user();
        page('orders/show', [
            'order'       => $order,
            'lines'       => Order::lines((int) $id),
            'history'     => Order::statusHistory((int) $id),
            'canEdit'     => Order::canEdit($order, $user),
            'transitions' => Order::allowedTransitions($order, $user),
            'canDelete'   => Auth::hasRole(Order::MANAGER_ROLES) && in_array($order['status'], Order::DELETABLE_STATUSES, true),
            'crumbs'      => crumbs(['Locations', remembered_list('commandes_list_url', self::LIST_PATH)], ['Location n° ' . (int) $id, null]),
        ], 200, 'Location n° ' . (int) $id);
    }

    public function create(): void
    {
        $customerId = (string) (query_data()['client'] ?? '');
        $this->form([
            'customer_id' => ctype_digit($customerId) ? $customerId : '',
            'start_date'  => date('Y-m-d'),
            'end_date'    => date('Y-m-d', strtotime('+1 day')),
            'rows'        => [],
        ], [], self::LIST_PATH, 'Nouvelle location', 'Enregistrer le brouillon');
    }

    public function store(): void
    {
        if (!csrf_or_403() || !once_or_redirect('/commandes')) {
            return;
        }
        [$values, $lines, $errors] = Order::validate(post_data());
        if ($errors === []) {
            $id = Order::create($values, $lines, (int) Auth::user()['id']);
            flash('success', 'Succès : la location n° ' . $id . ' a été enregistrée en brouillon. Validez-la pour réserver les véhicules.');
            once_done('/commandes/' . $id);
            Flight::redirect('/commandes/' . $id, 303);
            return;
        }
        $this->form($values, $errors, self::LIST_PATH, 'Nouvelle location', 'Enregistrer le brouillon', 422);
    }

    public function edit(string $id): void
    {
        $order = $this->findEditable((int) $id);
        if ($order === null) {
            return;
        }
        $values = $order;
        $values['rows'] = array_map(
            fn ($l) => ['product_id' => (string) $l['product_id'], 'quantity' => (string) $l['quantity']],
            Order::lines((int) $id)
        );
        $this->form($values, [], "/commandes/$id/modifier", 'Modifier la location n° ' . (int) $id, 'Enregistrer');
    }

    public function update(string $id): void
    {
        $order = $this->findEditable((int) $id);
        if ($order === null || !csrf_or_403()) {
            return;
        }
        [$values, $lines, $errors] = Order::validate(post_data(), $order);
        if ($errors === []) {
            Order::update((int) $id, $values, $lines);
            flash('success', 'Succès : la location a été modifiée et son total recalculé.');
            Flight::redirect("/commandes/$id", 303);
            return;
        }
        $values['id'] = (int) $id;
        $this->form($values, $errors, "/commandes/$id/modifier", 'Modifier la location n° ' . (int) $id, 'Enregistrer', 422);
    }

    /** Changement de statut (valider, remettre, retour, annuler). */
    public function status(string $id): void
    {
        $order = $this->findOr404((int) $id);
        if ($order === null || !csrf_or_403()) {
            return;
        }
        $to = (string) (post_data()['status'] ?? '');
        $user = Auth::user();

        if (!isset(Order::TRANSITIONS[$order['status']][$to])) {
            flash('error', 'Erreur : ce changement de statut n\'est pas possible pour une location « '
                . Order::STATUSES[$order['status']] . ' ».');
            Flight::redirect("/commandes/$id", 303);
            return;
        }
        if (!Order::canChangeStatus($order, $user, $to)) {
            throw new AccessDenied(); // page 403 : rôle insuffisant ou location d'un autre employé
        }
        if ($to === 'reservee') {
            $problems = Order::availabilityErrors($order);
            if ($problems !== []) {
                flash('error', 'Erreur : la location ne peut pas être validée. ' . implode(' ', $problems));
                Flight::redirect("/commandes/$id", 303);
                return;
            }
        }

        if (Order::changeStatus((int) $id, $order['status'], $to, (int) $user['id'])) {
            $this->notifyOwner($order, $to, $user);
            flash('success', 'Succès : la location est maintenant « ' . Order::STATUSES[$to] . ' ».');
        } else {
            flash('error', 'Erreur : la location a été modifiée entre-temps. Vérifiez son statut.');
        }
        Flight::redirect("/commandes/$id", 303);
    }

    /** Confirmation avant la suppression logique (gestionnaire) : brouillons et locations annulées seulement. */
    public function confirmDelete(string $id): void
    {
        $order = $this->findOr404((int) $id);
        if ($order === null) {
            return;
        }
        $deletable = in_array($order['status'], Order::DELETABLE_STATUSES, true);
        page('confirm-delete', [
            'crumbs'      => crumbs(['Locations', remembered_list('commandes_list_url', self::LIST_PATH)],
                                    ['Location n° ' . (int) $id, "/commandes/$id"], ['Supprimer', null]),
            'heading'     => 'Supprimer la location n° ' . (int) $id . ' ?',
            'what'        => 'Location de ' . $order['first_name'] . ' ' . $order['last_name'] . ' du ' . $order['start_date'] . ' au ' . $order['end_date'],
            'consequence' => 'La location disparaîtra des listes et du tableau de bord. Ses lignes restent en base jusqu\'à une suppression définitive par l\'administrateur.',
            'blocked'     => $deletable ? null : 'seule une location en brouillon ou annulée peut être supprimée. Une location réservée doit d\'abord être annulée ; une location en cours ou rendue fait partie de l\'historique.',
            'action'      => "/commandes/$id/supprimer",
            'button'      => 'Oui, supprimer cette location',
            'cancel'      => "/commandes/$id",
        ], 200, 'Supprimer la location');
    }

    public function destroy(string $id): void
    {
        $order = $this->findOr404((int) $id);
        if ($order === null || !csrf_or_403()) {
            return;
        }
        if (!in_array($order['status'], Order::DELETABLE_STATUSES, true)) {
            flash('error', 'Erreur : seule une location en brouillon ou annulée peut être supprimée.');
            Flight::redirect("/commandes/$id", 303);
            return;
        }
        Order::softDelete((int) $id);
        AuditLog::record('suppression_logique', 'location', (int) $id,
            'Location n° ' . (int) $id . ' de ' . $order['first_name'] . ' ' . $order['last_name'] . ' (' . Order::STATUSES[$order['status']] . ', ' . ariary($order['total']) . ')');
        flash('success', 'Succès : la location n° ' . (int) $id . ' a été supprimée.');
        Flight::redirect($_SESSION['commandes_list_url'] ?? self::LIST_PATH, 303);
    }

    // --- Méthodes privées ---

    /**
     * Notification par e-mail à l'employé qui a saisi la location, quand QUELQU'UN D'AUTRE change son statut,
     * seulement s'il a laissé les notifications activées dans ses préférences. Écrite dans SA langue.
     */
    private function notifyOwner(array $order, string $to, array $by): void
    {
        $ownerId = (int) $order['user_id'];
        if ($ownerId === (int) $by['id']) {
            return;
        }
        $prefs = Preference::get($ownerId);
        $owner = User::find($ownerId);
        if ($owner === null || !$prefs['notifications']) {
            return;
        }
        $l = $prefs['language'];
        Mailer::send($owner['email'], t('MadaLoca : location n° {n} modifiée', ['n' => (int) $order['id']], $l),
            t('Bonjour {nom},', ['nom' => $owner['name']], $l) . "\n\n"
            . t('{auteur} a changé le statut de votre location n° {n} ({client}) : {avant} → {apres}.', [
                'auteur' => $by['name'], 'n' => (int) $order['id'], 'client' => $order['first_name'] . ' ' . $order['last_name'],
                'avant' => t(Order::STATUSES[$order['status']], [], $l), 'apres' => t(Order::STATUSES[$to], [], $l),
            ], $l) . "\n" . APP_URL . '/commandes/' . (int) $order['id'] . "\n\n"
            . t('Vous recevez ce message car les notifications sont activées dans votre profil.', [], $l) . "\n");
    }

    private function findOr404(int $id): ?array
    {
        $order = Order::find($id);
        if ($order === null) {
            Flight::notFound();
        }
        return $order;
    }

    /** Location modifiable par l'utilisateur connecté, sinon 404 ou 403 (ou retour à la fiche si le statut l'interdit). */
    private function findEditable(int $id): ?array
    {
        $order = $this->findOr404($id);
        if ($order === null) {
            return null;
        }
        if (!in_array($order['status'], Order::EDITABLE_STATUSES, true)) {
            flash('error', 'Erreur : une location « ' . Order::STATUSES[$order['status']] . ' » ne peut plus être modifiée.');
            Flight::redirect("/commandes/$id", 303);
            return null;
        }
        if (!Order::canEdit($order, Auth::user())) {
            throw new AccessDenied();
        }
        return $order;
    }

    private function form(array $values, array $errors, string $action, string $title, string $submit, int $status = 200): void
    {
        $rows = $values['rows'] ?? [];
        for ($i = 0; $i < self::BLANK_ROWS; $i++) {
            $rows[] = ['product_id' => '', 'quantity' => '1'];
        }
        $values['rows'] = $rows;

        $list = ['Locations', remembered_list('commandes_list_url', self::LIST_PATH)];
        page('orders/form', [
            'crumbs'    => isset($values['id'])
                ? crumbs($list, ['Location n° ' . (int) $values['id'], '/commandes/' . $values['id']], ['Modifier', null])
                : crumbs($list, ['Nouvelle location', null]),
            'values'    => $values,
            'errors'    => $errors,
            'action'    => $action,
            'heading'   => $title,
            'submit'    => $submit,
            'customers' => Order::customerOptions(),
            'products'  => Order::productOptions(array_column($rows, 'product_id')),
            'cancel'    => isset($values['id']) ? '/commandes/' . $values['id'] : self::LIST_PATH,
        ], $status, $title);
    }
}

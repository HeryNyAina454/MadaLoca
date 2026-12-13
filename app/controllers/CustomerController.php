<?php
class CustomerController
{
    private const LIST_PATH = '/clients';

    public function index(): void
    {
        $params = list_params(Customer::SORTS, 'nom');
        [$customers, $total, $page, $pages] = Customer::paginate($params['q'], $params['tri'], $params['ordre'], $params['page']);

        // On mémorise la liste (recherche, tri, page) pour y revenir depuis la fiche
        $_SESSION['clients_list_url'] = $_SERVER['REQUEST_URI'] ?? self::LIST_PATH;

        unset($params['page']);
        page('customers/index', [
            'customers' => $customers,
            'total'     => $total,
            'page'      => $page,
            'pages'     => $pages,
            'params'    => $params,
        ], 200, 'Clients');
    }

    public function show(string $id): void
    {
        $customer = $this->findOr404((int) $id);
        if ($customer === null) {
            return;
        }
        page('customers/show', [
            'customer' => $customer,
            'orders'   => Customer::orders((int) $id),
            'crumbs'   => crumbs(['Clients', remembered_list('clients_list_url', self::LIST_PATH)],
                                 [$customer['first_name'] . ' ' . $customer['last_name'], null]),
            'canDelete' => Auth::hasRole(['gestionnaire', 'administrateur']),
        ], 200, $customer['first_name'] . ' ' . $customer['last_name']);
    }

    public function create(): void
    {
        $this->form(['first_name' => '', 'last_name' => '', 'phone' => '', 'email' => '',
                     'address' => '', 'license_number' => ''], [], '/clients', 'Nouveau client', 'Créer le client');
    }

    public function store(): void
    {
        if (!$this->checkCsrf() || !once_or_redirect('/clients')) {
            return;
        }
        [$values, $errors] = Customer::validate(Flight::request()->data->getData());

        if ($errors === []) {
            try {
                $id = Customer::create($values);
            } catch (PDOException $e) {
                // Course entre deux envois : la contrainte d'unicité de la base a le dernier mot
                if ($e->getCode() === '23000') {
                    $errors['license_number'] = 'Ce numéro de permis est déjà enregistré pour un autre client.';
                } else {
                    throw $e;
                }
            }
            if ($errors === []) {
                flash('success', 'Succès : le client a été créé.');
                once_done('/clients/' . $id);
                Flight::redirect('/clients/' . $id, 303); // Post/Redirect/Get
                return;
            }
        }
        $this->form($values, $errors, '/clients', 'Nouveau client', 'Créer le client', 422);
    }

    public function edit(string $id): void
    {
        $customer = $this->findOr404((int) $id);
        if ($customer === null) {
            return;
        }
        $this->form($customer, [], "/clients/$id/modifier", 'Modifier le client', 'Enregistrer');
    }

    public function update(string $id): void
    {
        $customer = $this->findOr404((int) $id);
        if ($customer === null || !$this->checkCsrf()) {
            return;
        }
        [$values, $errors] = Customer::validate(Flight::request()->data->getData(), (int) $id);

        if ($errors === []) {
            try {
                Customer::update((int) $id, $values);
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $errors['license_number'] = 'Ce numéro de permis est déjà enregistré pour un autre client.';
                } else {
                    throw $e;
                }
            }
            if ($errors === []) {
                flash('success', 'Succès : les modifications ont été enregistrées.');
                Flight::redirect("/clients/$id", 303);
                return;
            }
        }
        $values['id'] = (int) $id;
        $this->form($values, $errors, "/clients/$id/modifier", 'Modifier le client', 'Enregistrer', 422);
    }

    /** Page de confirmation : rien n'est supprimé tant que l'utilisateur n'a pas validé. */
    public function confirmDelete(string $id): void
    {
        $customer = $this->findOr404((int) $id);
        if ($customer === null) {
            return;
        }
        page('customers/delete', [
            'crumbs'    => crumbs(['Clients', remembered_list('clients_list_url', self::LIST_PATH)],
                                  [$customer['first_name'] . ' ' . $customer['last_name'], '/clients/' . $customer['id']],
                                  ['Supprimer', null]),
            'customer'  => $customer,
            'hasActive' => Customer::hasActiveOrders((int) $id),
        ], 200, 'Supprimer le client');
    }

    public function destroy(string $id): void
    {
        $customer = $this->findOr404((int) $id);
        if ($customer === null || !$this->checkCsrf()) {
            return;
        }
        if (Customer::hasActiveOrders((int) $id)) {
            flash('error', 'Erreur : ce client a des locations en brouillon, réservées ou en cours. Terminez-les ou annulez-les avant de le supprimer.');
            Flight::redirect("/clients/$id", 303);
            return;
        }
        Customer::softDelete((int) $id);
        AuditLog::record('suppression_logique', 'client', (int) $id,
            $customer['first_name'] . ' ' . $customer['last_name'] . ' (permis ' . $customer['license_number'] . ')');
        flash('success', 'Succès : le client a été supprimé (son historique de locations est conservé).');
        Flight::redirect($_SESSION['clients_list_url'] ?? self::LIST_PATH, 303);
    }

    // --- Méthodes privées ---

    private function findOr404(int $id): ?array
    {
        $customer = Customer::find($id);
        if ($customer === null) {
            Flight::notFound(); // identifiant inexistant ou client supprimé
        }
        return $customer;
    }

    private function checkCsrf(): bool
    {
        if (csrf_valid()) {
            return true;
        }
        page('error', [
            'heading' => 'Erreur 403 : formulaire expiré',
            'message' => 'Votre session a expiré ou le formulaire est invalide. Retournez à la page précédente et réessayez.',
        ], 403, 'Formulaire expiré');
        return false;
    }

    private function form(array $values, array $errors, string $action, string $title, string $submit, int $status = 200): void
    {
        $crumbs = isset($values['id'])
            ? crumbs(['Clients', remembered_list('clients_list_url', self::LIST_PATH)],
                     [trim(($values['first_name'] ?? '') . ' ' . ($values['last_name'] ?? '')) ?: 'Client', '/clients/' . $values['id']],
                     ['Modifier', null])
            : crumbs(['Clients', remembered_list('clients_list_url', self::LIST_PATH)], ['Nouveau client', null]);
        page('customers/form', [
            'crumbs' => $crumbs,
            'values' => $values, 'errors' => $errors, 'action' => $action,
            'heading' => $title, 'submit' => $submit,
            'cancel' => isset($values['id']) ? '/clients/' . $values['id'] : '/clients',
        ], $status, $title);
    }
}

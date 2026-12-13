<?php
// Produits (véhicules et options) : lecture pour tous les connectés, écriture pour le gestionnaire et l'administrateur
class ProductController
{
    private const LIST_PATH = '/produits';

    public function index(): void
    {
        $categories = Category::options();
        $params = list_params(Product::SORTS, 'nom');
        $params['categorie'] = filter_param('categorie', array_keys($categories));
        $params['type'] = filter_param('type', array_keys(Product::KINDS));
        $params['etat'] = filter_param('etat', array_keys(Product::STATUSES));
        $params['alerte'] = filter_param('alerte', ['stock_bas']);

        [$products, $total, $page, $pages] = Product::search($params, $params['tri'], $params['ordre'], $params['page']);

        $_SESSION['produits_list_url'] = $_SERVER['REQUEST_URI'] ?? self::LIST_PATH;

        unset($params['page']);
        page('products/index', [
            'products'   => $products,
            'total'      => $total,
            'page'       => $page,
            'pages'      => $pages,
            'params'     => $params,
            'categories' => $categories,
            'filtered'   => $params['q'] !== '' || $params['categorie'] !== '' || $params['type'] !== '' || $params['etat'] !== '' || $params['alerte'] !== '',
            'canEdit'    => self::canEdit(),
        ], 200, 'Produits');
    }

    public function show(string $id): void
    {
        $product = $this->findOr404((int) $id);
        if ($product === null) {
            return;
        }
        page('products/show', [
            'product' => $product,
            'crumbs'  => crumbs(['Produits', remembered_list('produits_list_url', self::LIST_PATH)], [$product['name'], null]),
            'canEdit' => self::canEdit(),
        ], 200, $product['name']);
    }

    public function create(): void
    {
        $this->form([
            'name' => '', 'kind' => 'vehicule', 'category_id' => '', 'plate' => '',
            'daily_price' => '', 'stock' => '1', 'status' => 'disponible',
        ], [], self::LIST_PATH, 'Nouveau produit', 'Créer le produit');
    }

    public function store(): void
    {
        if (!csrf_or_403() || !once_or_redirect('/produits')) {
            return;
        }
        [$values, $errors] = Product::validate(post_data());

        if ($errors === []) {
            try {
                $id = Product::create($values);
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') {
                    throw $e;
                }
                $errors['plate'] = 'Cette immatriculation est déjà utilisée par un autre véhicule.';
            }
            if ($errors === []) {
                flash('success', 'Succès : le produit a été créé.');
                once_done('/produits/' . $id);
                Flight::redirect('/produits/' . $id, 303);
                return;
            }
        }
        $this->form($values, $errors, self::LIST_PATH, 'Nouveau produit', 'Créer le produit', 422);
    }

    public function edit(string $id): void
    {
        $product = $this->findOr404((int) $id);
        if ($product === null) {
            return;
        }
        $this->form($product, [], "/produits/$id/modifier", 'Modifier le produit', 'Enregistrer');
    }

    public function update(string $id): void
    {
        $product = $this->findOr404((int) $id);
        if ($product === null || !csrf_or_403()) {
            return;
        }
        [$values, $errors] = Product::validate(post_data(), (int) $id);

        if ($errors === []) {
            try {
                Product::update((int) $id, $values);
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') {
                    throw $e;
                }
                $errors['plate'] = 'Cette immatriculation est déjà utilisée par un autre véhicule.';
            }
            if ($errors === []) {
                flash('success', 'Succès : les modifications du produit ont été enregistrées.');
                Flight::redirect("/produits/$id", 303);
                return;
            }
        }
        $values['id'] = (int) $id;
        $this->form($values, $errors, "/produits/$id/modifier", 'Modifier le produit', 'Enregistrer', 422);
    }

    /** Confirmation avant la suppression logique. */
    public function confirmDelete(string $id): void
    {
        $product = $this->findOr404((int) $id);
        if ($product === null) {
            return;
        }
        page('confirm-delete', [
            'crumbs'      => crumbs(['Produits', remembered_list('produits_list_url', self::LIST_PATH)],
                                    [$product['name'], "/produits/$id"], ['Supprimer', null]),
            'heading'     => 'Supprimer ce produit ?',
            'what'        => $product['name'] . ($product['plate'] ? ' (' . $product['plate'] . ')' : ''),
            'consequence' => 'Le produit disparaîtra des listes et ne pourra plus être loué. Les anciennes locations le garderont dans leur historique.',
            'blocked'     => Product::inActiveOrders((int) $id)
                ? 'ce produit figure sur une location en brouillon, réservée ou en cours. Terminez-la ou retirez-le de la location d\'abord.'
                : null,
            'action'      => "/produits/$id/supprimer",
            'button'      => 'Oui, supprimer ce produit',
            'cancel'      => "/produits/$id",
        ], 200, 'Supprimer le produit');
    }

    public function destroy(string $id): void
    {
        $product = $this->findOr404((int) $id);
        if ($product === null || !csrf_or_403()) {
            return;
        }
        if (Product::inActiveOrders((int) $id)) {
            flash('error', 'Erreur : ce produit figure sur une location en cours ou à venir. Il ne peut pas être supprimé.');
            Flight::redirect("/produits/$id", 303);
            return;
        }
        Product::softDelete((int) $id);
        AuditLog::record('suppression_logique', 'produit', (int) $id, $product['name'] . ($product['plate'] ? ' (' . $product['plate'] . ')' : ''));
        flash('success', 'Succès : le produit a été supprimé (les anciennes locations le gardent dans leur historique).');
        Flight::redirect($_SESSION['produits_list_url'] ?? self::LIST_PATH, 303);
    }

    // --- Méthodes privées ---

    private static function canEdit(): bool
    {
        return Auth::hasRole(['gestionnaire', 'administrateur']);
    }

    private function findOr404(int $id): ?array
    {
        $product = Product::find($id);
        if ($product === null) {
            Flight::notFound();
        }
        return $product;
    }

    private function form(array $values, array $errors, string $action, string $title, string $submit, int $status = 200): void
    {
        $list = ['Produits', remembered_list('produits_list_url', self::LIST_PATH)];
        page('products/form', [
            'crumbs'     => isset($values['id'])
                ? crumbs($list, [($values['name'] ?? '') ?: 'Produit', '/produits/' . $values['id']], ['Modifier', null])
                : crumbs($list, ['Nouveau produit', null]),
            'values'     => $values,
            'errors'     => $errors,
            'action'     => $action,
            'heading'    => $title,
            'submit'     => $submit,
            'categories' => Category::options(),
            'cancel'     => isset($values['id']) ? '/produits/' . $values['id'] : self::LIST_PATH,
        ], $status, $title);
    }
}

<?php
// Catégories : lecture pour tous les connectés, écriture pour le gestionnaire et l'administrateur
class CategoryController
{
    public function index(): void
    {
        page('categories/index', [
            'categories' => Category::allWithCounts(),
            'canEdit'    => Auth::hasRole(['gestionnaire', 'administrateur']),
        ], 200, 'Catégories');
    }

    public function create(): void
    {
        $this->form(['name' => '', 'description' => ''], [], '/categories', 'Nouvelle catégorie', 'Créer la catégorie');
    }

    public function store(): void
    {
        if (!csrf_or_403() || !once_or_redirect('/categories')) {
            return;
        }
        [$values, $errors] = Category::validate(post_data());
        if ($errors === []) {
            try {
                Category::create($values);
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') {
                    throw $e;
                }
                $errors['name'] = 'Une catégorie porte déjà ce nom.';
            }
            if ($errors === []) {
                flash('success', 'Succès : la catégorie a été créée.');
                once_done('/categories');
                Flight::redirect('/categories', 303);
                return;
            }
        }
        $this->form($values, $errors, '/categories', 'Nouvelle catégorie', 'Créer la catégorie', 422);
    }

    public function edit(string $id): void
    {
        $category = $this->findOr404((int) $id);
        if ($category === null) {
            return;
        }
        $this->form($category, [], "/categories/$id/modifier", 'Modifier la catégorie', 'Enregistrer');
    }

    public function update(string $id): void
    {
        $category = $this->findOr404((int) $id);
        if ($category === null || !csrf_or_403()) {
            return;
        }
        [$values, $errors] = Category::validate(post_data(), (int) $id);
        if ($errors === []) {
            try {
                Category::update((int) $id, $values);
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') {
                    throw $e;
                }
                $errors['name'] = 'Une catégorie porte déjà ce nom.';
            }
            if ($errors === []) {
                flash('success', 'Succès : la catégorie a été modifiée.');
                Flight::redirect('/categories', 303);
                return;
            }
        }
        $values['id'] = (int) $id;
        $this->form($values, $errors, "/categories/$id/modifier", 'Modifier la catégorie', 'Enregistrer', 422);
    }

    public function confirmDelete(string $id): void
    {
        $category = $this->findOr404((int) $id);
        if ($category === null) {
            return;
        }
        $n = Category::activeProductCount((int) $id);
        page('confirm-delete', [
            'crumbs'      => crumbs(['Catégories', '/categories'], [$category['name'], null], ['Supprimer', null]),
            'heading'     => 'Supprimer cette catégorie ?',
            'what'        => $category['name'],
            'consequence' => 'La catégorie disparaîtra des listes et des formulaires.',
            'blocked'     => $n > 0 ? "$n produit(s) sont encore rangés dans cette catégorie. Changez leur catégorie ou supprimez-les d'abord." : null,
            'action'      => "/categories/$id/supprimer",
            'button'      => 'Oui, supprimer cette catégorie',
            'cancel'      => '/categories',
        ], 200, 'Supprimer la catégorie');
    }

    public function destroy(string $id): void
    {
        $category = $this->findOr404((int) $id);
        if ($category === null || !csrf_or_403()) {
            return;
        }
        if (Category::activeProductCount((int) $id) > 0) {
            flash('error', 'Erreur : des produits sont encore rangés dans cette catégorie. Elle ne peut pas être supprimée.');
        } else {
            Category::softDelete((int) $id);
            AuditLog::record('suppression_logique', 'categorie', (int) $id, $category['name']);
            flash('success', 'Succès : la catégorie a été supprimée.');
        }
        Flight::redirect('/categories', 303);
    }

    private function findOr404(int $id): ?array
    {
        $category = Category::find($id);
        if ($category === null) {
            Flight::notFound();
        }
        return $category;
    }

    private function form(array $values, array $errors, string $action, string $title, string $submit, int $status = 200): void
    {
        page('categories/form', [
            'crumbs' => crumbs(['Catégories', '/categories'], [$title, null]),
            'values' => $values, 'errors' => $errors, 'action' => $action,
            'heading' => $title, 'submit' => $submit,
        ], $status, $title);
    }
}

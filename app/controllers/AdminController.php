<?php
// Administrateur : éléments supprimés logiquement et suppression définitive
class AdminController
{
    // Type dans l'adresse => type d'élément du journal
    private const TARGET = ['clients' => 'client', 'produits' => 'produit', 'categories' => 'categorie', 'commandes' => 'location'];

    public function trash(): void
    {
        page('admin/trash', ['items' => Trash::all(), 'crumbs' => crumbs(['Éléments supprimés', null])], 200, 'Éléments supprimés');
    }

    public function confirmPurge(string $type, string $id): void
    {
        $item = $this->findOr404($type, (int) $id);
        if ($item === null) {
            return;
        }
        $label = Trash::TYPES[$type][1];
        page('confirm-delete', [
            'crumbs'      => crumbs(['Éléments supprimés', '/admin/supprimes'], ['Suppression définitive', null]),
            'heading'     => 'Supprimer définitivement ?',
            'what'        => $label . ' : ' . $item['label'],
            'consequence' => $type === 'commandes'
                ? 'La location, toutes ses lignes et l\'historique de ses statuts seront effacés de la base de données (la suppression reste inscrite au journal).'
                : 'L\'élément sera effacé de la base de données.',
            'blocked'     => Trash::blocker($type, (int) $id),
            'action'      => "/admin/supprimes/$type/$id",
            'button'      => 'Oui, supprimer définitivement',
            'cancel'      => '/admin/supprimes',
            'danger'      => true,
        ], 200, 'Suppression définitive');
    }

    public function purge(string $type, string $id): void
    {
        $item = $this->findOr404($type, (int) $id);
        if ($item === null || !csrf_or_403()) {
            return;
        }
        $blocker = Trash::blocker($type, (int) $id);
        if ($blocker !== null || !Trash::purge($type, (int) $id)) {
            flash('error', 'Erreur : suppression définitive impossible. ' . ($blocker ?? 'Des données liées existent encore.'));
        } else {
            AuditLog::record('suppression_definitive', self::TARGET[$type], (int) $id, $item['label']);
            flash('success', 'Succès : « ' . $item['label'] . ' » a été supprimé définitivement.');
        }
        Flight::redirect('/admin/supprimes', 303);
    }

    private function findOr404(string $type, int $id): ?array
    {
        $item = isset(Trash::TYPES[$type]) ? Trash::find($type, $id) : null;
        if ($item === null) {
            Flight::notFound();
        }
        return $item;
    }
}

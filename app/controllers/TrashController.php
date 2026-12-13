<?php
// Corbeille : éléments supprimés logiquement.
// Consultation et restauration : gestionnaire et administrateur. Suppression définitive : administrateur seulement.
class TrashController
{
    private const PATH = '/corbeille';

    public function index(): void
    {
        page('trash', [
            'items'   => Trash::all(),
            'isAdmin' => Auth::hasRole(['administrateur']),
            'crumbs'  => crumbs(['Corbeille', null]),
        ], 200, 'Corbeille');
    }

    public function restore(string $type, string $id): void
    {
        $item = $this->findOr404($type, (int) $id);
        if ($item === null || !csrf_or_403()) {
            return;
        }
        $blocker = Trash::restoreBlocker($type, (int) $id);
        if ($blocker !== null || !Trash::restore($type, (int) $id)) {
            flash('error', 'Erreur : restauration impossible : ' . ($blocker ?? 'un élément actif entre en conflit avec celui-ci.'));
        } else {
            AuditLog::record('restauration', Trash::LOG_TYPES[$type], (int) $id, $item['label']);
            flash('success', 'Succès : « ' . $item['label'] . ' » a été restauré et réapparaît dans les listes.');
        }
        Flight::redirect(self::PATH, 303);
    }

    public function confirmPurge(string $type, string $id): void
    {
        $item = $this->findOr404($type, (int) $id);
        if ($item === null) {
            return;
        }
        page('confirm-delete', [
            'crumbs'      => crumbs(['Corbeille', self::PATH], ['Suppression définitive', null]),
            'heading'     => 'Supprimer définitivement ?',
            'what'        => Trash::TYPES[$type][1] . ' : ' . $item['label'],
            'consequence' => $type === 'commandes'
                ? 'La location, toutes ses lignes et l\'historique de ses statuts seront effacés de la base de données (la suppression reste inscrite au journal).'
                : 'L\'élément sera effacé de la base de données (la suppression reste inscrite au journal).',
            'blocked'     => Trash::blocker($type, (int) $id),
            'action'      => self::PATH . "/$type/$id/supprimer",
            'button'      => 'Oui, supprimer définitivement',
            'cancel'      => self::PATH,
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
            AuditLog::record('suppression_definitive', Trash::LOG_TYPES[$type], (int) $id, $item['label']);
            flash('success', 'Succès : « ' . $item['label'] . ' » a été supprimé définitivement.');
        }
        Flight::redirect(self::PATH, 303);
    }

    /** Ancienne adresse du niveau 2 : redirection permanente vers la corbeille. */
    public function legacy(): void
    {
        Flight::redirect(self::PATH, 301);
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

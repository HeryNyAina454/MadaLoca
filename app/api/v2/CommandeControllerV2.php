<?php
// API v2 des locations (ressource « commandes »).
// Changements par rapport à la v1 (voir docs/API.md) : enveloppe { data, meta }, champs renommés
// (date_commande, statut, client), montant { valeur, devise }, pagination ?page=&limite=, filtre ?statut=,
// erreurs détaillées { erreur: { code, message, champs } }.
// Même modèle Order que la v1 et les pages web : aucun SQL dupliqué.
class CommandeControllerV2
{
    public const LIMITE_DEFAUT = 10;
    public const LIMITE_MAX = 100;

    /** GET /api/v2/commandes?page=1&limite=10&statut=reservee */
    public static function lister(): void
    {
        $query = Flight::request()->query;
        $champs = [];

        $page = self::entierPositif($query['page'] ?? null, 1);
        if ($page === null) {
            $champs['page'] = 'Entier supérieur ou égal à 1 attendu.';
        }
        $limite = self::entierPositif($query['limite'] ?? null, self::LIMITE_DEFAUT);
        if ($limite === null || $limite > self::LIMITE_MAX) {
            $champs['limite'] = 'Entier entre 1 et ' . self::LIMITE_MAX . ' attendu.';
        }
        $statut = $query['statut'] ?? null;
        if ($statut !== null && (!is_string($statut) || !isset(Order::STATUSES[$statut]))) {
            $champs['statut'] = 'Valeurs possibles : ' . implode(', ', array_keys(Order::STATUSES)) . '.';
        }
        if ($champs !== []) {
            Reponse::erreurV2('VALIDATION', 'Paramètres de la liste invalides', 400, $champs);
            return;
        }

        $lignes = Order::all($statut, $limite, ($page - 1) * $limite);
        Reponse::ok([
            'data' => array_map([CommandePresenterV2::class, 'presenter'], $lignes),
            'meta' => ['page' => $page, 'limite' => $limite, 'total' => Order::countAll($statut)],
        ]);
    }

    /** GET /api/v2/commandes/@id : une location avec ses lignes. */
    public static function lire(string $id): void
    {
        $commande = self::trouver($id);
        if ($commande === null) {
            return;
        }
        Reponse::ok(['data' => CommandePresenterV2::detail($commande, Order::lines((int) $id))]);
    }

    /** POST /api/v2/commandes : crée une location en brouillon (201 + en-tête Location). */
    public static function creer(): void
    {
        $data = self::corps();
        if ($data === null) {
            return;
        }
        [$valeurs, $lignes, $erreurs] = Order::validate($data);
        if ($erreurs !== []) {
            self::erreurValidation($erreurs);
            return;
        }
        $id = Order::create($valeurs, $lignes, Requete::employe());
        Flight::response()->header('Location', "/api/v2/commandes/$id");
        Reponse::ok(['data' => CommandePresenterV2::detail(Order::find($id), Order::lines($id))], 201);
    }

    /** PUT /api/v2/commandes/@id : remplace le client, les dates et les lignes (200). */
    public static function modifier(string $id): void
    {
        $commande = self::trouver($id);
        if ($commande === null) {
            return;
        }
        $data = self::corps();
        if ($data === null) {
            return;
        }
        if (!in_array($commande['status'], Order::EDITABLE_STATUSES, true)) {
            Reponse::erreurV2('CONFLIT', 'Location non modifiable dans son statut actuel (' . $commande['status'] . ')', 409);
            return;
        }
        [$valeurs, $lignes, $erreurs] = Order::validate($data, $commande);
        if ($erreurs !== []) {
            self::erreurValidation($erreurs);
            return;
        }
        Order::update((int) $id, $valeurs, $lignes);
        Reponse::ok(['data' => CommandePresenterV2::detail(Order::find((int) $id), Order::lines((int) $id))]);
    }

    /** DELETE /api/v2/commandes/@id : suppression logique (204, sans corps). */
    public static function supprimer(string $id): void
    {
        $commande = self::trouver($id);
        if ($commande === null) {
            return;
        }
        if (!in_array($commande['status'], Order::DELETABLE_STATUSES, true)) {
            Reponse::erreurV2('CONFLIT', 'Seule une location en brouillon ou annulée peut être supprimée', 409);
            return;
        }
        Order::softDelete((int) $id);
        AuditLog::record('suppression_logique', 'location', (int) $id,
            'Location n° ' . (int) $id . ' supprimée par l\'API', Requete::employe());
        Flight::response()->status(204);
    }

    /** Verbe non prévu sur une adresse existante : 405 + en-tête Allow. */
    public static function nonAutorise(string $verbes): void
    {
        Flight::response()->header('Allow', $verbes);
        Reponse::erreurV2('METHODE_NON_AUTORISEE', 'Méthode non autorisée', 405);
    }

    // --- Outils ---

    /** La location, ou null après avoir répondu 404. */
    private static function trouver(string $id): ?array
    {
        $commande = Order::find((int) $id);
        if ($commande === null) {
            Reponse::erreurV2('INTROUVABLE', 'Ressource introuvable', 404);
        }
        return $commande;
    }

    /** Corps JSON, ou null après avoir répondu 400. */
    private static function corps(): ?array
    {
        $data = Requete::corpsJson();
        if ($data === null) {
            Reponse::erreurV2('JSON_INVALIDE', 'Corps JSON invalide', 400);
        }
        return $data;
    }

    /** Erreurs de Order::validate, détaillées champ par champ. */
    private static function erreurValidation(array $erreurs): void
    {
        Reponse::erreurV2('VALIDATION', 'Données invalides', 400, $erreurs);
    }

    /** Paramètre d'adresse entier >= 1 ; $defaut s'il est absent ; null s'il est invalide. */
    private static function entierPositif($valeur, int $defaut): ?int
    {
        if ($valeur === null || $valeur === '') {
            return $defaut;
        }
        if (!is_string($valeur) || !ctype_digit($valeur) || (int) $valeur < 1) {
            return null;
        }
        return (int) $valeur;
    }
}

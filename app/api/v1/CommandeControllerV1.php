<?php
// API v1 des locations (ressource « commandes »).
// Aucun SQL ici : tout passe par le modèle Order, partagé avec les pages web.
class CommandeControllerV1
{
    /** GET /api/v1/commandes : toutes les locations. */
    public static function lister(): void
    {
        Reponse::ok(Order::all());
    }

    /** GET /api/v1/commandes/@id : une location (200) ou 404 si elle n'existe pas. */
    public static function lire(string $id): void
    {
        $commande = Order::find((int) $id);
        if ($commande === null) {
            Reponse::erreur('Ressource introuvable', 404);
            return;
        }
        Reponse::ok($commande);
    }

    /** POST /api/v1/commandes : crée une location en brouillon (201 + en-tête Location). */
    public static function creer(): void
    {
        $data = self::corpsJson();
        if ($data === null) {
            return;
        }
        // Même validation que le formulaire web (Order::validate) : une règle modifiée s'applique partout
        [$valeurs, $lignes, $erreurs] = Order::validate($data);
        if ($erreurs !== []) {
            Reponse::erreur(self::messageValidation($erreurs), 400);
            return;
        }
        $id = Order::create($valeurs, $lignes, self::employe());
        Flight::response()->header('Location', "/api/v1/commandes/$id");
        Reponse::ok(Order::find($id), 201);
    }

    /** PUT /api/v1/commandes/@id : remplace le client, les dates et les lignes (200). */
    public static function modifier(string $id): void
    {
        $commande = Order::find((int) $id);
        if ($commande === null) {
            Reponse::erreur('Ressource introuvable', 404);
            return;
        }
        $data = self::corpsJson();
        if ($data === null) {
            return;
        }
        if (!in_array($commande['status'], Order::EDITABLE_STATUSES, true)) {
            Reponse::erreur('Location non modifiable dans son statut actuel (' . $commande['status'] . ')', 409);
            return;
        }
        [$valeurs, $lignes, $erreurs] = Order::validate($data, $commande);
        if ($erreurs !== []) {
            Reponse::erreur(self::messageValidation($erreurs), 400);
            return;
        }
        Order::update((int) $id, $valeurs, $lignes);
        Reponse::ok(Order::find((int) $id));
    }

    /** DELETE /api/v1/commandes/@id : suppression logique (204, sans corps). */
    public static function supprimer(string $id): void
    {
        $commande = Order::find((int) $id);
        if ($commande === null) {
            Reponse::erreur('Ressource introuvable', 404);
            return;
        }
        if (!in_array($commande['status'], Order::DELETABLE_STATUSES, true)) {
            Reponse::erreur('Seule une location en brouillon ou annulée peut être supprimée', 409);
            return;
        }
        Order::softDelete((int) $id);
        AuditLog::record('suppression_logique', 'location', (int) $id,
            'Location n° ' . (int) $id . ' supprimée par l\'API', self::employe());
        Flight::response()->status(204); // aucun corps avec un 204
    }

    /** Verbe non prévu sur une adresse existante : 405 + en-tête Allow. */
    public static function nonAutorise(string $verbes): void
    {
        Flight::response()->header('Allow', $verbes);
        Reponse::erreur('Méthode non autorisée', 405);
    }

    // --- Outils ---

    /**
     * Format d'erreur imposé de la v1 : un seul message texte, « champ : message » séparés par des virgules.
     * Exemple : « customer_id : Choisissez un client dans la liste., lines : Ajoutez au moins une ligne ».
     */
    private static function messageValidation(array $erreurs): string
    {
        $morceaux = [];
        foreach ($erreurs as $champ => $message) {
            $morceaux[] = "$champ : $message";
        }
        return implode(', ', $morceaux);
    }

    /** Corps JSON de la requête sous forme de tableau, ou null (et réponse 400) s'il est invalide. */
    private static function corpsJson(): ?array
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return null;
        }
        return $data;
    }

    /** Employé qui enregistre : l'utilisateur connecté s'il y en a un, sinon le compte de l'API. */
    private static function employe(): int
    {
        return (int) (Auth::user()['id'] ?? API_USER_ID);
    }
}

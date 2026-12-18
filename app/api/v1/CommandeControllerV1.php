<?php
// API v1 des locations (ressource « commandes »). Version DÉPRÉCIÉE : son format ne doit plus changer.
// Aucun SQL ici : tout passe par le modèle Order, partagé avec les pages web et la v2.
// La mise en forme est faite par CommandePresenterV1.
class CommandeControllerV1
{
    /** GET /api/v1/commandes : toutes les locations. */
    public static function lister(): void
    {
        Reponse::ok(array_map([CommandePresenterV1::class, 'presenter'], Order::all()));
    }

    /** GET /api/v1/commandes/@id : une location (200) ou 404 si elle n'existe pas. */
    public static function lire(string $id): void
    {
        $commande = Order::find((int) $id);
        if ($commande === null) {
            Reponse::erreur('Ressource introuvable', 404);
            return;
        }
        Reponse::ok(CommandePresenterV1::presenter($commande));
    }

    /** POST /api/v1/commandes : crée une location en brouillon (201 + en-tête Location). */
    public static function creer(): void
    {
        $data = Requete::corpsJson();
        if ($data === null) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }
        // Même validation que le formulaire web (Order::validate) : une règle modifiée s'applique partout
        [$valeurs, $lignes, $erreurs] = Order::validate($data);
        if ($erreurs !== []) {
            Reponse::erreur(self::messageValidation($erreurs), 400);
            return;
        }
        $id = Order::create($valeurs, $lignes, Requete::employe());
        Flight::response()->header('Location', "/api/v1/commandes/$id");
        Reponse::ok(CommandePresenterV1::presenter(Order::find($id)), 201);
    }

    /** PUT /api/v1/commandes/@id : remplace le client, les dates et les lignes (200). */
    public static function modifier(string $id): void
    {
        $commande = Order::find((int) $id);
        if ($commande === null) {
            Reponse::erreur('Ressource introuvable', 404);
            return;
        }
        $data = Requete::corpsJson();
        if ($data === null) {
            Reponse::erreur('Corps JSON invalide', 400);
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
        Reponse::ok(CommandePresenterV1::presenter(Order::find((int) $id)));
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
            'Location n° ' . (int) $id . ' supprimée par l\'API', Requete::employe());
        Flight::response()->status(204); // aucun corps avec un 204
    }

    /** Verbe non prévu sur une adresse existante : 405 + en-tête Allow. */
    public static function nonAutorise(string $verbes): void
    {
        Flight::response()->header('Allow', $verbes);
        Reponse::erreur('Méthode non autorisée', 405);
    }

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
}

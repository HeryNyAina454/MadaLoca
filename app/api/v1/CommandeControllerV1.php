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
}

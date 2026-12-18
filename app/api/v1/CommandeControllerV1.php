<?php
// API v1 des locations (ressource « commandes »).
// Aucun SQL ici : tout passe par le modèle Order, partagé avec les pages web.
class CommandeControllerV1
{
    /** GET /api/v1/commandes : toutes les locations. */
    public static function lister(): void
    {
        $liste = Order::all();
        Flight::json($liste);
    }

    /** GET /api/v1/commandes/@id : une location. */
    public static function lire(string $id): void
    {
        $commande = Order::find((int) $id);
        if ($commande === null) {
            Flight::notFound(); // TODO partie 3 : répondre en JSON
            return;
        }
        Flight::json($commande);
    }
}

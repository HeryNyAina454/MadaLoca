<?php
// Lecture des requêtes de l'API, commune à toutes les versions.
class Requete
{
    /** Corps JSON de la requête sous forme de tableau, ou null s'il est absent ou invalide. */
    public static function corpsJson(): ?array
    {
        $data = json_decode(Flight::request()->getBody(), true);
        return is_array($data) ? $data : null;
    }

    /** Employé qui enregistre : l'utilisateur connecté s'il y en a un, sinon le compte de l'API (API_USER_ID). */
    public static function employe(): int
    {
        return (int) (Auth::user()['id'] ?? API_USER_ID);
    }
}

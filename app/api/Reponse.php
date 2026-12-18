<?php
// Aides pour les réponses JSON des webservices (évite de répéter le même code dans chaque contrôleur).
class Reponse
{
    // Accents et « / » écrits tels quels : le JSON reste lisible avec curl
    private const JSON = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    /** Réponse réussie (200 par défaut, 201 pour une création). */
    public static function ok($data, int $code = 200): void
    {
        Flight::json($data, $code, true, 'utf-8', self::JSON);
    }

    /** Erreur au format de la v1 : { "erreur": "message" }. */
    public static function erreur(string $message, int $code): void
    {
        Flight::json(['erreur' => $message], $code, true, 'utf-8', self::JSON);
    }

    /** true si l'adresse demandée appartient à l'API (réponses JSON, jamais de page HTML). */
    public static function estApi(): bool
    {
        $chemin = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        return $chemin === '/api' || str_starts_with($chemin, '/api/');
    }
}

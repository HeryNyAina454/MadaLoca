<?php
// Annonce le retrait de la v1 par des en-têtes HTTP, sur TOUTES ses réponses (succès comme erreurs).
// Appliqué au groupe /api/v1 seulement (troisième argument de Flight::group dans app/api/routes.php).
class DeprecationMiddleware
{
    public const SUNSET = 'Wed, 30 Jun 2027 23:59:59 GMT';   // date de retrait prévue de la v1

    public function before(array $params = []): void
    {
        $r = Flight::response();
        $r->header('Deprecation', 'true');
        $r->header('Sunset', self::SUNSET);
        $r->header('Link', '</api/v2>; rel="successor-version"');
    }
}

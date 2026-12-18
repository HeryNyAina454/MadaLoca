<?php
// Initialisation : session, chargement des classes, vues, pages d'erreur

// Fuseau horaire de Madagascar : « aujourd'hui » est calculé à l'heure locale
date_default_timezone_set('Indian/Antananarivo');

// Session : cookie inaccessible au JavaScript (HttpOnly), envoyé uniquement sur HTTPS si le site l'est (Secure),
// limité aux requêtes du site (SameSite), et identifiant imposé par le serveur (mode strict).
$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_name('sid');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => $https,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

// Les classes sont chargées depuis app/controllers, app/models, app/middleware et app/api (webservices).
// Le nom du fichier doit être identique au nom de la classe (attention à la casse).
spl_autoload_register(function (string $class): void {
    foreach (['controllers', 'models', 'middleware', 'api', 'api/v1', 'api/v2'] as $dir) {
        $file = __DIR__ . '/' . $dir . '/' . $class . '.php';
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});

require __DIR__ . '/config/app.php';
require __DIR__ . '/config/database.php';
require __DIR__ . '/helpers.php';

Flight::set('flight.views.path', __DIR__ . '/views');

// Adresse inexistante : page 404 avec le bon code HTTP.
// Sous /api, la réponse est du JSON (un client de l'API ne sait pas lire une page HTML).
Flight::map('notFound', function () {
    if (Reponse::estV2()) {
        Reponse::erreurV2('INTROUVABLE', 'Route introuvable', 404);
        return;
    }
    if (Reponse::estApi()) {
        Reponse::erreur('Route introuvable', 404);
        return;
    }
    page('error', [
        'heading' => 'Erreur 404 : page introuvable',
        'message' => "La page demandée n'existe pas ou a été supprimée.",
    ], 404, 'Page introuvable');
});

// Erreurs : refus d'accès (connexion ou rôle manquant) et erreurs techniques.
// Le middleware lève une exception, traitée ici à un seul endroit.
Flight::map('error', function (Throwable $e) {
    // Flight garde la sortie de la route dans un tampon : on le vide (pas de page à moitié affichée)
    // et on fixe le code HTTP directement, sinon le serveur répondrait 200.
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    // Webservices : erreur en JSON, sans détail technique (le détail va dans le journal du serveur)
    if (Reponse::estApi()) {
        error_log((string) $e);
        Flight::response()->clearBody();
        if (Reponse::estV2()) {
            Reponse::erreurV2('ERREUR_INTERNE', 'Erreur interne du serveur', 500);
        } else {
            Reponse::erreur('Erreur interne du serveur', 500);
        }
        return;
    }

    if ($e instanceof AuthRequired) {
        // On retient la page demandée (en GET seulement) pour y revenir après la connexion
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            $_SESSION['intended'] = $_SERVER['REQUEST_URI'] ?? '/';
        }
        flash('error', 'Erreur : veuillez vous connecter pour accéder à cette page.');
        Flight::redirect('/connexion', 303);
        return;
    }

    if ($e instanceof EmailNotVerified) {
        flash('error', 'Erreur : confirmez d\'abord votre adresse e-mail pour accéder à cette page.');
        Flight::redirect('/verification-email', 303);
        return;
    }

    if ($e instanceof AccessDenied) {
        AuditLog::record('acces_refuse', null, null,
            ($_SERVER['REQUEST_METHOD'] ?? 'GET') . ' ' . parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
        http_response_code(403);
        page('error', [
            'heading' => 'Erreur 403 : accès refusé',
            'message' => "Votre rôle ne vous permet pas d'effectuer cette action.",
        ], 403, 'Accès refusé');
        return;
    }

    // Erreur technique : message neutre pour l'utilisateur, détail dans le journal du serveur
    error_log((string) $e);
    http_response_code(500);
    page('error', [
        'heading' => 'Erreur 500 : une erreur est survenue',
        'message' => "Nous n'avons pas pu traiter votre demande. Veuillez réessayer plus tard.",
    ], 500, 'Erreur');
});

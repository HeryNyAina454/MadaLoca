<?php
// Initialisation : session, chargement des classes, vues, pages d'erreur

session_start();

// Les classes sont chargées depuis app/controllers et app/models.
// Le nom du fichier doit être identique au nom de la classe (attention à la casse).
spl_autoload_register(function (string $class): void {
    foreach (['controllers', 'models'] as $dir) {
        $file = __DIR__ . '/' . $dir . '/' . $class . '.php';
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});

require __DIR__ . '/config/database.php';
require __DIR__ . '/helpers.php';

Flight::set('flight.views.path', __DIR__ . '/views');

// Adresse inexistante : page 404 avec le bon code HTTP
Flight::map('notFound', function () {
    page('error', [
        'heading' => 'Page introuvable',
        'message' => "La page demandée n'existe pas ou a été supprimée.",
    ], 404, 'Page introuvable');
});

// Erreur technique : message neutre pour l'utilisateur, détail dans le journal du serveur
Flight::map('error', function (Throwable $e) {
    error_log((string) $e);
    // Flight garde la sortie de la route dans un tampon : on le vide (pas de page à moitié affichée)
    // et on fixe le code HTTP 500 directement, sinon le serveur répondrait 200.
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code(500);
    page('error', [
        'heading' => 'Une erreur est survenue',
        'message' => "Nous n'avons pas pu traiter votre demande. Veuillez réessayer plus tard.",
    ], 500, 'Erreur');
});

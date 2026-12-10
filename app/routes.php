<?php
// Rôles autorisés par groupe de routes (voir le tableau des droits dans le fichier de suivi).
// Tout ce qui n'est pas listé ici est refusé.
$connected = new AuthMiddleware(['utilisateur', 'gestionnaire', 'administrateur']);
$managers  = new AuthMiddleware(['gestionnaire', 'administrateur']);

// --- Pages publiques (visiteur) ---
Flight::route('GET /', function () {
    page('home', [], 200, 'Accueil');
});
Flight::route('GET /inscription',  [AuthController::class, 'showRegister']);
Flight::route('POST /inscription', [AuthController::class, 'register']);
Flight::route('GET /connexion',    [AuthController::class, 'showLogin']);
Flight::route('POST /connexion',   [AuthController::class, 'login']);
Flight::route('POST /deconnexion', [AuthController::class, 'logout']);

// --- Clients : utilisateur, gestionnaire et administrateur ---
// L'ordre compte : les routes fixes avant celles qui contiennent @id.
Flight::group('/clients', function ($router) {
    $router->get('',                          [CustomerController::class, 'index']);
    $router->get('/nouveau',                  [CustomerController::class, 'create']);
    $router->post('',                         [CustomerController::class, 'store']);
    $router->get('/@id:[0-9]+',               [CustomerController::class, 'show']);
    $router->get('/@id:[0-9]+/modifier',      [CustomerController::class, 'edit']);
    $router->post('/@id:[0-9]+/modifier',     [CustomerController::class, 'update']);
}, [$connected]);

// --- Suppression d'un client : gestionnaire et administrateur seulement ---
Flight::group('/clients', function ($router) {
    $router->get('/@id:[0-9]+/supprimer',     [CustomerController::class, 'confirmDelete']);
    $router->post('/@id:[0-9]+/supprimer',    [CustomerController::class, 'destroy']);
}, [$managers]);

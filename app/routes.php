<?php
// Rôles autorisés par groupe de routes (voir le tableau des droits dans le fichier de suivi).
// Tout ce qui n'est pas listé ici est refusé.
$connected = new AuthMiddleware(['utilisateur', 'gestionnaire', 'administrateur']);
$managers  = new AuthMiddleware(['gestionnaire', 'administrateur']);
// Connecté, même si l'adresse e-mail n'est pas encore vérifiée (profil, renvoi du lien)
$unverified = new AuthMiddleware(['utilisateur', 'gestionnaire', 'administrateur'], false);

// --- Pages publiques (visiteur) ---
Flight::route('GET /', function () {
    page('home', [], 200, 'Accueil');
});
Flight::route('GET /inscription',  [AuthController::class, 'showRegister']);
Flight::route('POST /inscription', [AuthController::class, 'register']);
Flight::route('GET /connexion',    [AuthController::class, 'showLogin']);
Flight::route('POST /connexion',   [AuthController::class, 'login']);
Flight::route('POST /deconnexion', [AuthController::class, 'logout']);

// --- Langue de l'interface (niveau 3, partie 2) : visiteur (session) ou connecté (préférences en base) ---
Flight::route('POST /langue', [ProfileController::class, 'language']);

// --- Mot de passe oublié (niveau 3) : accessible sans être connecté ---
Flight::route('GET /mot-de-passe/oublie',           [PasswordController::class, 'showForgot']);
Flight::route('POST /mot-de-passe/oublie',          [PasswordController::class, 'forgot']);
Flight::route('GET /mot-de-passe/reinitialiser',    [PasswordController::class, 'showReset']);
Flight::route('POST /mot-de-passe/reinitialiser',   [PasswordController::class, 'reset']);

// --- Vérification de l'adresse e-mail (niveau 3) ---
// Le lien reçu par e-mail fonctionne sans être connecté : c'est le jeton qui prouve la possession de l'adresse.
Flight::route('GET /verification-email/confirmer',  [VerificationController::class, 'showConfirm']);
Flight::route('POST /verification-email/confirmer', [VerificationController::class, 'confirm']);
Flight::group('/verification-email', function ($router) {
    $router->get('',           [VerificationController::class, 'notice']);
    $router->post('/renvoyer', [VerificationController::class, 'resend']);
}, [$unverified]);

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

// --- Produits et catégories : lecture pour tous les connectés ---
Flight::group('/produits', function ($router) {
    $router->get('',                          [ProductController::class, 'index']);
    $router->get('/@id:[0-9]+',               [ProductController::class, 'show']);
}, [$connected]);
Flight::route('GET /categories', [CategoryController::class, 'index'])->addMiddleware($connected);

// --- Produits et catégories : écriture pour le gestionnaire et l'administrateur ---
Flight::group('/produits', function ($router) {
    $router->get('/nouveau',                  [ProductController::class, 'create']);
    $router->post('',                         [ProductController::class, 'store']);
    $router->get('/@id:[0-9]+/modifier',      [ProductController::class, 'edit']);
    $router->post('/@id:[0-9]+/modifier',     [ProductController::class, 'update']);
}, [$managers]);
Flight::group('/categories', function ($router) {
    $router->get('/nouvelle',                 [CategoryController::class, 'create']);
    $router->post('',                         [CategoryController::class, 'store']);
    $router->get('/@id:[0-9]+/modifier',      [CategoryController::class, 'edit']);
    $router->post('/@id:[0-9]+/modifier',     [CategoryController::class, 'update']);
}, [$managers]);

// --- Locations (commandes) : tous les connectés ---
// Les droits fins (sa propre location, annulation par le gestionnaire) sont vérifiés dans OrderController.
Flight::group('/commandes', function ($router) {
    $router->get('',                          [OrderController::class, 'index']);
    $router->get('/nouvelle',                 [OrderController::class, 'create']);
    $router->post('',                         [OrderController::class, 'store']);
    $router->get('/@id:[0-9]+',               [OrderController::class, 'show']);
    $router->get('/@id:[0-9]+/modifier',      [OrderController::class, 'edit']);
    $router->post('/@id:[0-9]+/modifier',     [OrderController::class, 'update']);
    $router->post('/@id:[0-9]+/statut',       [OrderController::class, 'status']);
}, [$connected]);

// --- Suppression logique : gestionnaire et administrateur ---
Flight::group('', function ($router) {
    $router->get('/produits/@id:[0-9]+/supprimer',    [ProductController::class, 'confirmDelete']);
    $router->post('/produits/@id:[0-9]+/supprimer',   [ProductController::class, 'destroy']);
    $router->get('/categories/@id:[0-9]+/supprimer',  [CategoryController::class, 'confirmDelete']);
    $router->post('/categories/@id:[0-9]+/supprimer', [CategoryController::class, 'destroy']);
    $router->get('/commandes/@id:[0-9]+/supprimer',   [OrderController::class, 'confirmDelete']);
    $router->post('/commandes/@id:[0-9]+/supprimer',  [OrderController::class, 'destroy']);
}, [$managers]);

// --- Corbeille (niveau 3, partie 2) ---
// Consultation et restauration : gestionnaire et administrateur.
$admins = new AuthMiddleware(['administrateur']);
Flight::group('/corbeille', function ($router) {
    $router->get('',                                                                 [TrashController::class, 'index']);
    $router->post('/@type:clients|produits|categories|commandes/@id:[0-9]+/restaurer', [TrashController::class, 'restore']);
}, [$managers]);
// Suppression définitive : administrateur seulement
Flight::group('/corbeille', function ($router) {
    $router->get('/@type:clients|produits|categories|commandes/@id:[0-9]+/supprimer',  [TrashController::class, 'confirmPurge']);
    $router->post('/@type:clients|produits|categories|commandes/@id:[0-9]+/supprimer', [TrashController::class, 'purge']);
}, [$admins]);
// Ancienne adresse (niveau 2)
Flight::route('GET /admin/supprimes', [TrashController::class, 'legacy'])->addMiddleware($managers);

// --- Administration des comptes et journal des actions (niveau 3) : administrateur seulement ---
Flight::group('/admin', function ($router) {
    $router->get('/utilisateurs',                    [UserAdminController::class, 'index']);
    $router->post('/utilisateurs/@id:[0-9]+/role',   [UserAdminController::class, 'role']);
    $router->get('/journal',                         [AuditController::class, 'index']);
}, [$admins]);

// --- Tableau de bord : gestionnaire et administrateur ---
Flight::route('GET /tableau-de-bord', [DashboardController::class, 'index'])->addMiddleware($managers);

// --- Profil : tout utilisateur connecté, pour son propre compte uniquement (aucun identifiant dans l'adresse) ---
// Accessible avant la vérification de l'adresse : on doit pouvoir corriger une adresse mal saisie.
Flight::group('/profil', function ($router) {
    $router->get('',               [ProfileController::class, 'show']);
    $router->post('',              [ProfileController::class, 'update']);
    $router->post('/mot-de-passe', [ProfileController::class, 'password']);
    $router->post('/email/annuler', [ProfileController::class, 'cancelEmailChange']);
    $router->post('/preferences',   [ProfileController::class, 'preferences']);
}, [$unverified]);

// --- Webservices REST (JSON) : voir app/api/routes.php et docs/API.md ---
require __DIR__ . '/api/routes.php';

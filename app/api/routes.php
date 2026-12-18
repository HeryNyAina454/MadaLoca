<?php
// Routes des webservices REST (réponses JSON).
// Les contrôleurs d'API appellent les MÊMES modèles que les pages web (app/models) :
// seule la mise en forme de la sortie change (JSON au lieu de HTML).
// L'ordre compte : la route « 405 » de chaque adresse vient APRÈS les verbes autorisés.

// --- Version 1 ---
Flight::group('/api/v1', function () {
    Flight::route('GET /commandes',               [CommandeControllerV1::class, 'lister']);
    Flight::route('POST /commandes',              [CommandeControllerV1::class, 'creer']);
    Flight::route('/commandes',                   fn () => CommandeControllerV1::nonAutorise('GET, POST'));
    Flight::route('GET /commandes/@id:[0-9]+',    [CommandeControllerV1::class, 'lire']);
    Flight::route('PUT /commandes/@id:[0-9]+',    [CommandeControllerV1::class, 'modifier']);
    Flight::route('DELETE /commandes/@id:[0-9]+', [CommandeControllerV1::class, 'supprimer']);
    Flight::route('/commandes/@id:[0-9]+',        fn () => CommandeControllerV1::nonAutorise('GET, PUT, DELETE'));
});

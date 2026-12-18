<?php
// Routes des webservices REST (réponses JSON).
// Les contrôleurs d'API appellent les MÊMES modèles que les pages web (app/models) :
// seule la mise en forme de la sortie change (JSON au lieu de HTML).

// --- Version 1 ---
Flight::group('/api/v1', function () {
    Flight::route('GET /commandes',             [CommandeControllerV1::class, 'lister']);
    Flight::route('GET /commandes/@id:[0-9]+',  [CommandeControllerV1::class, 'lire']);
});

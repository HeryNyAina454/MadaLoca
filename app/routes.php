<?php
Flight::route('GET /', function () {
    page('home', [], 200, 'Accueil');
});

// Clients. L'ordre compte : les routes fixes avant celles qui contiennent @id.
Flight::route('GET /clients',                              [CustomerController::class, 'index']);
Flight::route('GET /clients/nouveau',                      [CustomerController::class, 'create']);
Flight::route('POST /clients',                             [CustomerController::class, 'store']);
Flight::route('GET /clients/@id:[0-9]+',                   [CustomerController::class, 'show']);
Flight::route('GET /clients/@id:[0-9]+/modifier',          [CustomerController::class, 'edit']);
Flight::route('POST /clients/@id:[0-9]+/modifier',         [CustomerController::class, 'update']);
Flight::route('GET /clients/@id:[0-9]+/supprimer',         [CustomerController::class, 'confirmDelete']);
Flight::route('POST /clients/@id:[0-9]+/supprimer',        [CustomerController::class, 'destroy']);

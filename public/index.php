<?php
// Aucune trace technique dans les pages : les erreurs vont dans le journal du serveur, pas à l'écran.
ini_set('display_errors', '0');
ini_set('log_errors', '1');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/routes.php';

Flight::start();

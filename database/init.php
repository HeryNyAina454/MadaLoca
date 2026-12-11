<?php
// Crée la base SQLite de MadaLoca à partir de schema.sql et seed.sql.
// Usage (Ubuntu comme Windows) : php database/init.php
$dbFile = __DIR__ . '/madaloca.sqlite';

if (file_exists($dbFile)) {
    unlink($dbFile); // on repart d'une base propre
}

$pdo = new PDO('sqlite:' . $dbFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$pdo->exec(file_get_contents(__DIR__ . '/schema.sql'));
$pdo->exec(file_get_contents(__DIR__ . '/seed.sql'));

echo "Base créée : $dbFile\n";

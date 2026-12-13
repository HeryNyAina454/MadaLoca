<?php
// Affiche le dernier e-mail simulé (ou les N derniers) : php tools/dernier-mail.php [N]
// Utile pour la démonstration : on y trouve le lien de réinitialisation ou de vérification.
$dir = __DIR__ . '/../storage/mails';
$files = glob($dir . '/*.txt') ?: [];
if ($files === []) {
    echo "Aucun e-mail envoyé pour l'instant (dossier storage/mails vide).\n";
    exit(0);
}
sort($files);
$n = max(1, (int) ($argv[1] ?? 1));
foreach (array_slice($files, -$n) as $file) {
    echo str_repeat('=', 70), "\n", basename($file), "\n", str_repeat('=', 70), "\n";
    echo file_get_contents($file), "\n";
}

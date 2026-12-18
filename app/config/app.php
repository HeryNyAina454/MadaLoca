<?php
// Réglages de l'application.
//
// APP_URL : adresse publique du site, utilisée pour fabriquer les liens envoyés par e-mail.
// Elle est FIXÉE ici (ou par la variable d'environnement APP_URL) et jamais déduite de l'en-tête
// « Host » de la requête : sinon un attaquant pourrait demander une réinitialisation pour la victime
// avec un faux en-tête Host, et le lien reçu par la victime pointerait vers son site à lui
// (empoisonnement du lien de réinitialisation).
define('APP_URL', rtrim(getenv('APP_URL') ?: 'http://localhost:8000', '/'));

// Envoi des e-mails : 'fichier' (simulé, voir storage/mails/) ou 'mail' (fonction mail() de PHP,
// qui demande un serveur SMTP configuré dans php.ini).
define('MAIL_MODE', getenv('MAIL_MODE') ?: 'fichier');
define('MAIL_FROM', 'MadaLoca <no-reply@madaloca.test>');

// Webservices : compte employé auquel sont rattachées les locations créées par l'API
// quand l'appel ne vient pas d'une session connectée (1 = « Administrateur MadaLoca » des données de démonstration).
define('API_USER_ID', (int) (getenv('API_USER_ID') ?: 1));

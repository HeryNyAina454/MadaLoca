<?php
// Traductions anglaises : « texte français (clé) => texte anglais ».
// Un texte absent de ce fichier s'affiche en français (voir t() dans app/helpers.php).
return [
    // Menu, en-tête, pied de page
    'Accueil'               => 'Home',
    'Tableau de bord'       => 'Dashboard',
    'Locations'             => 'Rentals',
    'Clients'               => 'Customers',
    'Produits'              => 'Products',
    'Catégories'            => 'Categories',
    'Corbeille'             => 'Trash',
    'Utilisateurs'          => 'Users',
    'Journal'               => 'Audit log',
    'Connexion'             => 'Log in',
    'Inscription'           => 'Sign up',
    'Déconnexion'           => 'Log out',
    'Aller au contenu'      => 'Skip to content',
    'Menu principal'        => 'Main menu',
    "Fil d'Ariane"          => 'Breadcrumb',
    'Langue :'              => 'Language:',
    "Langue de l'interface" => 'Interface language',
    'utilisateur'           => 'user',
    'gestionnaire'          => 'manager',
    'administrateur'        => 'administrator',
    "Votre adresse e-mail n'est pas encore vérifiée : l'accès aux clients, véhicules et locations est bloqué."
        => 'Your e-mail address is not verified yet: customers, vehicles and rentals are locked.',
    'Confirmer mon adresse' => 'Confirm my address',

    // Titres des pages (onglet du navigateur et fil d'Ariane)
    'Mon profil'                  => 'My profile',
    'Journal des actions'         => 'Audit log',
    'Mot de passe oublié'         => 'Forgotten password',
    'Nouveau mot de passe'        => 'New password',
    'Page introuvable'            => 'Page not found',
    'Accès refusé'                => 'Access denied',
    "Vérification de l'adresse e-mail" => 'E-mail address verification',

    // Accueil
    'Location de voitures à Madagascar : clients, véhicules, options et réservations au même endroit.'
        => 'Car rental in Madagascar: customers, vehicles, options and bookings in one place.',
    'Bonjour {nom}. Que voulez-vous faire ?' => 'Hello {nom}. What would you like to do?',
    'Nouvelle location'     => 'New rental',
    'Voir les locations'    => 'See rentals',
    "Connectez-vous pour accéder à l'application." => 'Log in to use the application.',
    'Se connecter'          => 'Log in',
    'Créer un compte'       => 'Create an account',

    // Connexion
    'Adresse e-mail'        => 'E-mail address',
    'Mot de passe'          => 'Password',
    'Mot de passe oublié ?' => 'Forgot your password?',
    'Connexion…'            => 'Logging in…',
    'Erreur :'              => 'Error:',
    'Identifiants invalides, ou trop de tentatives récentes. Vérifiez votre saisie ou réessayez plus tard.'
        => 'Invalid credentials, or too many recent attempts. Check what you typed or try again later.',

    // Listes
    'Rechercher'            => 'Search',
    'Filtrer'               => 'Filter',
    'Effacer les filtres'   => 'Clear filters',
    'Nouveau client'        => 'New customer',
    'Nouveau produit'       => 'New product',
    'Nouvelle catégorie'    => 'New category',
    'Journal des actions sensibles' => 'Audit log of sensitive actions',

    // Statuts des locations
    'Brouillon' => 'Draft',
    'Réservée'  => 'Booked',
    'En cours'  => 'Ongoing',
    'Rendue'    => 'Returned',
    'Annulée'   => 'Cancelled',

    // Tableau de bord
    'Période'   => 'Period',
    'Du'        => 'From',
    'Au'        => 'To',
    'Afficher'  => 'Show',
    'Alertes'   => 'Alerts',
    'Aucune alerte : stock suffisant et aucune location en retard.' => 'No alerts: enough stock and no late rentals.',
    'Stock bas : {n} produit'       => 'Low stock: {n} product',
    'Stock bas : {n} produits'      => 'Low stock: {n} products',
    '{n} disponible, seuil {s}'     => '{n} available, threshold {s}',
    '{n} disponibles, seuil {s}'    => '{n} available, threshold {s}',
    'Voir les produits en stock bas' => 'See low-stock products',
    'Locations en retard : {n}'     => 'Late rentals: {n}',
    'retour prévu le {d}'           => 'due back on {d}',
    'départ prévu le {d}'           => 'due to start on {d}',
    'Voir les locations en retard'  => 'See late rentals',
    'Locations du jour'             => "Today's rentals",
    "Chiffre d'affaires de la période" => 'Revenue for the period',
    'Locations en attente'          => 'Pending rentals',
    "Chiffre d'affaires par jour"   => 'Revenue per day',
    "Chiffre d'affaires par mois"   => 'Revenue per month',

    // Profil et préférences
    'Informations'               => 'Details',
    'Changer de mot de passe'    => 'Change password',
    'Préférences'                => 'Preferences',
    'Recevoir les notifications par e-mail' => 'Receive e-mail notifications',
    "Un e-mail vous prévient quand une autre personne change le statut d'une location que vous avez saisie. Les e-mails de sécurité (mot de passe, adresse) sont toujours envoyés."
        => 'An e-mail tells you when someone else changes the status of a rental you entered. Security e-mails (password, address) are always sent.',
    'Vos préférences sont enregistrées sur le serveur : vous les retrouvez sur tous vos navigateurs.'
        => 'Your preferences are stored on the server: you get them back on every browser.',
    'Enregistrer les préférences' => 'Save preferences',
    'Enregistrement…'             => 'Saving…',
    "Succès : vos préférences sont enregistrées. Elles s'appliquent sur tous vos navigateurs."
        => 'Success: your preferences are saved. They apply on all your browsers.',
    'Erreur : langue inconnue.'   => 'Error: unknown language.',

    // Notification par e-mail
    'MadaLoca : location n° {n} modifiée' => 'MadaLoca: rental no. {n} updated',
    'Bonjour {nom},'                      => 'Hello {nom},',
    '{auteur} a changé le statut de votre location n° {n} ({client}) : {avant} → {apres}.'
        => '{auteur} changed the status of your rental no. {n} ({client}): {avant} → {apres}.',
    'Vous recevez ce message car les notifications sont activées dans votre profil.'
        => 'You receive this message because notifications are turned on in your profile.',
];

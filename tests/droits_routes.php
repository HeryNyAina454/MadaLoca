<?php
// Contrôle qualité : droits vérifiés sur CHAQUE route, pour chaque profil, y compris les nouvelles
// (corbeille, journal, préférences, utilisateurs).
//
// Profils : V = visiteur, N = connecté mais adresse non vérifiée, U = utilisateur, G = gestionnaire, A = administrateur.
// Résultat attendu pour un profil refusé : V → redirection vers /connexion, N → redirection vers /verification-email,
// autre rôle → 403. Pour un profil autorisé : la page s'affiche (ni refus, ni 404, ni 500).
// Les routes POST sont testées sans rien modifier : profils refusés (bloqués avant le contrôleur) et profils
// autorisés SANS jeton CSRF (refus 403 « formulaire expiré » attendu, aucune donnée modifiée).
//
// Usage (base neuve, serveur lancé) : php tests/droits_routes.php
// Tableau Markdown des droits (pour la documentation) : php tests/droits_routes.php --tableau

require __DIR__ . '/outils.php';

$P = ['public' => 'VNUGA', 'compte' => 'NUGA', 'connecte' => 'UGA', 'gestion' => 'GA', 'admin' => 'A'];

// [méthode, adresse, groupe de droits, description]
$routes = [
    ['GET',  '/',                                   'public',   'Accueil'],
    ['GET',  '/inscription',                        'public',   'Inscription'],
    ['POST', '/inscription',                        'public',   'Inscription (envoi)'],
    ['GET',  '/connexion',                          'public',   'Connexion'],
    ['POST', '/connexion',                          'public',   'Connexion (envoi)'],
    ['POST', '/deconnexion',                        'public',   'Déconnexion'],
    ['POST', '/langue',                             'public',   'Choix de la langue'],
    ['GET',  '/mot-de-passe/oublie',                'public',   'Mot de passe oublié'],
    ['POST', '/mot-de-passe/oublie',                'public',   'Mot de passe oublié (envoi)'],
    ['GET',  '/mot-de-passe/reinitialiser',         'public',   'Nouveau mot de passe (lien reçu)'],
    ['POST', '/mot-de-passe/reinitialiser',         'public',   'Nouveau mot de passe (envoi)'],
    ['GET',  '/verification-email/confirmer',       'public',   'Confirmation de l\'adresse (lien reçu)'],
    ['POST', '/verification-email/confirmer',       'public',   'Confirmation de l\'adresse (envoi)'],
    ['GET',  '/verification-email',                 'compte',   'Adresse à vérifier'],
    ['POST', '/verification-email/renvoyer',        'compte',   'Renvoi du lien'],
    ['GET',  '/profil',                             'compte',   'Profil'],
    ['POST', '/profil',                             'compte',   'Profil (envoi)'],
    ['POST', '/profil/mot-de-passe',                'compte',   'Changement de mot de passe'],
    ['POST', '/profil/email/annuler',               'compte',   'Annulation d\'un changement d\'adresse'],
    ['POST', '/profil/preferences',                 'compte',   'Préférences'],
    ['GET',  '/clients',                            'connecte', 'Liste des clients'],
    ['GET',  '/clients/nouveau',                    'connecte', 'Nouveau client'],
    ['POST', '/clients',                            'connecte', 'Nouveau client (envoi)'],
    ['GET',  '/clients/1',                          'connecte', 'Fiche client'],
    ['GET',  '/clients/1/modifier',                 'connecte', 'Modifier un client'],
    ['POST', '/clients/1/modifier',                 'connecte', 'Modifier un client (envoi)'],
    ['GET',  '/clients/1/supprimer',                'gestion',  'Supprimer un client'],
    ['POST', '/clients/1/supprimer',                'gestion',  'Supprimer un client (envoi)'],
    ['GET',  '/produits',                           'connecte', 'Liste des produits'],
    ['GET',  '/produits/1',                         'connecte', 'Fiche produit'],
    ['GET',  '/produits/nouveau',                   'gestion',  'Nouveau produit'],
    ['POST', '/produits',                           'gestion',  'Nouveau produit (envoi)'],
    ['GET',  '/produits/1/modifier',                'gestion',  'Modifier un produit'],
    ['POST', '/produits/1/modifier',                'gestion',  'Modifier un produit (envoi)'],
    ['GET',  '/produits/3/supprimer',               'gestion',  'Supprimer un produit'],
    ['POST', '/produits/3/supprimer',               'gestion',  'Supprimer un produit (envoi)'],
    ['GET',  '/categories',                         'connecte', 'Liste des catégories'],
    ['GET',  '/categories/nouvelle',                'gestion',  'Nouvelle catégorie'],
    ['POST', '/categories',                         'gestion',  'Nouvelle catégorie (envoi)'],
    ['GET',  '/categories/1/modifier',              'gestion',  'Modifier une catégorie'],
    ['POST', '/categories/1/modifier',              'gestion',  'Modifier une catégorie (envoi)'],
    ['GET',  '/categories/1/supprimer',             'gestion',  'Supprimer une catégorie'],
    ['POST', '/categories/1/supprimer',             'gestion',  'Supprimer une catégorie (envoi)'],
    ['GET',  '/commandes',                          'connecte', 'Liste des locations'],
    ['GET',  '/commandes/nouvelle',                 'connecte', 'Nouvelle location'],
    ['POST', '/commandes',                          'connecte', 'Nouvelle location (envoi)'],
    ['GET',  '/commandes/9',                        'connecte', 'Détail d\'une location'],
    ['GET',  '/commandes/9/modifier',               'connecte', 'Modifier une location'],
    ['POST', '/commandes/9/modifier',               'connecte', 'Modifier une location (envoi)'],
    ['POST', '/commandes/9/statut',                 'connecte', 'Changer le statut'],
    ['GET',  '/commandes/9/supprimer',              'gestion',  'Supprimer une location'],
    ['POST', '/commandes/9/supprimer',              'gestion',  'Supprimer une location (envoi)'],
    ['GET',  '/tableau-de-bord',                    'gestion',  'Tableau de bord et alertes'],
    ['GET',  '/corbeille',                          'gestion',  'Corbeille'],
    ['POST', '/corbeille/clients/3/restaurer',      'gestion',  'Restaurer un élément'],
    ['GET',  '/corbeille/clients/3/supprimer',      'admin',    'Suppression définitive'],
    ['POST', '/corbeille/clients/3/supprimer',      'admin',    'Suppression définitive (envoi)'],
    ['GET',  '/admin/supprimes',                    'gestion',  'Ancienne adresse de la corbeille'],
    ['GET',  '/admin/utilisateurs',                 'admin',    'Utilisateurs et rôles'],
    ['POST', '/admin/utilisateurs/3/role',          'admin',    'Changer un rôle'],
    ['GET',  '/admin/journal',                      'admin',    'Journal des actions'],
];

$labels = ['public' => 'tout le monde', 'compte' => 'connecté (même adresse non vérifiée)', 'connecte' => 'utilisateur, gestionnaire, administrateur',
           'gestion' => 'gestionnaire, administrateur', 'admin' => 'administrateur'];

if (in_array('--tableau', $argv, true)) {
    echo "| Méthode | Adresse | Écran ou action | Autorisé pour |\n|---|---|---|---|\n";
    foreach ($routes as [$m, $url, $group, $desc]) {
        echo "| $m | `" . preg_replace('#/\d+#', '/{id}', $url) . "` | $desc | {$labels[$group]} |\n";
    }
    exit(0);
}

// --- Préparation : un compte non vérifié, et un client dans la corbeille (pour les routes de la corbeille) ---
$pass = 'mot de passe du compte non verifie';
$unv = 'non-verifie-' . bin2hex(random_bytes(3)) . '@exemple.mg';
(new Browser($base))->post('/inscription', ['name' => 'Compte Non Vérifié', 'email' => $unv, 'password' => $pass, 'password_confirm' => $pass], '/inscription');
$g = (new Browser($base))->login('gerant@madaloca.test', 'gerant123');
$g->post('/clients/3/supprimer', [], '/clients/3/supprimer');

$who = [
    'V' => new Browser($base),
    'N' => (new Browser($base))->login($unv, $pass),
    'U' => (new Browser($base))->login('employe@madaloca.test', 'employe123'),
    'G' => (new Browser($base))->login('gerant@madaloca.test', 'gerant123'),
    'A' => (new Browser($base))->login('admin@madaloca.test', 'admin123'),
];
foreach ($who as $b) {
    $b->get('/'); // page courante avec un jeton CSRF valide pour les POST des profils refusés
}

/** Classe une réponse : connexion, verif, 403, 404, 500 ou ok. */
function outcome(Browser $b): string
{
    if (in_array($b->status, [302, 303], true) && str_ends_with($b->location, '/connexion')) {
        return 'connexion';
    }
    if (in_array($b->status, [302, 303], true) && str_ends_with($b->location, '/verification-email')) {
        return 'verif';
    }
    return in_array($b->status, [403, 404, 500], true) ? (string) $b->status : 'ok';
}

section('Droits de chaque route, pour chaque profil');
$errors = 0;
foreach ($routes as [$method, $url, $group, $desc]) {
    $line = [];
    foreach ($who as $p => $b) {
        $allowed = str_contains($P[$group], $p);
        $expected = $allowed ? 'ok' : ($p === 'V' ? 'connexion' : ($p === 'N' ? 'verif' : '403'));
        if ($method === 'GET') {
            $got = outcome($b->get($url));
        } elseif (!$allowed) {
            $b->get('/');
            $got = outcome($b->post($url, []));          // jeton CSRF valide : refus par le middleware
        } else {
            $got = outcome($b->post($url, ['_csrf' => 'faux']));   // autorisé mais sans jeton valide
            $expected = '403';
        }
        if ($got !== $expected) {
            $line[] = "$p : attendu $expected, obtenu $got";
        }
    }
    check(sprintf('%-4s %-42s %s', $method, $url, $labels[$group]), $line === [], implode(' ; ', $line));
}

// Sécurité supplémentaire : aucune route ne doit répondre 500 à un identifiant inexistant
section('Identifiants inexistants : 404, jamais 500');
foreach (['/clients/999999', '/produits/999999', '/commandes/999999', '/corbeille/clients/999999/supprimer', '/categories/999999/modifier'] as $url) {
    check("GET $url (administrateur)", $who['A']->get($url)->status === 404, 'HTTP ' . $who['A']->status);
}

finish();

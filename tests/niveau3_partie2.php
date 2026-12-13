<?php
// Tests du niveau 3, partie 2 : corbeille, alertes, préférences, perte de connexion (côté serveur), droits.
//
// Usage, depuis la racine du projet :
//   1. php database/init.php                  (base neuve : les tests supposent les données de démonstration)
//   2. php -S localhost:8000 -t public        (dans un autre terminal)
//   3. php tests/niveau3_partie2.php
//
// La perte de connexion côté navigateur se teste à la main (voir docs/tests-niveau3-partie2.md) ;
// ce script vérifie la partie serveur : un formulaire renvoyé deux fois ne crée pas de doublon.

require __DIR__ . '/outils.php';

$val = fn (string $sql) => $pdo->query($sql)->fetchColumn();
$logCount = fn (string $where) => (int) $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE $where")->fetchColumn();

$admin = (new Browser($base))->login('admin@madaloca.test', 'admin123');
$gerant = (new Browser($base))->login('gerant@madaloca.test', 'gerant123');
$employe = (new Browser($base))->login('employe@madaloca.test', 'employe123');

// =====================================================================
section('Étape 1 : corbeille et restauration');
// =====================================================================

// Le gestionnaire supprime le client n° 3 (seulement une location annulée) : il arrive dans la corbeille
$gerant->post('/clients/3/supprimer', [], '/clients/3/supprimer');
$gerant->get('/corbeille');
check('Corbeille : l\'élément supprimé apparaît, avec l\'auteur de la suppression', $gerant->status === 200
    && $gerant->sees('Randria Mamy') && $gerant->sees('Hanitra Rasoa'));

$employe->get('/corbeille');
check('Corbeille refusée à un utilisateur (403)', $employe->status === 403);
$employe->post('/corbeille/clients/3/restaurer', [], '/profil');
check('Restauration refusée à un utilisateur (403)', $employe->status === 403 && $val('SELECT deleted_at FROM customers WHERE id = 3') !== null);

$gerant->post('/corbeille/clients/3/restaurer', [], '/corbeille');
check('Restauration d\'un client par le gestionnaire', $val('SELECT deleted_at FROM customers WHERE id = 3') === null);
$gerant->get('/clients/3');
check('Le client restauré réapparaît (fiche accessible)', $gerant->status === 200);
check('Restauration écrite dans le journal', $logCount("action = 'restauration' AND target_type = 'client' AND target_id = 3") === 1);

// Suppression définitive : administrateur seulement
$gerant->post('/clients/3/supprimer', [], '/clients/3/supprimer');
$gerant->get('/corbeille/clients/3/supprimer');
check('Suppression définitive refusée au gestionnaire (403)', $gerant->status === 403);
$gerant->get('/corbeille');
check('Le gestionnaire ne voit pas le lien de suppression définitive', !$gerant->sees('Supprimer définitivement'));
$admin->get('/corbeille');
check('L\'administrateur voit le lien de suppression définitive', $admin->sees('Supprimer définitivement'));

// Conflit : un nouveau client reprend le même permis, le client supprimé ne peut plus revenir
$gerant->get('/clients/nouveau');
$gerant->post('/clients', ['first_name' => 'Mamy', 'last_name' => 'Randria', 'phone' => '032 33 333 33',
    'email' => '', 'address' => '', 'license_number' => 'MG-AB-10003']);
$gerant->post('/corbeille/clients/3/restaurer', [], '/corbeille')->follow();
check('Restauration refusée si un client actif a le même permis', $gerant->sees('restauration impossible')
    && $val('SELECT deleted_at FROM customers WHERE id = 3') !== null);

// Données liées : une location ne revient pas tant que son client est à la corbeille
$gerant->post('/commandes/9/supprimer', [], '/commandes/9/supprimer');
$gerant->post('/clients/8/supprimer', [], '/clients/8/supprimer');
$gerant->post('/corbeille/commandes/9/restaurer', [], '/corbeille')->follow();
check('Location non restaurée tant que son client est à la corbeille (message clair)', $gerant->sees('son client')
    && $val('SELECT deleted_at FROM orders WHERE id = 9') !== null);
$gerant->post('/corbeille/clients/8/restaurer', [], '/corbeille');
check('Restaurer le client ne restaure pas ses locations (pas de cascade)', $val('SELECT deleted_at FROM customers WHERE id = 8') === null
    && $val('SELECT deleted_at FROM orders WHERE id = 9') !== null);
$gerant->post('/corbeille/commandes/9/restaurer', [], '/corbeille');
check('Une fois le client restauré, la location peut l\'être', $val('SELECT deleted_at FROM orders WHERE id = 9') === null);

// Produit dont la catégorie est à la corbeille (situation préparée directement dans la base)
$pdo->exec("UPDATE products SET deleted_at = CURRENT_TIMESTAMP WHERE id = 3");
$pdo->exec("UPDATE categories SET deleted_at = CURRENT_TIMESTAMP WHERE id = 1");
$gerant->post('/corbeille/produits/3/restaurer', [], '/corbeille')->follow();
check('Produit non restauré tant que sa catégorie est à la corbeille', $gerant->sees('restaurez-la d\'abord')
    && $val('SELECT deleted_at FROM products WHERE id = 3') !== null);
$gerant->post('/corbeille/categories/1/restaurer', [], '/corbeille');
$gerant->post('/corbeille/produits/3/restaurer', [], '/corbeille');
check('Catégorie puis produit restaurés dans l\'ordre', $val('SELECT deleted_at FROM products WHERE id = 3') === null);

// Suppression définitive par l'administrateur, inscrite au journal
$admin->post('/corbeille/clients/3/supprimer', [], '/corbeille/clients/3/supprimer');
check('Suppression définitive bloquée pour un client qui a un historique de locations', (int) $val('SELECT COUNT(*) FROM customers WHERE id = 3') === 1);
$newId = (int) $val("SELECT id FROM customers WHERE license_number = 'MG-AB-10003' AND deleted_at IS NULL");
$gerant->post("/clients/$newId/supprimer", [], "/clients/$newId/supprimer");
$admin->post("/corbeille/clients/$newId/supprimer", [], "/corbeille/clients/$newId/supprimer");
check('Suppression définitive par l\'administrateur', (int) $val("SELECT COUNT(*) FROM customers WHERE id = $newId") === 0);
check('Suppression définitive écrite dans le journal', $logCount("action = 'suppression_definitive' AND target_type = 'client' AND target_id = $newId") === 1);

$admin->get('/admin/supprimes');
check('Ancienne adresse /admin/supprimes redirigée vers /corbeille', $admin->status === 301 && str_ends_with($admin->location, '/corbeille'));

// =====================================================================
section('Étape 2 : alertes du tableau de bord');
// =====================================================================

$gerant->get('/tableau-de-bord');
check('Alerte de stock bas affichée (siège bébé : 1 disponible, seuil 1)', $gerant->sees('Stock bas : 1 produit') && $gerant->sees('Siège bébé (1 disponible, seuil 1)'));
check('Alerte de locations en retard affichée (3 en démonstration)', $gerant->sees('Locations en retard : 3'));
check('Alertes avec une icône ET un texte (pas la couleur seule)', substr_count($gerant->body, 'class="alert-icon" aria-hidden="true"') === 2
    && $gerant->sees('<strong>Stock bas'));

$gerant->get('/produits?alerte=stock_bas');
check('Lien de l\'alerte : liste des produits filtrée, même nombre (1)', $gerant->sees('1 produit —') && $gerant->sees('Siège bébé') && !$gerant->sees('Renault Clio'));
$gerant->get('/commandes?retard=1');
check('Lien de l\'alerte : liste des locations en retard, même nombre (3)', $gerant->sees('3 locations —'));

// Le seuil est propre à chaque produit et se règle dans le formulaire
$gerant->get('/produits/11/modifier');
$gerant->post('/produits/11/modifier', ['name' => 'GPS', 'kind' => 'option', 'category_id' => 5, 'plate' => '',
    'daily_price' => 15000, 'stock' => 4, 'status' => 'disponible', 'low_stock_threshold' => 3]);
$gerant->get('/tableau-de-bord');
check('Seuil modifié dans le formulaire produit : le GPS passe en stock bas (3 disponibles, seuil 3)', $gerant->sees('Stock bas : 2 produits'));
$gerant->get('/produits/11/modifier');
$gerant->post('/produits/11/modifier', ['name' => 'GPS', 'kind' => 'option', 'category_id' => 5, 'plate' => '',
    'daily_price' => 15000, 'stock' => 4, 'status' => 'disponible', 'low_stock_threshold' => '-2']);
check('Seuil négatif refusé par la validation serveur', $gerant->status === 422);

// Le retour de la location n° 4 libère les sièges bébé et retire une location en retard
$gerant->post('/commandes/4/statut', ['status' => 'rendue'], '/commandes/4');
$gerant->get('/tableau-de-bord');
check('Après le retour de la location n° 4 : siège bébé sorti des alertes, 2 locations en retard', !$gerant->sees('Siège bébé (') && $gerant->sees('Locations en retard : 2'));
$employe->get('/tableau-de-bord');
check('Tableau de bord et alertes refusés à un utilisateur (403)', $employe->status === 403);

// =====================================================================
section('Étape 3 : préférences de l\'utilisateur');
// =====================================================================

$empMail = 'employe@madaloca.test';
$before = mails_to($empMail);
$gerant->post('/commandes/6/statut', ['status' => 'en_cours'], '/commandes/6');
check('Notification par défaut : e-mail à l\'employé quand le gestionnaire change le statut de SA location', mails_to($empMail) === $before + 1
    && str_contains((string) last_link($empMail, '/commandes/6'), '/commandes/6'));

// L'employé passe en anglais et coupe les notifications
$employe->post('/profil/preferences', ['language' => 'en', 'notifications' => ''], '/profil');
$row = $pdo->query('SELECT language, notifications FROM user_preferences WHERE user_id = 3')->fetch();
check('Préférences enregistrées côté serveur (table user_preferences)', $row !== false && $row['language'] === 'en' && (int) $row['notifications'] === 0);
$employe->get('/profil');
check('Interface en anglais après le choix (html lang="en", libellés traduits)', $employe->sees('<html lang="en">') && $employe->sees('<h1>My profile</h1>') && $employe->sees('>Rentals<'));

wait_tick();
$before = mails_to($empMail);
$gerant->post('/commandes/8/statut', ['status' => 'en_cours'], '/commandes/8');
check('Notifications désactivées : aucun e-mail', mails_to($empMail) === $before);

$employe->post('/profil/preferences', ['language' => 'en', 'notifications' => '1'], '/profil');
wait_tick();
$gerant->post('/commandes/6/statut', ['status' => 'rendue'], '/commandes/6');
$files = glob($root . '/storage/mails/*.txt'); sort($files);
check('Notifications réactivées : e-mail écrit dans la langue de l\'employé', str_contains(file_get_contents(end($files)), 'MadaLoca: rental no. 6 updated'));

$employe->post('/profil/preferences', ['language' => 'xx', 'notifications' => '1'], '/profil');
check('Langue inconnue refusée (liste blanche)', $pdo->query('SELECT language FROM user_preferences WHERE user_id = 3')->fetchColumn() === 'en');

// Déconnexion, puis connexion depuis un autre navigateur (nouveaux cookies)
$employe->post('/deconnexion', [], '/profil');
$other = (new Browser($base))->login('employe@madaloca.test', 'employe123');
$other->get('/');
check('Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur', $other->sees('<html lang="en">') && $other->sees('Hello Tojo Rakoto'));

// Visiteur : le choix de langue est gardé dans sa session
$visitor = new Browser($base);
$visitor->post('/langue', ['language' => 'en', 'back' => '/connexion'], '/connexion');
check('Visiteur : retour à la page d\'origine après le choix de la langue', $visitor->status === 303 && str_ends_with($visitor->location, '/connexion'));
$visitor->get('/connexion');
check('Visiteur : page de connexion en anglais', $visitor->sees('<h1>Log in</h1>') && $visitor->sees('Forgot your password?'));
$visitor->post('/langue', ['language' => 'fr', 'back' => '//site-externe.example'], '/connexion');
check('Retour après le choix de langue limité au site (pas de redirection externe)', str_ends_with($visitor->location, '/') && !str_contains($visitor->location, 'site-externe'));

// =====================================================================
section('Étape 4 : perte de connexion (partie serveur : pas de doublon)');
// =====================================================================

// Situation : la première requête arrive au serveur, mais la réponse se perd (coupure). L'utilisateur réessaie :
// le navigateur renvoie le même formulaire, avec le même jeton _once.
$gerant->get('/clients/nouveau');
preg_match('/name="_once" value="([^"]+)"/', $gerant->body, $m);
$once = $m[1] ?? '';
$client = ['first_name' => 'Hoby', 'last_name' => 'Rakotobe', 'phone' => '034 99 999 99', 'email' => '', 'address' => '',
           'license_number' => 'MG-NET-' . random_int(1000, 9999), '_once' => $once];
$n0 = (int) $val('SELECT COUNT(*) FROM customers');
$gerant->post('/clients', $client, '/clients/nouveau');
$first = $gerant->location;
$gerant->post('/clients', $client, '/clients/nouveau');
$second = $gerant->location;
check('Même formulaire envoyé deux fois : un seul client créé', (int) $val('SELECT COUNT(*) FROM customers') === $n0 + 1);
check('Le second envoi renvoie vers le client déjà créé', $first !== '' && $first === $second && preg_match('#/clients/\d+$#', $second) === 1);
$gerant->follow();
check('Message clair : « aucun doublon n\'a été créé »', $gerant->sees('Aucun doublon'));

// Même chose pour une location (formulaire le plus long)
$gerant->get('/commandes/nouvelle');
preg_match('/name="_once" value="([^"]+)"/', $gerant->body, $m);
$order = ['customer_id' => 2, 'start_date' => '2027-05-01', 'end_date' => '2027-05-02', 'line_product' => [2], 'line_qty' => [1], '_once' => $m[1] ?? ''];
$o0 = (int) $val('SELECT COUNT(*) FROM orders');
$gerant->post('/commandes', $order, '/commandes/nouvelle');
$gerant->post('/commandes', $order, '/commandes/nouvelle');
check('Location envoyée deux fois : une seule location créée', (int) $val('SELECT COUNT(*) FROM orders') === $o0 + 1);

finish();

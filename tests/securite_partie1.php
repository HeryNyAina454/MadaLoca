<?php
// Tests de sécurité du niveau 3, partie 1 (fiche d'avancement, étape 5).
//
// Ils envoient de vraies requêtes HTTP à l'application lancée en local, comme le ferait un navigateur.
// Usage, depuis la racine du projet :
//   1. php database/init.php                  (base neuve : les tests supposent les données de démonstration)
//   2. php -S localhost:8000 -t public        (dans un autre terminal)
//   3. php tests/securite_partie1.php
//
// Le script lit aussi la base et les e-mails simulés (storage/mails) pour récupérer les liens envoyés
// et pour faire expirer un jeton sans attendre 30 minutes.

$base = rtrim(getenv('APP_URL') ?: 'http://localhost:8000', '/');
$root = dirname(__DIR__);
$pdo = new PDO('sqlite:' . $root . '/database/madaloca.sqlite');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

/** Un « navigateur » : garde ses cookies (sa session) entre les requêtes. */
class Browser
{
    private string $jar;
    public int $status = 0;
    public string $body = '';
    public string $location = '';

    public function __construct(private string $base)
    {
        $this->jar = tempnam(sys_get_temp_dir(), 'cj');
    }

    public function get(string $path): self
    {
        return $this->send('GET', $path);
    }

    /** POST avec le jeton CSRF lu dans la page $formPage (ou la page courante si null). */
    public function post(string $path, array $data, ?string $formPage = null): self
    {
        if ($formPage !== null) {
            $this->get($formPage);
        }
        preg_match('/name="_csrf" value="([^"]+)"/', $this->body, $m);
        $data['_csrf'] = $data['_csrf'] ?? ($m[1] ?? '');
        if (preg_match('/name="_once" value="([^"]+)"/', $this->body, $m) && !isset($data['_once'])) {
            $data['_once'] = $m[1];
        }
        return $this->send('POST', $path, $data);
    }

    public function login(string $email, string $password): self
    {
        return $this->post('/connexion', ['email' => $email, 'password' => $password], '/connexion');
    }

    private function send(string $method, string $path, array $data = []): self
    {
        $ch = curl_init($this->base . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_COOKIEJAR      => $this->jar,
            CURLOPT_COOKIEFILE     => $this->jar,
            CURLOPT_HEADER         => true,
            CURLOPT_FOLLOWLOCATION => false,
        ]);
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        }
        $raw = curl_exec($ch);
        if ($raw === false) {
            fwrite(STDERR, "Serveur injoignable ({$this->base}). Lancez d'abord : php -S localhost:8000 -t public\n");
            exit(2);
        }
        $this->status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $headers = substr($raw, 0, $headerSize);
        $this->body = html_entity_decode(substr($raw, $headerSize), ENT_QUOTES, 'UTF-8');
        $this->location = preg_match('/^Location:\s*(\S+)/mi', $headers, $m) ? $m[1] : '';
        return $this;
    }

    /** Suit une redirection et retourne la page obtenue. */
    public function follow(): self
    {
        return $this->location !== '' ? $this->get(parse_url($this->location, PHP_URL_PATH) . (parse_url($this->location, PHP_URL_QUERY) ? '?' . parse_url($this->location, PHP_URL_QUERY) : '')) : $this;
    }

    public function sees(string $text): bool
    {
        return str_contains($this->body, $text);
    }
}

// --- Affichage des résultats ---
$results = [];
function check(string $name, bool $ok, string $detail = ''): void
{
    global $results;
    $results[] = $ok;
    printf("  [%s] %s%s\n", $ok ? 'OK ' : 'ÉCHEC', $name, $detail !== '' ? " ($detail)" : '');
}
function section(string $title): void
{
    echo "\n== $title ==\n";
}

/** Dernier lien envoyé par e-mail à $to contenant $path, ou null. */
function last_link(string $to, string $path): ?string
{
    global $root;
    $files = glob($root . '/storage/mails/*.txt') ?: [];
    sort($files);
    foreach (array_reverse($files) as $f) {
        $c = file_get_contents($f);
        if (str_contains($c, "À : $to\n") && preg_match('#https?://[^/\s]+(' . preg_quote($path, '#') . '\S*)#', $c, $m)) {
            return $m[1];
        }
    }
    return null;
}

function mails_to(string $to): int
{
    global $root;
    $n = 0;
    foreach (glob($root . '/storage/mails/*.txt') ?: [] as $f) {
        $n += str_contains(file_get_contents($f), "À : $to\n") ? 1 : 0;
    }
    return $n;
}

// Petite pause : les fichiers d'e-mail sont nommés à la seconde près
function wait_tick(): void
{
    usleep(1100000);
}

// =====================================================================
section('Étape 1 : mot de passe oublié');
// =====================================================================

$v = new Browser($base);
$email = 'employe@madaloca.test';

// Message identique pour une adresse connue et une adresse inconnue
$v->post('/mot-de-passe/oublie', ['email' => $email], '/mot-de-passe/oublie')->follow();
$known = $v->status . ' ' . (preg_match('/<div class="flash[^>]*>\s*(.*?)\s*<\/div>/s', $v->body, $m) ? $m[1] : '');
$v->post('/mot-de-passe/oublie', ['email' => 'personne-' . bin2hex(random_bytes(3)) . '@exemple.mg'], '/mot-de-passe/oublie')->follow();
$unknown = $v->status . ' ' . (preg_match('/<div class="flash[^>]*>\s*(.*?)\s*<\/div>/s', $v->body, $m) ? $m[1] : '');
check('Adresse inconnue : même message et même code que pour une adresse connue', $known === $unknown && $known !== ' ', $known);

$link = last_link($email, '/mot-de-passe/reinitialiser');
check('Lien de réinitialisation envoyé (e-mail simulé)', $link !== null);

// Le jeton n'est pas stocké en clair
parse_str((string) parse_url((string) $link, PHP_URL_QUERY), $q);
$token = $q['jeton'] ?? '';
$inDb = (int) $pdo->query('SELECT COUNT(*) FROM password_resets WHERE token_hash = ' . $pdo->quote($token))->fetchColumn();
$hashed = (int) $pdo->query('SELECT COUNT(*) FROM password_resets WHERE token_hash = ' . $pdo->quote(hash('sha256', $token)))->fetchColumn();
check('Jeton stocké haché (SHA-256), jamais en clair', $inDb === 0 && $hashed === 1);

// Une session ouverte AVANT la réinitialisation (par exemple par quelqu'un qui connaît l'ancien mot de passe)
$old = new Browser($base);
$old->login($email, 'employe123');

// Utilisation normale, puis réutilisation
$v->get($link);
check('Page de saisie du nouveau mot de passe accessible avec le lien', $v->status === 200 && $v->sees('Choisir un nouveau mot de passe'));
$newPass = 'une phrase de passe toute neuve';
$v->post('/mot-de-passe/reinitialiser', ['jeton' => $token, 'password' => $newPass, 'password_confirm' => $newPass]);
check('Nouveau mot de passe enregistré', $v->status === 303 && str_ends_with($v->location, '/connexion'));
$v->login($email, $newPass);
check('Connexion avec le nouveau mot de passe', $v->status === 303);
$old->get('/clients');
check('Session ouverte avec l\'ancien mot de passe : fermée après la réinitialisation', $old->status === 303 && str_ends_with($old->location, '/connexion'));

$w = new Browser($base);
$w->get($link);
check('Jeton déjà utilisé : refusé', $w->status === 410 && $w->sees('déjà été utilisé'), "HTTP {$w->status}");
$w->post('/mot-de-passe/reinitialiser', ['jeton' => $token, 'password' => 'encore un autre mot de passe', 'password_confirm' => 'encore un autre mot de passe'], '/mot-de-passe/oublie');
check('Jeton déjà utilisé : refusé aussi en envoi direct du formulaire', $w->status === 410);

// Jeton expiré : on avance sa date d'expiration dans le passé
wait_tick();
$x = new Browser($base);
$x->post('/mot-de-passe/oublie', ['email' => 'gerant@madaloca.test'], '/mot-de-passe/oublie');
$link2 = last_link('gerant@madaloca.test', '/mot-de-passe/reinitialiser');
parse_str((string) parse_url((string) $link2, PHP_URL_QUERY), $q2);
$pdo->prepare("UPDATE password_resets SET expires_at = datetime('now', '-1 minute') WHERE token_hash = ?")
    ->execute([hash('sha256', $q2['jeton'] ?? '')]);
$x->get($link2);
check('Jeton expiré : refusé avec un message clair', $x->status === 410 && $x->sees('a expiré'), "HTTP {$x->status}");

$x->get('/mot-de-passe/reinitialiser?jeton=' . str_repeat('a', 64));
check('Jeton inventé : refusé', $x->status === 400);

// Limite : 3 demandes par adresse et par heure
$target = 'limite-' . bin2hex(random_bytes(3)) . '@exemple.mg';
$codes = [];
for ($i = 1; $i <= 4; $i++) {
    $x->post('/mot-de-passe/oublie', ['email' => $target], '/mot-de-passe/oublie');
    $codes[] = $x->status;
}
check('Plusieurs demandes rapprochées : la 4e est refusée (429)', $codes === [303, 303, 303, 429], implode(',', $codes));

// =====================================================================
section('Étape 2 : vérification de l\'adresse e-mail');
// =====================================================================

$pass = 'mot de passe du nouveau compte';
$newEmail = 'nouveau-' . bin2hex(random_bytes(3)) . '@exemple.mg';
$n = new Browser($base);
$n->post('/inscription', ['name' => 'Nouveau Compte', 'email' => $newEmail, 'password' => $pass, 'password_confirm' => $pass], '/inscription');
$row = $pdo->query('SELECT * FROM users WHERE email = ' . $pdo->quote($newEmail))->fetch();
check('Inscription : compte créé avec email_verified_at vide', $row !== false && $row['email_verified_at'] === null);
$link1 = last_link($newEmail, '/verification-email/confirmer');
check('Lien de vérification envoyé à l\'inscription', $link1 !== null);

$n->login($newEmail, $pass);
$n->get('/clients');
check('Adresse non vérifiée : liste des clients bloquée (redirection vers /verification-email)', $n->status === 303 && str_ends_with($n->location, '/verification-email'));
$n->get('/commandes/nouvelle');
check('Adresse non vérifiée : création de location bloquée', $n->status === 303 && str_ends_with($n->location, '/verification-email'));
$n->get('/profil');
check('Adresse non vérifiée : profil accessible', $n->status === 200);

$n->post('/verification-email/renvoyer', [], '/verification-email')->follow();
check('Renvoi immédiat refusé (délai de 2 minutes)', $n->sees('Patientez') && mails_to($newEmail) === 1);

// On vieillit le premier lien de 3 minutes pour pouvoir en demander un autre
$pdo->exec("UPDATE email_verifications SET created_at = datetime(created_at, '-3 minutes') WHERE email = " . $pdo->quote($newEmail));
wait_tick();
$n->post('/verification-email/renvoyer', [], '/verification-email')->follow();
$link2 = last_link($newEmail, '/verification-email/confirmer');
check('Renvoi du lien possible après le délai', $link2 !== null && $link2 !== $link1 && mails_to($newEmail) === 2);
$n->get($link1);
check('L\'ancien lien ne fonctionne plus après un renvoi', $n->status === 410);

$n->get($link2);
check('Le lien affiche une page de confirmation (pas de changement sur un simple GET)', $n->status === 200
    && $pdo->query('SELECT email_verified_at FROM users WHERE id = ' . (int) $row['id'])->fetchColumn() === null);
parse_str((string) parse_url($link2, PHP_URL_QUERY), $q3);
$n->post('/verification-email/confirmer', ['jeton' => $q3['jeton']]);
$n->get('/clients');
check('Après confirmation : accès aux clients', $n->status === 200);

// Changement d'adresse depuis le profil
$changed = 'change-' . bin2hex(random_bytes(3)) . '@exemple.mg';
wait_tick();
$n->post('/profil', ['name' => 'Nouveau Compte', 'email' => $changed, 'current_password' => $pass], '/profil');
$current = $pdo->query('SELECT email FROM users WHERE id = ' . (int) $row['id'])->fetchColumn();
check('Changement d\'adresse : l\'ancienne est conservée tant que la nouvelle n\'est pas confirmée', $current === $newEmail);
$link3 = last_link($changed, '/verification-email/confirmer');
check('Changement d\'adresse : lien envoyé à la NOUVELLE adresse', $link3 !== null);
check('Changement d\'adresse : l\'ancienne adresse est prévenue', mails_to($newEmail) === 3);
$t = new Browser($base);
$t->login($changed, $pass);
check('Connexion impossible avec la nouvelle adresse avant confirmation', $t->status === 401);

parse_str((string) parse_url((string) $link3, PHP_URL_QUERY), $q4);
$t->post('/verification-email/confirmer', ['jeton' => $q4['jeton']], $link3);
$current = $pdo->query('SELECT email FROM users WHERE id = ' . (int) $row['id'])->fetchColumn();
check('Après confirmation : la nouvelle adresse remplace l\'ancienne', $current === $changed);
$t->login($changed, $pass);
check('Connexion avec la nouvelle adresse', $t->status === 303);

// =====================================================================
section('Étape 3 : journal des actions sensibles');
// =====================================================================

$logCount = fn (string $where) => (int) $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE $where")->fetchColumn();
$userId = fn (string $mail) => (int) $pdo->query('SELECT id FROM users WHERE email = ' . $pdo->quote($mail))->fetchColumn();

// Connexions échouées : mauvais mot de passe, compte inconnu, mot de passe tapé dans le champ e-mail
$secret = 'Secret-' . bin2hex(random_bytes(4));
$f = new Browser($base);
$f->login('gerant@madaloca.test', $secret);
$f->login('inconnu-' . bin2hex(random_bytes(3)) . '@exemple.mg', $secret);
$f->login($secret, $secret);
check('Connexion échouée (mauvais mot de passe) enregistrée sur le compte visé',
    $logCount("action = 'connexion_echouee' AND target_type = 'utilisateur' AND target_id = " . $userId('gerant@madaloca.test')) >= 1);
check('Connexion échouée (compte inconnu) enregistrée', $logCount("action = 'connexion_echouee' AND details LIKE 'Compte inconnu%'") >= 2);
check('Le mot de passe essayé n\'apparaît nulle part dans le journal', $logCount('details LIKE ' . $pdo->quote("%$secret%")) === 0);

// Blocage après 5 échecs (sur le compte créé à l'étape 2)
for ($i = 0; $i < 5; $i++) {
    $f->login($changed, 'mauvais mot de passe ' . $i);
}
check('Blocage du compte enregistré après 5 échecs', $logCount("action = 'compte_bloque' AND target_id = " . $userId($changed)) === 1);

// Suppressions : logique (gestionnaire) puis définitive (administrateur)
$g = new Browser($base);
$g->login('gerant@madaloca.test', 'gerant123');
$g->post('/clients/3/supprimer', [], '/clients/3/supprimer');
check('Suppression logique d\'un client enregistrée', $logCount("action = 'suppression_logique' AND target_type = 'client' AND target_id = 3") === 1);
$g->post('/commandes/9/supprimer', [], '/commandes/9/supprimer');
check('Suppression logique d\'une location enregistrée', $logCount("action = 'suppression_logique' AND target_type = 'location' AND target_id = 9") === 1);

$a = new Browser($base);
$a->login('admin@madaloca.test', 'admin123');
$a->post('/admin/supprimes/commandes/9', [], '/admin/supprimes/commandes/9');
check('Suppression définitive enregistrée', $logCount("action = 'suppression_definitive' AND target_type = 'location' AND target_id = 9") === 1);

// Changement de rôle
$empId = $userId($email);
$a->post("/admin/utilisateurs/$empId/role", ['role' => 'gestionnaire'], '/admin/utilisateurs');
$role = $pdo->query("SELECT role FROM users WHERE id = $empId")->fetchColumn();
check('Changement de rôle par l\'administrateur', $role === 'gestionnaire');
check('Changement de rôle enregistré (ancien → nouveau)', $logCount("action = 'role_modifie' AND target_id = $empId AND details LIKE '%Utilisateur → Gestionnaire%'") === 1);
$a->post("/admin/utilisateurs/$empId/role", ['role' => 'utilisateur'], '/admin/utilisateurs');
$adminId = $userId('admin@madaloca.test');
$a->post("/admin/utilisateurs/$adminId/role", ['role' => 'utilisateur'], '/admin/utilisateurs');
check('L\'administrateur ne peut pas changer son propre rôle', $pdo->query("SELECT role FROM users WHERE id = $adminId")->fetchColumn() === 'administrateur');

// Écran du journal : administrateur seulement
$e = new Browser($base);
$e->login($email, $newPass);
$e->get('/admin/journal');
check('Accès au journal avec un compte utilisateur : refus 403', $e->status === 403, "HTTP {$e->status}");
$g->get('/admin/journal');
check('Accès au journal avec un compte gestionnaire : refus 403', $g->status === 403, "HTTP {$g->status}");
$e->post("/admin/utilisateurs/$empId/role", ['role' => 'administrateur'], '/profil');
check('Un utilisateur ne peut pas changer son rôle en envoyant le formulaire lui-même : 403', $e->status === 403
    && $pdo->query("SELECT role FROM users WHERE id = $empId")->fetchColumn() === 'utilisateur');
check('Tentative d\'accès interdit enregistrée', $logCount("action = 'acces_refuse' AND user_id = $empId") >= 2);

$a->get('/admin/journal');
check('Journal accessible à l\'administrateur', $a->status === 200 && $a->sees('Journal des actions sensibles'));
$a->get('/admin/journal?action=role_modifie');
check('Filtre par action', $a->sees('2 actions') && !$a->sees('Connexion échouée</td>'));
$a->get("/admin/journal?user=$empId&action=role_modifie");
check('Filtre par utilisateur (compte visé)', $a->sees('2 actions'));
$a->get('/admin/journal?du=2000-01-01&au=2000-01-02');
check('Filtre par date (aucun résultat en 2000)', $a->sees('Aucune action ne correspond'));
$total = $logCount('1 = 1');
$a->get('/admin/journal?page=2');
check('Liste paginée (20 par page)', $total <= 20 || $a->sees('page 2 sur'));

// Aucune donnée sensible : ni jeton, ni empreinte, ni mot de passe utilisé dans ces tests
$leak = $logCount("details GLOB '*[0-9a-f][0-9a-f][0-9a-f][0-9a-f][0-9a-f][0-9a-f][0-9a-f][0-9a-f][0-9a-f][0-9a-f][0-9a-f][0-9a-f][0-9a-f][0-9a-f][0-9a-f][0-9a-f][0-9a-f][0-9a-f][0-9a-f][0-9a-f][0-9a-f][0-9a-f][0-9a-f][0-9a-f][0-9a-f][0-9a-f][0-9a-f][0-9a-f][0-9a-f][0-9a-f][0-9a-f][0-9a-f]*'"
    . " OR details LIKE '%$2y$%' OR details LIKE '%argon%'");
foreach ([$newPass, $pass, 'admin123', 'gerant123', 'employe123'] as $pw) {
    $leak += $logCount('details LIKE ' . $pdo->quote("%$pw%"));
}
check('Aucun mot de passe, jeton ni empreinte dans le journal', $leak === 0);

// =====================================================================
section('Étape 4 : historique des statuts des locations');
// =====================================================================

$history = fn (int $id) => $pdo->query("SELECT old_status, new_status, user_id FROM order_status_history WHERE order_id = $id ORDER BY id")->fetchAll();

// L'employé crée une location (brouillon) puis la valide
$e->get('/commandes/nouvelle');
$e->post('/commandes', [
    'customer_id' => 2, 'start_date' => '2027-03-01', 'end_date' => '2027-03-03',
    'line_product' => [1], 'line_qty' => [1],
]);
$orderId = (int) basename((string) parse_url($e->location, PHP_URL_PATH));
$h = $history($orderId);
check('Création : une ligne « (aucun) → brouillon » enregistrée', $orderId > 0 && count($h) === 1 && $h[0]['old_status'] === null && $h[0]['new_status'] === 'brouillon');

$e->post("/commandes/$orderId/statut", ['status' => 'reservee'], "/commandes/$orderId");
$h = $history($orderId);
check('Changement de statut : enregistré automatiquement avec l\'auteur', count($h) === 2
    && $h[1]['old_status'] === 'brouillon' && $h[1]['new_status'] === 'reservee' && (int) $h[1]['user_id'] === $empId);

// Transition interdite par les règles (réservée → rendue sans passer par « en cours ») : refusée côté serveur
$e->post("/commandes/$orderId/statut", ['status' => 'rendue'], "/commandes/$orderId");
check('Transition non prévue (réservée → rendue) : refusée', $pdo->query("SELECT status FROM orders WHERE id = $orderId")->fetchColumn() === 'reservee'
    && count($history($orderId)) === 2);

// Changement non autorisé pour ce rôle : l'annulation est réservée au gestionnaire
$e->post("/commandes/$orderId/statut", ['status' => 'annulee'], "/commandes/$orderId");
check('Changement de statut non autorisé (annulation par un utilisateur) : refus 403', $e->status === 403
    && $pdo->query("SELECT status FROM orders WHERE id = $orderId")->fetchColumn() === 'reservee');

// Un utilisateur ne peut pas faire avancer la location d'un autre employé (location n° 7, saisie par la gérante)
$e->post('/commandes/7/statut', ['status' => 'en_cours'], '/commandes/7');
check('Changement de statut sur la location d\'un autre employé : refus 403', $e->status === 403);

// Le gestionnaire annule : l'historique garde les deux auteurs
$g->post("/commandes/$orderId/statut", ['status' => 'annulee'], "/commandes/$orderId");
$h = $history($orderId);
check('Annulation par le gestionnaire enregistrée', count($h) === 3 && $h[2]['new_status'] === 'annulee' && (int) $h[2]['user_id'] === $userId('gerant@madaloca.test'));

$g->get("/commandes/$orderId");
$pos = [strpos($g->body, 'Création'), strpos($g->body, 'par Tojo Rakoto'), strpos($g->body, 'par Hanitra Rasoa')];
check('Affichage chronologique dans le détail de la location', !in_array(false, $pos, true) && $pos[0] < $pos[1] && $pos[1] < $pos[2]);

$g->get('/commandes/1');
check('Locations de démonstration : historique complet (brouillon → réservée → en cours → rendue)',
    substr_count($g->body, 'class="timeline-who"') === 4);

// =====================================================================
echo "\n";
$ok = count(array_filter($results));
printf("%d test(s) réussi(s) sur %d.\n", $ok, count($results));
exit($ok === count($results) ? 0 : 1);

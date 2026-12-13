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
echo "\n";
$ok = count(array_filter($results));
printf("%d test(s) réussi(s) sur %d.\n", $ok, count($results));
exit($ok === count($results) ? 0 : 1);

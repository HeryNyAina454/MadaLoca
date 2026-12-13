<?php
// Outils communs aux scripts de tests : un « navigateur » HTTP (cookies, jeton CSRF), l'accès à la base
// et la lecture des e-mails simulés. Inclus par tests/securite_partie1.php et tests/niveau3_partie2.php.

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


/** Affiche le bilan et termine le script (code 0 si tout est réussi). */
function finish(): void
{
    global $results;
    echo "\n";
    $ok = count(array_filter($results));
    printf("%d test(s) réussi(s) sur %d.\n", $ok, count($results));
    exit($ok === count($results) ? 0 : 1);
}

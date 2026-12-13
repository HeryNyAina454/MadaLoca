<?php
// Fonctions utilitaires partagées par les contrôleurs et les vues

/** Échappe une valeur avant de l'afficher dans du HTML. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Longueur d'un texte (en caractères si mbstring est disponible). */
function str_len(string $text): int
{
    return function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
}

/** Enregistre un message affiché une seule fois à la page suivante. */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** Récupère puis efface les messages en attente. */
function pull_flash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/** Jeton anti-CSRF propre à la session. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $sent = (string) (Flight::request()->data['_csrf'] ?? '');
    return $sent !== '' && hash_equals(csrf_token(), $sent);
}

/** Affiche une vue dans le gabarit commun. */
function page(string $view, array $data = [], int $status = 200, string $title = 'MadaLoca'): void
{
    Flight::response()->status($status);
    Flight::render($view, $data, 'content');
    Flight::render('layout', ['title' => $title, 'flashes' => pull_flash(), 'crumbs' => $data['crumbs'] ?? []]);
}

/** Montant en Ariary, par exemple « 1 020 000 Ar ». */
function ariary($amount): string
{
    return number_format((float) $amount, 0, ',', ' ') . ' Ar';
}

/** Adresse de la liste avec ses paramètres actuels, modifiés par $changes. */
function list_url(string $path, array $params, array $changes = []): string
{
    $merged = array_merge($params, $changes);
    $merged = array_filter($merged, fn ($v) => $v !== '' && $v !== null);
    return $path . ($merged ? '?' . http_build_query($merged) : '');
}

/** Vérifie le jeton CSRF ; sinon affiche une page 403 et retourne false. */
function csrf_or_403(): bool
{
    if (csrf_valid()) {
        return true;
    }
    page('error', [
        'heading' => 'Erreur 403 : formulaire expiré',
        'message' => 'Votre session a expiré ou le formulaire est invalide. Retournez à la page précédente et réessayez.',
    ], 403, 'Formulaire expiré');
    return false;
}

/** Données envoyées en POST, sous forme de tableau. */
function post_data(): array
{
    return Flight::request()->data->getData();
}

/** Données de l'adresse (GET), sous forme de tableau. Une valeur non textuelle (ex. q[]=x) est ignorée. */
function query_data(): array
{
    return array_filter(Flight::request()->query->getData(), 'is_string');
}

/** Attributs d'accessibilité d'un champ en erreur (à placer dans la balise du champ). */
function invalid_attr(array $errors, string $name): string
{
    return isset($errors[$name]) ? 'aria-invalid="true" aria-describedby="err-' . e($name) . '"' : '';
}

/** Message d'erreur affiché juste sous le champ concerné. */
function field_error(array $errors, string $name): string
{
    if (!isset($errors[$name])) {
        return '';
    }
    return '<p class="field-error" id="err-' . e($name) . '">Erreur : ' . e($errors[$name]) . '</p>';
}

/** Résumé en haut d'un formulaire quand il contient des erreurs. */
function errors_summary(array $errors): string
{
    if ($errors === []) {
        return '';
    }
    $n = count($errors);
    return '<div class="flash flash-error" role="alert">Le formulaire contient ' . $n . ' erreur' . ($n > 1 ? 's' : '')
        . '. Corrigez les champs signalés ci-dessous.</div>';
}

/** Options d'une liste déroulante : [valeur => libellé], avec la valeur choisie sélectionnée. */
function select_options(array $options, $selected, ?string $placeholder = null): string
{
    $html = $placeholder !== null ? '<option value="">' . e($placeholder) . '</option>' : '';
    foreach ($options as $value => $label) {
        $sel = (string) $value === (string) $selected ? ' selected' : '';
        $html .= '<option value="' . e($value) . '"' . $sel . '>' . e($label) . '</option>';
    }
    return $html;
}

/**
 * Lit les paramètres communs d'une liste dans l'adresse : q, tri, ordre, page.
 * Le tri n'est accepté que s'il figure dans $sorts (liste blanche).
 */
function list_params(array $sorts, string $defaultSort, string $defaultDir = 'asc'): array
{
    $qs = query_data();
    $sort = (string) ($qs['tri'] ?? $defaultSort);
    if (!isset($sorts[$sort])) {
        $sort = $defaultSort;
    }
    $dir = strtolower((string) ($qs['ordre'] ?? $defaultDir));
    if ($dir !== 'asc' && $dir !== 'desc') {
        $dir = $defaultDir;
    }
    return [
        'q'     => mb_substr(trim((string) ($qs['q'] ?? '')), 0, 100),
        'tri'   => $sort,
        'ordre' => $dir,
        'page'  => max(1, (int) ($qs['page'] ?? 1)),
    ];
}

/** Valeur d'un filtre de l'adresse, gardée seulement si elle fait partie des valeurs autorisées. */
function filter_param(string $name, array $allowed): string
{
    $value = (string) (query_data()[$name] ?? '');
    return in_array($value, array_map('strval', $allowed), true) ? $value : '';
}

/** Date AAAA-MM-JJ de l'adresse, ou '' si elle est absente ou invalide. */
function date_param(string $name): string
{
    $value = (string) (query_data()[$name] ?? '');
    $d = DateTime::createFromFormat('!Y-m-d', $value);
    return ($d !== false && $d->format('Y-m-d') === $value) ? $value : '';
}

/** Motif LIKE sûr : les caractères spéciaux % et _ tapés par l'utilisateur sont pris au pied de la lettre. */
function like_pattern(string $q): string
{
    return '%' . addcslashes($q, '%_\\') . '%';
}

/**
 * En-tête de colonne triable : un clic trie par cette colonne (côté serveur),
 * un second clic inverse l'ordre. Les autres paramètres (recherche, filtres) sont conservés.
 */
function sort_header(string $base, array $params, string $key, string $label, string $class = ''): string
{
    $active = ($params['tri'] ?? '') === $key;
    $nextDir = ($active && ($params['ordre'] ?? 'asc') === 'asc') ? 'desc' : 'asc';
    $url = list_url($base, $params, ['tri' => $key, 'ordre' => $nextDir, 'page' => null]);
    $arrow = $active ? (($params['ordre'] ?? 'asc') === 'asc' ? ' ▲' : ' ▼') : '';
    $aria = $active ? ' aria-sort="' . (($params['ordre'] ?? 'asc') === 'asc' ? 'ascending' : 'descending') . '"' : '';
    $hint = $active ? ($nextDir === 'asc' ? ', trier par ordre croissant' : ', trier par ordre décroissant') : ', trier';
    return '<th' . ($class ? ' class="' . e($class) . '"' : '') . $aria . '><a href="' . e($url) . '">' . e($label)
        . '<span aria-hidden="true">' . $arrow . '</span><span class="sr-only">' . e($hint) . '</span></a></th>';
}

/** Barre de pagination commune à toutes les listes. */
function pager(string $base, array $params, int $page, int $pages): string
{
    if ($pages <= 1) {
        return '';
    }
    $html = '<nav class="pager" aria-label="Pagination">';
    if ($page > 1) {
        $html .= '<a href="' . e(list_url($base, $params, ['page' => $page - 1])) . '">← Précédent</a>';
    }
    // Fenêtre de pages autour de la page courante (utile quand il y a des milliers de lignes)
    $from = max(1, $page - 3);
    $to = min($pages, $page + 3);
    if ($from > 1) {
        $html .= '<a href="' . e(list_url($base, $params, ['page' => 1])) . '">1</a>' . ($from > 2 ? '<span class="gap">…</span>' : '');
    }
    for ($n = $from; $n <= $to; $n++) {
        $html .= $n === $page
            ? '<span class="current" aria-current="page">' . $n . '</span>'
            : '<a href="' . e(list_url($base, $params, ['page' => $n])) . '">' . $n . '</a>';
    }
    if ($to < $pages) {
        $html .= ($to < $pages - 1 ? '<span class="gap">…</span>' : '') . '<a href="' . e(list_url($base, $params, ['page' => $pages])) . '">' . $pages . '</a>';
    }
    if ($page < $pages) {
        $html .= '<a href="' . e(list_url($base, $params, ['page' => $page + 1])) . '">Suivant →</a>';
    }
    return $html . '</nav>';
}

// --- Protection contre le double envoi (jeton à usage unique) ---
// Chaque formulaire de création reçoit un jeton. Le serveur le retire de la session dès la première
// réception : un second envoi du même formulaire (double clic, touche F5 après envoi, retour arrière)
// est reconnu et n'enregistre rien une seconde fois. Les requêtes d'une même session sont traitées
// l'une après l'autre par PHP (verrou du fichier de session), donc deux envois simultanés aussi.

function once_field(): string
{
    $token = bin2hex(random_bytes(16));
    $_SESSION['once'][$token] = time();
    // On ne garde que les 30 derniers jetons (plusieurs onglets ouverts restent possibles)
    if (count($_SESSION['once']) > 30) {
        $_SESSION['once'] = array_slice($_SESSION['once'], -30, null, true);
    }
    return '<input type="hidden" name="_once" value="' . e($token) . '">';
}

/** true au premier envoi du formulaire, false s'il a déjà été envoyé. */
function once_consume(): bool
{
    $token = (string) (Flight::request()->data['_once'] ?? '');
    if ($token === '' || !isset($_SESSION['once'][$token])) {
        return false;
    }
    unset($_SESSION['once'][$token]);
    $_SESSION['once_current'] = $token;
    return true;
}

/**
 * Niveau 3, partie 2 : après une création réussie, on retient l'adresse de l'élément créé pour ce jeton.
 * Si le même formulaire revient (nouvel essai après une coupure réseau : la première requête était arrivée
 * mais la réponse s'est perdue), on renvoie vers l'élément déjà créé au lieu d'en créer un second.
 */
function once_done(string $url): void
{
    $token = $_SESSION['once_current'] ?? null;
    if (is_string($token)) {
        $_SESSION['once_done'][$token] = $url;
        if (count($_SESSION['once_done']) > 30) {
            $_SESSION['once_done'] = array_slice($_SESSION['once_done'], -30, null, true);
        }
    }
    unset($_SESSION['once_current']);
}

/** À appeler au début d'une action de création : redirige vers $redirect si c'est un double envoi. */
function once_or_redirect(string $redirect): bool
{
    if (once_consume()) {
        return true;
    }
    $token = (string) (Flight::request()->data['_once'] ?? '');
    $done = $token !== '' ? ($_SESSION['once_done'][$token] ?? null) : null;
    if (is_string($done)) {
        flash('success', 'Succès : cet enregistrement avait déjà été reçu. Aucun doublon n\'a été créé.');
        Flight::redirect($done, 303);
        return false;
    }
    flash('error', 'Erreur : ce formulaire a déjà été envoyé. Vérifiez la liste avant de recommencer.');
    Flight::redirect($redirect, 303);
    return false;
}

/** Date et heure UTC de la base (CURRENT_TIMESTAMP) affichées à l'heure de Madagascar. */
function local_time(?string $utc, string $format = 'Y-m-d H:i'): string
{
    if ($utc === null || $utc === '') {
        return '';
    }
    $dt = new DateTime($utc, new DateTimeZone('UTC'));
    return $dt->setTimezone(new DateTimeZone(date_default_timezone_get()))->format($format);
}

/**
 * Fil d'Ariane : liste de [libellé, adresse]. Le dernier élément (page actuelle) n'a pas d'adresse.
 * Les adresses de liste gardent la recherche, les filtres et la page (mémorisés en session).
 */
function crumbs(array ...$items): array
{
    return array_merge([['Accueil', '/']], $items);
}

/** Adresse de la liste mémorisée (avec ses paramètres), ou l'adresse de base. */
function remembered_list(string $key, string $default): string
{
    $url = $_SESSION[$key] ?? $default;
    return (is_string($url) && str_starts_with($url, $default)) ? $url : $default;
}

// --- Langue de l'interface (niveau 3, partie 2) ---
// Organisation : le texte français sert de clé (principe de gettext). Chaque autre langue a un fichier
// app/lang/<code>.php qui retourne un tableau « texte français => traduction ». Un texte non traduit
// s'affiche en français : l'interface n'affiche jamais une clé technique.

/** Langue courante : celle des préférences si l'on est connecté, sinon celle choisie en visiteur (session). */
function lang(): string
{
    $user = Auth::user();
    if ($user !== null) {
        return Preference::get((int) $user['id'])['language'];
    }
    $l = $_SESSION['lang'] ?? 'fr';
    return isset(Preference::LANGUAGES[$l]) ? $l : 'fr';
}

/** Traduit un texte français dans la langue courante (ou $lang) ; {n}, {nom}… sont remplacés par $vars. */
function t(string $text, array $vars = [], ?string $lang = null): string
{
    static $dicts = [];
    $lang = $lang ?? lang();
    if ($lang !== 'fr') {
        if (!isset($dicts[$lang])) {
            $file = __DIR__ . '/lang/' . basename($lang) . '.php';
            $dicts[$lang] = is_file($file) ? require $file : [];
        }
        $text = $dicts[$lang][$text] ?? $text;
    }
    foreach ($vars as $k => $v) {
        $text = str_replace('{' . $k . '}', (string) $v, $text);
    }
    return $text;
}


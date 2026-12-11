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
    Flight::render('layout', ['title' => $title, 'flashes' => pull_flash()]);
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

/** Données de l'adresse (GET), sous forme de tableau. */
function query_data(): array
{
    return Flight::request()->query->getData();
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

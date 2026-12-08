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

<?php
// Connexion, session et rôles
class Auth
{
    // Durées (fourchettes OWASP : inactivité 15 à 30 min pour une application peu sensible,
    // 4 à 8 h pour une journée de bureau). Vérifiées côté serveur uniquement.
    public const IDLE_TIMEOUT = 1800;      // 30 minutes d'inactivité
    public const ABSOLUTE_TIMEOUT = 28800; // 8 heures depuis la connexion

    private static bool $loaded = false;
    private static ?array $user = null;

    /** Argon2id si PHP le propose, sinon bcrypt (PASSWORD_DEFAULT). */
    public static function algo(): string
    {
        return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
    }

    public static function hash(string $password): string
    {
        return password_hash($password, self::algo());
    }

    /** Utilisateur connecté (rechargé depuis la base à chaque requête), ou null. */
    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$user;
        }
        self::$loaded = true;

        $id = $_SESSION['user_id'] ?? null;
        if ($id === null) {
            return self::$user = null;
        }

        $now = time();
        $expired = ($now - (int) ($_SESSION['last_activity'] ?? 0)) > self::IDLE_TIMEOUT
                || ($now - (int) ($_SESSION['login_at'] ?? 0)) > self::ABSOLUTE_TIMEOUT;
        if ($expired) {
            self::logout();
            flash('error', 'Erreur : votre session a expiré, veuillez vous reconnecter.');
            return self::$user = null;
        }

        $user = User::find((int) $id);
        if ($user === null || (int) $user['is_active'] !== 1) {
            self::logout(); // compte supprimé ou désactivé : la session ne vaut plus rien
            return self::$user = null;
        }

        // Mot de passe changé (réinitialisation, profil) après l'ouverture de cette session :
        // quelqu'un qui aurait volé l'ancien mot de passe ou la session est déconnecté.
        // On compare la date du dernier changement à celle connue au moment de la connexion.
        if (($user['password_changed_at'] ?? '') !== ($_SESSION['password_changed_at'] ?? '')) {
            self::logout();
            flash('error', 'Erreur : votre mot de passe a été changé, veuillez vous reconnecter.');
            return self::$user = null;
        }

        $_SESSION['last_activity'] = $now;
        return self::$user = $user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function hasRole(array $roles): bool
    {
        $user = self::user();
        return $user !== null && in_array($user['role'], $roles, true);
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);   // nouvel identifiant à chaque connexion (fixation de session)
        unset($_SESSION['csrf']);      // nouveau jeton CSRF pour la nouvelle session
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['login_at'] = time();
        $_SESSION['last_activity'] = time();
        $_SESSION['password_changed_at'] = $user['password_changed_at'] ?? '';
        self::$loaded = false;
        self::$user = null;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 3600, 'path' => $p['path'], 'domain' => $p['domain'],
                'secure' => $p['secure'], 'httponly' => $p['httponly'], 'samesite' => $p['samesite'] ?: 'Lax',
            ]);
        }
        session_destroy();
        session_start();               // session vierge pour pouvoir afficher un message
        session_regenerate_id(true);
        self::$loaded = true;
        self::$user = null;
    }
}

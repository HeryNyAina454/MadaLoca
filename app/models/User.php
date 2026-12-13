<?php
class User
{
    // Seuils de blocage : 5 échecs, 15 minutes (fourchettes OWASP : 5 à 10 échecs, 5 à 30 minutes)
    public const MAX_FAILED_LOGINS = 5;
    public const LOCK_MINUTES = 15;

    // Mot de passe : 15 caractères minimum sans authentification multifacteur (OWASP/NIST),
    // 72 octets maximum (limite de bcrypt, que l'on garde pour rester compatible).
    public const PASSWORD_MIN_CHARS = 15;
    public const PASSWORD_MAX_BYTES = 72;

    public static function find(int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function findByEmail(string $email): ?array
    {
        $stmt = db()->prepare('SELECT * FROM users WHERE lower(email) = lower(?)');
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    /** Crée un compte. Le rôle est TOUJOURS « utilisateur » : il n'est jamais lu depuis le formulaire. */
    public static function create(string $name, string $email, string $passwordHash): int
    {
        $stmt = db()->prepare(
            "INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, 'utilisateur')"
        );
        $stmt->execute([$name, strtolower($email), $passwordHash]);
        return (int) db()->lastInsertId();
    }

    public static function validateRegistration(array $input): array
    {
        $v = [
            'name'  => trim((string) ($input['name'] ?? '')),
            'email' => strtolower(trim((string) ($input['email'] ?? ''))),
        ];
        $password = (string) ($input['password'] ?? '');
        $confirm  = (string) ($input['password_confirm'] ?? '');
        $errors = [];

        if (str_len($v['name']) < 2 || str_len($v['name']) > 100) {
            $errors['name'] = 'Le nom doit contenir entre 2 et 100 caractères.';
        }

        if ($v['email'] === '' || !filter_var($v['email'], FILTER_VALIDATE_EMAIL) || strlen($v['email']) > 254) {
            $errors['email'] = "L'adresse e-mail n'est pas valide (exemple : nom@exemple.mg).";
        } elseif (self::findByEmail($v['email']) !== null) {
            $errors['email'] = 'Un compte existe déjà avec cette adresse e-mail.';
        }

        if (str_len($password) < self::PASSWORD_MIN_CHARS) {
            $errors['password'] = 'Le mot de passe doit contenir au moins ' . self::PASSWORD_MIN_CHARS
                . ' caractères (une phrase de passe convient très bien).';
        } elseif (strlen($password) > self::PASSWORD_MAX_BYTES) {
            $errors['password'] = 'Le mot de passe est trop long (' . self::PASSWORD_MAX_BYTES . ' octets au plus).';
        } elseif ($password !== $confirm) {
            $errors['password_confirm'] = 'La confirmation ne correspond pas au mot de passe.';
        }

        return [$v, $password, $errors];
    }

    // --- Limite de tentatives (par compte, pas par adresse IP) ---

    public static function isLocked(array $user): bool
    {
        return $user['locked_until'] !== null && $user['locked_until'] > gmdate('Y-m-d H:i:s');
    }

    public static function registerFailure(int $id): void
    {
        $until = gmdate('Y-m-d H:i:s', time() + 60 * self::LOCK_MINUTES);
        $stmt = db()->prepare(
            'UPDATE users
             SET failed_logins = failed_logins + 1,
                 locked_until = CASE WHEN failed_logins + 1 >= :max THEN :until ELSE locked_until END
             WHERE id = :id'
        );
        // Les nombres sont liés explicitement comme entiers : sinon SQLite les reçoit comme du texte
        // et « failed_logins + 1 >= '5' » serait toujours faux (un entier est « plus petit » qu'un texte).
        $stmt->bindValue(':max', self::MAX_FAILED_LOGINS, PDO::PARAM_INT);
        $stmt->bindValue(':until', $until);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public static function resetFailures(int $id): void
    {
        db()->prepare('UPDATE users SET failed_logins = 0, locked_until = NULL WHERE id = ?')->execute([$id]);
    }

    /** Nouveau calcul du même mot de passe (algorithme plus récent) : ne ferme pas les sessions. */
    public static function updatePasswordHash(int $id, string $hash): void
    {
        db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hash, $id]);
    }

    /** Vrai changement de mot de passe : les sessions ouvertes AVANT ce moment ne sont plus valables (voir Auth::user). */
    public static function changePassword(int $id, string $hash): void
    {
        db()->prepare('UPDATE users SET password_hash = ?, password_changed_at = CURRENT_TIMESTAMP WHERE id = ?')
            ->execute([$hash, $id]);
    }

    /** Règles d'un nouveau mot de passe (inscription, profil, réinitialisation) : [champ => message]. */
    public static function newPasswordErrors(string $new, string $confirm, string $field = 'password', string $confirmField = 'password_confirm'): array
    {
        if (str_len($new) < self::PASSWORD_MIN_CHARS) {
            return [$field => 'Le mot de passe doit contenir au moins ' . self::PASSWORD_MIN_CHARS
                . ' caractères (une phrase de passe convient très bien).'];
        }
        if (strlen($new) > self::PASSWORD_MAX_BYTES) {
            return [$field => 'Le mot de passe est trop long (' . self::PASSWORD_MAX_BYTES . ' octets au plus).'];
        }
        if ($new !== $confirm) {
            return [$confirmField => 'La confirmation ne correspond pas au mot de passe.'];
        }
        return [];
    }

    // --- Profil (étape 7) ---
    // Seuls ces champs peuvent être modifiés depuis le profil. Le rôle, l'état du compte et les
    // compteurs de connexion ne sont JAMAIS lus depuis une requête de profil (liste blanche).
    public const PROFILE_FIELDS = ['name', 'email'];

    /** Valide le nom et l'e-mail. Changer d'e-mail (identifiant de connexion) demande le mot de passe actuel. */
    public static function validateProfile(array $input, array $user): array
    {
        $v = [
            'name'  => trim((string) ($input['name'] ?? '')),
            'email' => strtolower(trim((string) ($input['email'] ?? ''))),
        ];
        $current = (string) ($input['current_password'] ?? '');
        $errors = [];

        if (str_len($v['name']) < 2 || str_len($v['name']) > 100) {
            $errors['name'] = 'Le nom doit contenir entre 2 et 100 caractères.';
        }

        if ($v['email'] === '' || !filter_var($v['email'], FILTER_VALIDATE_EMAIL) || strlen($v['email']) > 254) {
            $errors['email'] = "L'adresse e-mail n'est pas valide (exemple : nom@exemple.mg).";
        } elseif ($v['email'] !== strtolower($user['email'])) {
            $other = self::findByEmail($v['email']);
            if ($other !== null && (int) $other['id'] !== (int) $user['id']) {
                $errors['email'] = 'Un compte existe déjà avec cette adresse e-mail.';
            } elseif (!password_verify($current, $user['password_hash'])) {
                // Vérification supplémentaire : l'e-mail sert à se connecter
                $errors['current_password'] = 'Pour changer d\'adresse e-mail, saisissez votre mot de passe actuel.';
            }
        }

        return [$v, $errors];
    }

    /** Met à jour UNIQUEMENT le nom et l'e-mail (requête écrite en dur, sans colonne venant du formulaire). */
    public static function updateProfile(int $id, array $v): void
    {
        db()->prepare('UPDATE users SET name = ?, email = ? WHERE id = ?')->execute([$v['name'], $v['email'], $id]);
    }

    /** Changement de mot de passe : l'ancien est obligatoire. Retourne [nouveau mot de passe, erreurs]. */
    public static function validatePasswordChange(array $input, array $user): array
    {
        $old = (string) ($input['old_password'] ?? '');
        $new = (string) ($input['new_password'] ?? '');
        $confirm = (string) ($input['new_password_confirm'] ?? '');
        $errors = [];

        if ($old === '' || !password_verify($old, $user['password_hash'])) {
            $errors['old_password'] = "L'ancien mot de passe est incorrect.";
        }
        if (str_len($new) < self::PASSWORD_MIN_CHARS) {
            $errors['new_password'] = 'Le nouveau mot de passe doit contenir au moins ' . self::PASSWORD_MIN_CHARS . ' caractères.';
        } elseif (strlen($new) > self::PASSWORD_MAX_BYTES) {
            $errors['new_password'] = 'Le mot de passe est trop long (' . self::PASSWORD_MAX_BYTES . ' octets au plus).';
        } elseif ($new === $old) {
            $errors['new_password'] = "Le nouveau mot de passe doit être différent de l'ancien.";
        } elseif ($new !== $confirm) {
            $errors['new_password_confirm'] = 'La confirmation ne correspond pas au nouveau mot de passe.';
        }
        return [$new, $errors];
    }

    // --- Administration des comptes (niveau 3) ---

    public const ADMIN_PER_PAGE = 20;

    /** Liste paginée des comptes, filtrée par texte (nom ou e-mail) et par rôle. */
    public static function search(array $f, int $page): array
    {
        $where = [];
        $args = [];
        if ($f['q'] !== '') {
            $where[] = "(name LIKE :q ESCAPE '\\' OR email LIKE :q ESCAPE '\\')";
            $args[':q'] = like_pattern($f['q']);
        }
        if ($f['role'] !== '') {
            $where[] = 'role = :role';
            $args[':role'] = $f['role'];
        }
        $sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $count = db()->prepare("SELECT COUNT(*) FROM users $sqlWhere");
        $count->execute($args);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / self::ADMIN_PER_PAGE));
        $page = min($page, $pages);

        $stmt = db()->prepare(
            "SELECT id, name, email, role, is_active, email_verified_at, locked_until, created_at
             FROM users $sqlWhere ORDER BY name LIMIT :limit OFFSET :offset"
        );
        foreach ($args as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', self::ADMIN_PER_PAGE, PDO::PARAM_INT);
        $stmt->bindValue(':offset', ($page - 1) * self::ADMIN_PER_PAGE, PDO::PARAM_INT);
        $stmt->execute();
        return [$stmt->fetchAll(), $total, $page, $pages];
    }

    /** Tous les comptes pour une liste déroulante : [['id' => .., 'label' => ..], ...]. */
    public static function options(): array
    {
        return db()->query("SELECT id, name || ' (' || email || ')' AS label FROM users ORDER BY name")->fetchAll();
    }

    /** Le rôle n'est modifié QUE par cette méthode, appelée depuis l'écran réservé à l'administrateur. */
    public static function changeRole(int $id, string $role): void
    {
        db()->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$role, $id]);
    }
}

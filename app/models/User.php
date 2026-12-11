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

    public static function updatePasswordHash(int $id, string $hash): void
    {
        db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hash, $id]);
    }
}

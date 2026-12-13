<?php
// Vérification de l'adresse e-mail : à l'inscription et lors d'un changement d'adresse.
class EmailVerification
{
    // Lien valable 24 heures : on ne lit pas toujours ses e-mails dans l'heure,
    // et ce lien ne donne pas accès au compte (il ne fait que confirmer une adresse).
    public const TTL_HOURS = 24;

    // Renvoi : au plus un lien toutes les 2 minutes et 5 par heure, par compte.
    public const RESEND_DELAY_SECONDS = 120;
    public const MAX_PER_HOUR = 5;

    public const KINDS = ['inscription', 'changement'];

    /** Secondes à attendre avant de pouvoir envoyer un nouveau lien de ce type, sinon 0. */
    public static function waitSeconds(int $userId, string $kind): int
    {
        $stmt = db()->prepare(
            "SELECT created_at FROM email_verifications
             WHERE user_id = ? AND kind = ? AND created_at > datetime('now', '-1 hour')
             ORDER BY created_at DESC"
        );
        $stmt->execute([$userId, $kind]);
        $dates = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if ($dates === []) {
            return 0;
        }
        $wait = strtotime($dates[0] . ' UTC') + self::RESEND_DELAY_SECONDS - time();
        if (count($dates) >= self::MAX_PER_HOUR) {
            $wait = max($wait, strtotime($dates[self::MAX_PER_HOUR - 1] . ' UTC') + 3600 - time());
        }
        return max(0, $wait);
    }

    /**
     * Crée un lien pour $email et l'envoie à CETTE adresse. Les liens précédents du même type
     * sont invalidés (seul le dernier fonctionne).
     */
    public static function send(array $user, string $kind, string $email): void
    {
        $token = bin2hex(random_bytes(32));
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE email_verifications SET used_at = CURRENT_TIMESTAMP WHERE user_id = ? AND kind = ? AND used_at IS NULL')
                ->execute([(int) $user['id'], $kind]);
            $pdo->prepare('INSERT INTO email_verifications (user_id, kind, email, token_hash, expires_at) VALUES (?, ?, ?, ?, ?)')
                ->execute([(int) $user['id'], $kind, $email, hash('sha256', $token),
                           gmdate('Y-m-d H:i:s', time() + 3600 * self::TTL_HOURS)]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        $link = APP_URL . '/verification-email/confirmer?jeton=' . $token;
        $intro = $kind === 'inscription'
            ? "Bienvenue sur MadaLoca. Pour activer toutes les fonctions de votre compte, confirmez votre adresse e-mail"
            : "Vous avez demandé à utiliser cette adresse pour votre compte MadaLoca. Pour confirmer le changement";
        Mailer::send($email, 'MadaLoca : confirmez votre adresse e-mail',
            "Bonjour {$user['name']},\n\n$intro en ouvrant ce lien (valable " . self::TTL_HOURS . " heures) :\n\n$link\n\n"
            . "Si vous n'êtes pas à l'origine de cette demande, ignorez ce message.\n");
    }

    /**
     * Cherche le jeton reçu. Retourne [ligne, null] s'il est utilisable, sinon [null, raison] :
     * 'invalide', 'utilise', 'expire', ou 'pris' (la nouvelle adresse appartient entre-temps à un autre compte).
     */
    public static function check(string $token): array
    {
        if (!preg_match('/^[0-9a-f]{64}$/', $token)) {
            return [null, 'invalide'];
        }
        $stmt = db()->prepare(
            'SELECT v.*, u.email AS current_email, u.name, u.is_active
             FROM email_verifications v JOIN users u ON u.id = v.user_id WHERE v.token_hash = ?'
        );
        $stmt->execute([hash('sha256', $token)]);
        $row = $stmt->fetch();
        if ($row === false || (int) $row['is_active'] !== 1) {
            return [null, 'invalide'];
        }
        if ($row['used_at'] !== null) {
            return [null, 'utilise'];
        }
        if ($row['expires_at'] <= gmdate('Y-m-d H:i:s')) {
            return [null, 'expire'];
        }
        // Lien d'inscription pour une adresse que le compte n'utilise plus : sans objet
        if ($row['kind'] === 'inscription' && strtolower($row['email']) !== strtolower($row['current_email'])) {
            return [null, 'invalide'];
        }
        if ($row['kind'] === 'changement') {
            $other = User::findByEmail($row['email']);
            if ($other !== null && (int) $other['id'] !== (int) $row['user_id']) {
                return [null, 'pris'];
            }
        }
        return [$row, null];
    }

    /**
     * Confirme l'adresse : pour un changement, c'est SEULEMENT ici que users.email est remplacé.
     * Retourne false si le lien a été utilisé entre-temps (double clic, deux onglets).
     */
    public static function consume(array $row): bool
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('UPDATE email_verifications SET used_at = CURRENT_TIMESTAMP WHERE id = ? AND used_at IS NULL AND expires_at > ?');
            $stmt->execute([(int) $row['id'], gmdate('Y-m-d H:i:s')]);
            if ($stmt->rowCount() !== 1) {
                $pdo->rollBack();
                return false;
            }
            $pdo->prepare('UPDATE users SET email = ?, email_verified_at = CURRENT_TIMESTAMP WHERE id = ?')
                ->execute([strtolower($row['email']), (int) $row['user_id']]);
            if ($row['kind'] === 'changement') {
                // Les liens d'inscription encore en attente visent l'ancienne adresse : on les ferme
                $pdo->prepare('UPDATE email_verifications SET used_at = CURRENT_TIMESTAMP WHERE user_id = ? AND used_at IS NULL')
                    ->execute([(int) $row['user_id']]);
            }
            $pdo->commit();
            return true;
        } catch (PDOException $e) {
            $pdo->rollBack();
            if ($e->getCode() === '23000') {
                return false; // adresse prise au même moment par un autre compte (contrainte UNIQUE)
            }
            throw $e;
        }
    }

    /** Changement d'adresse en attente de confirmation (le plus récent, encore valable), ou null. */
    public static function pendingChange(int $userId): ?array
    {
        $stmt = db()->prepare(
            "SELECT * FROM email_verifications
             WHERE user_id = ? AND kind = 'changement' AND used_at IS NULL AND expires_at > ?
             ORDER BY id DESC LIMIT 1"
        );
        $stmt->execute([$userId, gmdate('Y-m-d H:i:s')]);
        return $stmt->fetch() ?: null;
    }

    public static function cancelChange(int $userId): void
    {
        db()->prepare("UPDATE email_verifications SET used_at = CURRENT_TIMESTAMP WHERE user_id = ? AND kind = 'changement' AND used_at IS NULL")
            ->execute([$userId]);
    }
}

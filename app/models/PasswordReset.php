<?php
// Mot de passe oublié : jetons de réinitialisation et limite du nombre de demandes.
class PasswordReset
{
    // Durée de validité du lien : 30 minutes. Assez pour ouvrir sa boîte aux lettres,
    // assez court pour qu'un lien oublié dans une boîte ou un historique ne serve plus.
    public const TTL_MINUTES = 30;

    // Limites (fenêtre glissante d'une heure). Comptées pour TOUTES les adresses, même inconnues :
    // la réponse « limite atteinte » ne révèle donc pas si un compte existe.
    public const MAX_PER_EMAIL = 3;
    public const MAX_PER_IP = 10;
    public const WINDOW_MINUTES = 60;

    /** Empreinte stockée en base : SHA-256 suffit, le jeton étant aléatoire sur 256 bits (impossible à deviner). */
    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /** Nombre de minutes à attendre si la limite est atteinte pour cette adresse ou cette IP, sinon 0. */
    public static function waitMinutes(string $email, string $ip): int
    {
        $since = gmdate('Y-m-d H:i:s', time() - 60 * self::WINDOW_MINUTES);
        $wait = 0;
        foreach ([['email', $email, self::MAX_PER_EMAIL], ['ip', $ip, self::MAX_PER_IP]] as [$col, $value, $max]) {
            // $col vient de la liste ci-dessus, jamais de la requête
            $stmt = db()->prepare("SELECT created_at FROM password_reset_requests
                                   WHERE $col = ? AND created_at > ? ORDER BY created_at DESC LIMIT -1 OFFSET ?");
            $stmt->bindValue(1, $value);
            $stmt->bindValue(2, $since);
            $stmt->bindValue(3, $max - 1, PDO::PARAM_INT);
            $stmt->execute();
            $oldest = $stmt->fetchColumn(); // la plus ancienne des $max dernières demandes
            if ($oldest !== false) {
                $free = strtotime($oldest . ' UTC') + 60 * self::WINDOW_MINUTES;
                $wait = max($wait, (int) ceil(($free - time()) / 60));
            }
        }
        return $wait;
    }

    public static function recordRequest(string $email, string $ip): void
    {
        db()->prepare('INSERT INTO password_reset_requests (email, ip) VALUES (?, ?)')->execute([$email, $ip]);
    }

    /**
     * Crée un jeton pour cet utilisateur et retourne sa valeur EN CLAIR (à mettre dans le lien, nulle part ailleurs).
     * Les jetons précédents encore valides sont invalidés : seul le dernier lien reçu fonctionne.
     */
    public static function create(int $userId): string
    {
        $token = bin2hex(random_bytes(32)); // 256 bits aléatoires (générateur cryptographique)
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE password_resets SET used_at = CURRENT_TIMESTAMP WHERE user_id = ? AND used_at IS NULL')
                ->execute([$userId]);
            $pdo->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)')
                ->execute([$userId, self::hashToken($token), gmdate('Y-m-d H:i:s', time() + 60 * self::TTL_MINUTES)]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        return $token;
    }

    /**
     * Cherche le jeton reçu. Retourne [ligne, null] s'il est utilisable, sinon [null, raison]
     * avec raison = 'invalide', 'utilise' ou 'expire'.
     */
    public static function check(string $token): array
    {
        if (!preg_match('/^[0-9a-f]{64}$/', $token)) {
            return [null, 'invalide'];
        }
        $stmt = db()->prepare(
            'SELECT r.*, u.email, u.is_active FROM password_resets r JOIN users u ON u.id = r.user_id WHERE r.token_hash = ?'
        );
        $stmt->execute([self::hashToken($token)]);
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
        return [$row, null];
    }

    /**
     * Utilise le jeton : nouveau mot de passe, jeton marqué utilisé, autres jetons invalidés,
     * blocage de connexion levé. Tout ou rien (transaction). Retourne false si le jeton
     * a été utilisé entre-temps (deux onglets, double clic).
     */
    public static function consume(array $reset, string $passwordHash): bool
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            // La condition « used_at IS NULL AND expires_at > maintenant » rend l'utilisation atomique
            $stmt = $pdo->prepare(
                'UPDATE password_resets SET used_at = CURRENT_TIMESTAMP
                 WHERE id = ? AND used_at IS NULL AND expires_at > ?'
            );
            $stmt->execute([(int) $reset['id'], gmdate('Y-m-d H:i:s')]);
            if ($stmt->rowCount() !== 1) {
                $pdo->rollBack();
                return false;
            }
            $pdo->prepare('UPDATE password_resets SET used_at = CURRENT_TIMESTAMP WHERE user_id = ? AND used_at IS NULL')
                ->execute([(int) $reset['user_id']]);
            // Avoir ouvert le lien reçu prouve que l'adresse appartient à l'utilisateur : elle devient vérifiée.
            $pdo->prepare(
                'UPDATE users SET password_hash = ?, password_changed_at = CURRENT_TIMESTAMP,
                                  failed_logins = 0, locked_until = NULL,
                                  email_verified_at = COALESCE(email_verified_at, CURRENT_TIMESTAMP)
                 WHERE id = ?'
            )->execute([$passwordHash, (int) $reset['user_id']]);
            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}

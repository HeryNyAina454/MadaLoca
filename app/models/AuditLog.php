<?php
// Journal des actions sensibles (table audit_logs).
// Règle : on écrit QUI a fait QUOI, sur QUEL élément, QUAND et d'OÙ (adresse IP).
// On n'écrit JAMAIS de secret : ni mot de passe, ni jeton, ni empreinte de mot de passe.
class AuditLog
{
    public const PER_PAGE = 20;

    // Actions journalisées : code => libellé (le code est stocké, le libellé est affiché)
    public const ACTIONS = [
        'connexion_echouee'      => 'Connexion échouée',
        'compte_bloque'          => 'Compte bloqué (trop d\'échecs)',
        'connexion'              => 'Connexion réussie',
        'inscription'            => 'Inscription',
        'mdp_oubli_demande'      => 'Mot de passe oublié : demande',
        'mdp_reinitialise'       => 'Mot de passe réinitialisé',
        'mdp_modifie'            => 'Mot de passe modifié (profil)',
        'email_verifie'          => 'Adresse e-mail vérifiée',
        'email_modifie'          => 'Adresse e-mail modifiée',
        'role_modifie'           => 'Rôle modifié',
        'suppression_logique'    => 'Suppression (logique)',
        'suppression_definitive' => 'Suppression définitive',
        'restauration'           => 'Restauration (corbeille)',
        'acces_refuse'           => 'Accès refusé (403)',
    ];

    // Types d'éléments visés : code => libellé
    public const TARGETS = [
        'utilisateur' => 'Compte',
        'client'      => 'Client',
        'produit'     => 'Produit',
        'categorie'   => 'Catégorie',
        'location'    => 'Location',
    ];

    /**
     * Ajoute une ligne au journal. L'auteur est l'utilisateur connecté, sauf si $actorId est donné.
     * Une erreur d'écriture du journal ne doit pas empêcher l'action elle-même : elle va dans le journal du serveur.
     */
    public static function record(string $action, ?string $targetType = null, ?int $targetId = null,
                                  string $details = '', ?int $actorId = null): void
    {
        if (!isset(self::ACTIONS[$action])) {
            throw new InvalidArgumentException("Action de journal inconnue : $action");
        }
        if ($actorId === null && Auth::check()) {
            $actorId = (int) Auth::user()['id'];
        }
        try {
            db()->prepare(
                'INSERT INTO audit_logs (user_id, action, target_type, target_id, details, ip) VALUES (?, ?, ?, ?, ?, ?)'
            )->execute([$actorId, $action, $targetType, $targetId, self::clean($details), $_SERVER['REMOTE_ADDR'] ?? null]);
        } catch (PDOException $e) {
            error_log('[MadaLoca] Écriture du journal impossible : ' . $e->getMessage());
        }
    }

    /**
     * Dernier filet de sécurité : une longue suite hexadécimale (jeton, empreinte) ou une empreinte de mot de passe
     * ($2y$..., $argon2id$...) est masquée si elle se retrouvait par erreur dans un détail. Texte limité à 500 caractères.
     */
    public static function clean(string $details): string
    {
        $details = preg_replace('/\$(2[aby]|argon2i?d?)\$\S+/', '[masqué]', $details);
        $details = preg_replace('/\b[0-9a-f]{32,}\b/i', '[masqué]', $details);
        return mb_substr($details, 0, 500);
    }

    /** Adresse e-mail saisie à la connexion : gardée seulement si elle a la forme d'une adresse (jamais un mot de passe tapé au mauvais endroit). */
    public static function typedEmail(string $email): string
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 254 ? $email : '(saisie qui n\'est pas une adresse e-mail)';
    }

    /**
     * Recherche paginée, du plus récent au plus ancien.
     * $f : action, user (auteur OU compte visé), du, au (dates locales AAAA-MM-JJ).
     */
    public static function search(array $f, int $page): array
    {
        $where = [];
        $args = [];
        if (($f['action'] ?? '') !== '') {
            $where[] = 'a.action = :action';
            $args[':action'] = $f['action'];
        }
        if (($f['user'] ?? '') !== '') {
            // L'utilisateur peut être l'auteur de l'action, ou le compte visé (ex. connexion échouée sur son compte)
            $where[] = "(a.user_id = :user OR (a.target_type = 'utilisateur' AND a.target_id = :user))";
            $args[':user'] = (int) $f['user'];
        }
        // Les dates sont stockées en UTC : on convertit les bornes de la journée locale
        if (($f['du'] ?? '') !== '') {
            $where[] = 'a.created_at >= :du';
            $args[':du'] = self::utc($f['du'] . ' 00:00:00');
        }
        if (($f['au'] ?? '') !== '') {
            $where[] = 'a.created_at < :au';
            $args[':au'] = self::utc($f['au'] . ' 00:00:00', '+1 day');
        }
        $sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $count = db()->prepare("SELECT COUNT(*) FROM audit_logs a $sqlWhere");
        $count->execute($args);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $pages);

        $stmt = db()->prepare(
            "SELECT a.*, u.name AS user_name, u.email AS user_email, t.name AS target_user_name
             FROM audit_logs a
             LEFT JOIN users u ON u.id = a.user_id
             LEFT JOIN users t ON a.target_type = 'utilisateur' AND t.id = a.target_id
             $sqlWhere
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT :limit OFFSET :offset"
        );
        foreach ($args as $k => $v) {
            $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', self::PER_PAGE, PDO::PARAM_INT);
        $stmt->bindValue(':offset', ($page - 1) * self::PER_PAGE, PDO::PARAM_INT);
        $stmt->execute();
        return [$stmt->fetchAll(), $total, $page, $pages];
    }

    private static function utc(string $local, string $modify = ''): string
    {
        $d = new DateTime($local, new DateTimeZone(date_default_timezone_get()));
        if ($modify !== '') {
            $d->modify($modify);
        }
        return $d->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
}

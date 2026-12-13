<?php
// Préférences d'un utilisateur (langue, notifications), stockées en base : elles suivent le compte,
// pas le navigateur. Sans ligne en base, les valeurs par défaut s'appliquent.
class Preference
{
    public const LANGUAGES = ['fr' => 'Français', 'en' => 'English'];
    public const DEFAULTS = ['language' => 'fr', 'notifications' => 1];

    private static array $cache = [];

    public static function get(int $userId): array
    {
        if (!isset(self::$cache[$userId])) {
            $stmt = db()->prepare('SELECT language, notifications FROM user_preferences WHERE user_id = ?');
            $stmt->execute([$userId]);
            $row = $stmt->fetch();
            self::$cache[$userId] = $row ? ['language' => $row['language'], 'notifications' => (int) $row['notifications']] : self::DEFAULTS;
        }
        return self::$cache[$userId];
    }

    /** Enregistre (crée ou met à jour) les préférences. Les valeurs sont vérifiées par liste blanche. */
    public static function save(int $userId, string $language, bool $notifications): void
    {
        if (!isset(self::LANGUAGES[$language])) {
            throw new InvalidArgumentException('Langue inconnue');
        }
        db()->prepare(
            'INSERT INTO user_preferences (user_id, language, notifications) VALUES (?, ?, ?)
             ON CONFLICT (user_id) DO UPDATE SET language = excluded.language,
                 notifications = excluded.notifications, updated_at = CURRENT_TIMESTAMP'
        )->execute([$userId, $language, $notifications ? 1 : 0]);
        unset(self::$cache[$userId]);
    }
}

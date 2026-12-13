<?php
// Mot de passe oublié (visiteur) : demande d'un lien, puis choix d'un nouveau mot de passe.
class PasswordController
{
    // Même message que le compte existe ou non : la page ne doit pas servir à tester des adresses.
    private const SAME_MESSAGE = 'Si un compte correspond à cette adresse, un e-mail contenant un lien de réinitialisation vient d\'être envoyé. Le lien est valable %d minutes.';

    private const REASONS = [
        'invalide' => 'Ce lien de réinitialisation n\'est pas valide. Vérifiez que vous avez copié le lien complet, ou faites une nouvelle demande.',
        'utilise'  => 'Ce lien a déjà été utilisé. Un lien ne sert qu\'une seule fois : faites une nouvelle demande si besoin.',
        'expire'   => 'Ce lien a expiré (validité : %d minutes). Faites une nouvelle demande.',
    ];

    public function showForgot(): void
    {
        page('auth/forgot', ['email' => '', 'error' => null, 'crumbs' => crumbs(['Mot de passe oublié', null])], 200, 'Mot de passe oublié');
    }

    public function forgot(): void
    {
        if (!csrf_or_403()) {
            return;
        }
        $email = strtolower(trim((string) (post_data()['email'] ?? '')));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            page('auth/forgot', [
                'email' => $email, 'error' => "L'adresse e-mail n'est pas valide (exemple : nom@exemple.mg).",
                'crumbs' => crumbs(['Mot de passe oublié', null]),
            ], 422, 'Mot de passe oublié');
            return;
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? 'inconnue';
        $wait = PasswordReset::waitMinutes($email, $ip);
        if ($wait > 0) {
            // Limite appliquée de la même façon à une adresse connue ou inconnue
            page('auth/forgot', [
                'email' => $email,
                'error' => "Trop de demandes récentes. Réessayez dans $wait minute" . ($wait > 1 ? 's' : '') . '.',
                'crumbs' => crumbs(['Mot de passe oublié', null]),
            ], 429, 'Mot de passe oublié');
            return;
        }
        PasswordReset::recordRequest($email, $ip);

        $user = User::findByEmail($email);
        AuditLog::record('mdp_oubli_demande', $user ? 'utilisateur' : null, $user ? (int) $user['id'] : null,
            $user ? 'Lien envoyé' : 'Aucun compte pour l\'adresse ' . $email);
        if ($user !== null && (int) $user['is_active'] === 1) {
            $token = PasswordReset::create((int) $user['id']);
            $link = APP_URL . '/mot-de-passe/reinitialiser?jeton=' . $token;
            Mailer::send($user['email'], 'MadaLoca : réinitialisation de votre mot de passe',
                "Bonjour {$user['name']},\n\n"
                . "Une réinitialisation du mot de passe de votre compte MadaLoca a été demandée.\n"
                . "Pour choisir un nouveau mot de passe, ouvrez ce lien (valable " . PasswordReset::TTL_MINUTES . " minutes, une seule fois) :\n\n"
                . "$link\n\n"
                . "Si vous n'êtes pas à l'origine de cette demande, ignorez ce message : votre mot de passe actuel reste valable.\n");
        }

        flash('success', sprintf(self::SAME_MESSAGE, PasswordReset::TTL_MINUTES));
        Flight::redirect('/connexion', 303);
    }

    public function showReset(): void
    {
        $token = (string) (query_data()['jeton'] ?? '');
        [$reset, $reason] = PasswordReset::check($token);
        $this->noReferrer();
        if ($reset === null) {
            $this->refused($reason);
            return;
        }
        page('auth/reset', ['token' => $token, 'errors' => [], 'crumbs' => crumbs(['Nouveau mot de passe', null])], 200, 'Nouveau mot de passe');
    }

    public function reset(): void
    {
        $this->noReferrer();
        if (!csrf_or_403()) {
            return;
        }
        $data = post_data();
        $token = (string) ($data['jeton'] ?? '');
        [$reset, $reason] = PasswordReset::check($token);
        if ($reset === null) {
            $this->refused($reason);
            return;
        }

        $new = (string) ($data['password'] ?? '');
        $errors = User::newPasswordErrors($new, (string) ($data['password_confirm'] ?? ''));
        if ($errors !== []) {
            // Le jeton n'est PAS consommé : une faute de frappe ne doit pas obliger à refaire une demande
            page('auth/reset', ['token' => $token, 'errors' => $errors, 'crumbs' => crumbs(['Nouveau mot de passe', null])], 422, 'Nouveau mot de passe');
            return;
        }

        if (!PasswordReset::consume($reset, Auth::hash($new))) {
            $this->refused('utilise');
            return;
        }
        AuditLog::record('mdp_reinitialise', 'utilisateur', (int) $reset['user_id'], 'Par le lien reçu par e-mail', (int) $reset['user_id']);
        flash('success', 'Succès : votre mot de passe a été changé. Vous pouvez vous connecter avec le nouveau.');
        Flight::redirect('/connexion', 303);
    }

    /** Lien refusé : message clair, code 410 (lien expiré ou utilisé) ou 400 (lien invalide). */
    private function refused(string $reason): void
    {
        page('error', [
            'heading' => 'Lien de réinitialisation refusé',
            'message' => sprintf(self::REASONS[$reason], PasswordReset::TTL_MINUTES),
            'link'    => ['/mot-de-passe/oublie', 'Faire une nouvelle demande'],
        ], $reason === 'invalide' ? 400 : 410, 'Lien refusé');
    }

    /** Le jeton est dans l'adresse : on interdit au navigateur de la transmettre à un autre site (en-tête Referer). */
    private function noReferrer(): void
    {
        header('Referrer-Policy: no-referrer');
    }
}

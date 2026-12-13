<?php
// Vérification de l'adresse e-mail : page d'attente, renvoi du lien, confirmation.
class VerificationController
{
    private const REASONS = [
        'invalide' => 'Ce lien de confirmation n\'est pas valide (lien incomplet, ou remplacé par un lien plus récent).',
        'utilise'  => 'Ce lien a déjà été utilisé ou a été remplacé par un lien plus récent.',
        'expire'   => 'Ce lien a expiré (validité : %d heures). Demandez un nouveau lien.',
        'pris'     => 'Cette adresse e-mail est désormais utilisée par un autre compte : le changement est impossible.',
    ];

    /** Page affichée à un compte non vérifié qui tente d'accéder à une page de travail. */
    public function notice(): void
    {
        $user = Auth::user();
        if ($user['email_verified_at'] !== null) {
            flash('success', 'Succès : votre adresse e-mail est déjà vérifiée.');
            Flight::redirect('/', 303);
            return;
        }
        page('auth/verify-notice', [
            'user'   => $user,
            'wait'   => EmailVerification::waitSeconds((int) $user['id'], 'inscription'),
            'crumbs' => crumbs(['Vérification de l\'adresse e-mail', null]),
        ], 200, 'Vérification de l\'adresse e-mail');
    }

    public function resend(): void
    {
        if (!csrf_or_403()) {
            return;
        }
        $user = Auth::user();
        if ($user['email_verified_at'] !== null) {
            Flight::redirect('/', 303);
            return;
        }
        $wait = EmailVerification::waitSeconds((int) $user['id'], 'inscription');
        if ($wait > 0) {
            flash('error', 'Erreur : un lien vient déjà d\'être envoyé. Patientez ' . self::delay($wait) . ' avant d\'en demander un autre.');
        } else {
            EmailVerification::send($user, 'inscription', $user['email']);
            flash('success', 'Succès : un nouveau lien a été envoyé à ' . $user['email'] . '. Les liens précédents ne fonctionnent plus.');
        }
        Flight::redirect('/verification-email', 303);
    }

    /**
     * GET : on affiche seulement un bouton. Certaines messageries ouvrent automatiquement les liens
     * des e-mails pour les analyser : la confirmation ne doit donc pas se faire sur un simple GET.
     */
    public function showConfirm(): void
    {
        header('Referrer-Policy: no-referrer');
        $token = (string) (query_data()['jeton'] ?? '');
        [$row, $reason] = EmailVerification::check($token);
        if ($row === null) {
            $this->refused($reason);
            return;
        }
        page('auth/verify-confirm', ['token' => $token, 'row' => $row, 'crumbs' => crumbs(['Confirmer l\'adresse e-mail', null])],
            200, 'Confirmer l\'adresse e-mail');
    }

    public function confirm(): void
    {
        header('Referrer-Policy: no-referrer');
        if (!csrf_or_403()) {
            return;
        }
        [$row, $reason] = EmailVerification::check((string) (post_data()['jeton'] ?? ''));
        if ($row === null) {
            $this->refused($reason);
            return;
        }
        if (!EmailVerification::consume($row)) {
            $this->refused('utilise');
            return;
        }
        if ($row['kind'] === 'changement') {
            AuditLog::record('email_modifie', 'utilisateur', (int) $row['user_id'],
                $row['current_email'] . ' → ' . $row['email'], (int) $row['user_id']);
            // L'ancienne adresse est prévenue : si ce n'était pas le titulaire du compte, il le saura
            Mailer::send($row['current_email'], 'MadaLoca : adresse e-mail modifiée',
                "Bonjour {$row['name']},\n\nL'adresse e-mail de votre compte MadaLoca est désormais {$row['email']}.\n"
                . "Si vous n'êtes pas à l'origine de ce changement, contactez immédiatement l'administrateur.\n");
            flash('success', 'Succès : votre adresse e-mail est maintenant ' . $row['email'] . '. Utilisez-la pour vous connecter.');
        } else {
            AuditLog::record('email_verifie', 'utilisateur', (int) $row['user_id'], $row['email'], (int) $row['user_id']);
            flash('success', 'Succès : votre adresse e-mail est confirmée. Toutes les fonctions de votre compte sont disponibles.');
        }
        Flight::redirect(Auth::check() ? '/profil' : '/connexion', 303);
    }

    private function refused(string $reason): void
    {
        page('error', [
            'heading' => 'Lien de confirmation refusé',
            'message' => sprintf(self::REASONS[$reason], EmailVerification::TTL_HOURS),
            'link'    => Auth::check() ? ['/profil', 'Aller à mon profil'] : null,
        ], $reason === 'invalide' ? 400 : ($reason === 'pris' ? 409 : 410), 'Lien refusé');
    }

    public static function delay(int $seconds): string
    {
        return $seconds >= 120 ? ceil($seconds / 60) . ' minutes' : $seconds . ' secondes';
    }
}

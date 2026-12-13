<?php
// Profil de l'utilisateur connecté : nom, e-mail et mot de passe. Jamais le rôle.
class ProfileController
{
    // Champs qui ne doivent jamais arriver dans une requête de profil
    private const FORBIDDEN_FIELDS = ['role', 'is_active', 'failed_logins', 'locked_until', 'id', 'password_hash',
                                      'email_verified_at', 'password_changed_at'];

    public function show(): void
    {
        $user = Auth::user();
        $this->render(['name' => $user['name'], 'email' => $user['email']], [], []);
    }

    public function update(): void
    {
        if (!csrf_or_403()) {
            return;
        }
        $user = Auth::user();
        $data = post_data();
        $this->reportForbidden($data, $user);

        [$values, $errors] = User::validateProfile($data, $user);
        $newEmail = $values['email'] !== strtolower($user['email']) ? $values['email'] : null;
        if ($errors === [] && $newEmail !== null) {
            $wait = EmailVerification::waitSeconds((int) $user['id'], 'changement');
            if ($wait > 0) {
                $errors['email'] = 'Un lien de confirmation vient déjà d\'être envoyé. Patientez '
                    . VerificationController::delay($wait) . ' avant de refaire une demande.';
            }
        }
        if ($errors === []) {
            // Le nom change tout de suite. L'adresse e-mail, elle, ne change qu'après confirmation :
            // l'ancienne reste l'identifiant de connexion jusqu'au clic sur le lien envoyé à la nouvelle.
            User::updateProfile((int) $user['id'], ['name' => $values['name'], 'email' => $user['email']]);
            if ($newEmail !== null) {
                EmailVerification::send($user, 'changement', $newEmail);
                Mailer::send($user['email'], 'MadaLoca : demande de changement d\'adresse e-mail',
                    "Bonjour {$values['name']},\n\nUn changement d'adresse e-mail a été demandé pour votre compte MadaLoca"
                    . " (nouvelle adresse : $newEmail).\nVotre adresse actuelle reste utilisée tant que la nouvelle n'est pas confirmée.\n"
                    . "Si vous n'êtes pas à l'origine de cette demande, changez votre mot de passe.\n");
                flash('success', 'Succès : un lien de confirmation a été envoyé à ' . $newEmail
                    . '. Votre adresse actuelle reste utilisée jusqu\'à la confirmation.');
            } else {
                flash('success', 'Succès : votre profil a été mis à jour.');
            }
            Flight::redirect('/profil', 303);
            return;
        }
        $this->render($values, $errors, [], 422);
    }

    public function password(): void
    {
        if (!csrf_or_403()) {
            return;
        }
        $user = Auth::user();
        $data = post_data();
        $this->reportForbidden($data, $user);

        [$new, $errors] = User::validatePasswordChange($data, $user);
        if ($errors !== []) {
            $this->render(['name' => $user['name'], 'email' => $user['email']], [], $errors, 422);
            return;
        }
        User::changePassword((int) $user['id'], Auth::hash($new));
        AuditLog::record('mdp_modifie', 'utilisateur', (int) $user['id']);
        session_regenerate_id(true); // nouvel identifiant de session après un changement sensible
        // Les AUTRES sessions de ce compte (autre navigateur, autre poste) sont fermées par Auth::user() ;
        // celle-ci reste ouverte : elle retient la nouvelle date de changement.
        $_SESSION['password_changed_at'] = User::find((int) $user['id'])['password_changed_at'] ?? '';
        flash('success', 'Succès : votre mot de passe a été changé.');
        Flight::redirect('/profil', 303);
    }

    /** Préférences du compte : langue et notifications, enregistrées en base. */
    public function preferences(): void
    {
        if (!csrf_or_403()) {
            return;
        }
        $data = post_data();
        $language = (string) ($data['language'] ?? '');
        if (!isset(Preference::LANGUAGES[$language])) {
            flash('error', t('Erreur : langue inconnue.'));
            Flight::redirect('/profil', 303);
            return;
        }
        Preference::save((int) Auth::user()['id'], $language, ($data['notifications'] ?? '') === '1');
        flash('success', t('Succès : vos préférences sont enregistrées. Elles s\'appliquent sur tous vos navigateurs.', [], $language));
        Flight::redirect('/profil', 303);
    }

    /**
     * Changement rapide de langue (pied de page) : enregistré dans les préférences si l'on est connecté,
     * sinon dans la session du visiteur. Retour à la page d'origine (adresse interne seulement).
     */
    public function language(): void
    {
        if (!csrf_or_403()) {
            return;
        }
        $data = post_data();
        $language = (string) ($data['language'] ?? '');
        if (isset(Preference::LANGUAGES[$language])) {
            $user = Auth::user();
            if ($user !== null) {
                $p = Preference::get((int) $user['id']);
                Preference::save((int) $user['id'], $language, (bool) $p['notifications']);
            } else {
                $_SESSION['lang'] = $language;
            }
        }
        $back = (string) ($data['back'] ?? '/');
        Flight::redirect(preg_match('#^/(?![/\\\\])#', $back) ? $back : '/', 303);
    }

    /** Annule un changement d'adresse en attente : le lien envoyé à la nouvelle adresse ne fonctionne plus. */
    public function cancelEmailChange(): void
    {
        if (!csrf_or_403()) {
            return;
        }
        EmailVerification::cancelChange((int) Auth::user()['id']);
        flash('success', 'Succès : le changement d\'adresse e-mail a été annulé.');
        Flight::redirect('/profil', 303);
    }

    /**
     * Un champ interdit (ex. « role ») ne peut venir que d'une requête fabriquée : il n'existe pas dans le formulaire.
     * Il est ignoré (les requêtes SQL n'utilisent que le nom, l'e-mail et le mot de passe) et noté dans le journal du serveur.
     */
    private function reportForbidden(array $data, array $user): void
    {
        $sent = array_intersect(array_keys($data), self::FORBIDDEN_FIELDS);
        if ($sent !== []) {
            error_log(sprintf('[MadaLoca] Profil : champ(s) interdit(s) ignoré(s) %s envoyé(s) par l\'utilisateur %d',
                implode(', ', $sent), $user['id']));
        }
    }

    private function render(array $values, array $profileErrors, array $passwordErrors, int $status = 200): void
    {
        page('profile/index', [
            'crumbs'         => crumbs(['Mon profil', null]),
            'user'           => Auth::user(),
            'values'         => $values,
            'errors'         => $profileErrors,
            'passwordErrors' => $passwordErrors,
            'pending'        => EmailVerification::pendingChange((int) Auth::user()['id']),
            'prefs'          => Preference::get((int) Auth::user()['id']),
        ], $status, 'Mon profil');
    }
}

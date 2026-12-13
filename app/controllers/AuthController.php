<?php
class AuthController
{
    private const GENERIC_LOGIN_ERROR = 'Identifiants invalides, ou trop de tentatives récentes. Vérifiez votre saisie ou réessayez plus tard.';

    public function showRegister(): void
    {
        if (Auth::check()) {
            Flight::redirect('/', 303);
            return;
        }
        page('auth/register', ['values' => ['name' => '', 'email' => ''], 'errors' => []], 200, 'Inscription');
    }

    public function register(): void
    {
        if (!$this->checkCsrf()) {
            return;
        }
        [$values, $password, $errors] = User::validateRegistration(Flight::request()->data->getData());

        if ($errors === []) {
            try {
                $id = User::create($values['name'], $values['email'], Auth::hash($password));
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') {
                    throw $e;
                }
                $errors['email'] = 'Un compte existe déjà avec cette adresse e-mail.';
            }
            if ($errors === []) {
                AuditLog::record('inscription', 'utilisateur', $id, 'Adresse : ' . $values['email'], $id);
                EmailVerification::send(User::find($id), 'inscription', $values['email']);
                flash('success', 'Succès : votre compte a été créé. Un lien de confirmation a été envoyé à '
                    . $values['email'] . ' : ouvrez-le pour accéder à toutes les fonctions.');
                Flight::redirect('/connexion', 303);
                return;
            }
        }
        // Le mot de passe n'est jamais renvoyé dans la page
        page('auth/register', ['values' => $values, 'errors' => $errors], 422, 'Inscription');
    }

    public function showLogin(): void
    {
        if (Auth::check()) {
            Flight::redirect('/', 303);
            return;
        }
        page('auth/login', ['email' => '', 'error' => null], 200, 'Connexion');
    }

    public function login(): void
    {
        if (!$this->checkCsrf()) {
            return;
        }
        $data = Flight::request()->data->getData();
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $password = (string) ($data['password'] ?? '');

        $user = $email !== '' ? User::findByEmail($email) : null;

        // Un blocage arrivé à échéance repart de zéro
        if ($user !== null && $user['locked_until'] !== null && !User::isLocked($user)) {
            User::resetFailures((int) $user['id']);
            $user['failed_logins'] = 0;
            $user['locked_until'] = null;
        }

        // Le calcul de hachage est fait dans tous les cas, pour que la durée de la réponse
        // ne révèle pas si l'adresse existe.
        if ($user !== null) {
            $passwordOk = password_verify($password, $user['password_hash']);
        } else {
            password_hash($password, Auth::algo());
            $passwordOk = false;
        }

        $allowed = $user !== null && $passwordOk && (int) $user['is_active'] === 1 && !User::isLocked($user);

        if (!$allowed) {
            if ($user !== null && !$passwordOk && !User::isLocked($user)) {
                User::registerFailure((int) $user['id']);
            }
            $this->logFailure($email, $user, $passwordOk);
            // Même message, même code HTTP dans tous les cas d'échec
            page('auth/login', ['email' => $email, 'error' => self::GENERIC_LOGIN_ERROR], 401, 'Connexion');
            return;
        }

        User::resetFailures((int) $user['id']);
        AuditLog::record('connexion', 'utilisateur', (int) $user['id'], '', (int) $user['id']);
        if (password_needs_rehash($user['password_hash'], Auth::algo())) {
            User::updatePasswordHash((int) $user['id'], Auth::hash($password));
        }

        $intended = $_SESSION['intended'] ?? null;
        Auth::login($user);
        flash('success', 'Succès : vous êtes connecté.');

        // On ne redirige que vers une adresse interne du site (pas de « //site-externe »)
        $target = (is_string($intended) && preg_match('#^/(?![/\\\\])#', $intended)) ? $intended : '/clients';
        Flight::redirect($target, 303);
    }

    public function logout(): void
    {
        if (!$this->checkCsrf()) {
            return;
        }
        Auth::logout();
        flash('success', 'Succès : vous êtes déconnecté.');
        Flight::redirect('/connexion', 303);
    }

    /** Connexion échouée : la raison réelle est notée dans le journal (lu par l'administrateur), jamais affichée. */
    private function logFailure(string $email, ?array $user, bool $passwordOk): void
    {
        if ($user === null) {
            AuditLog::record('connexion_echouee', null, null, 'Compte inconnu ; adresse saisie : ' . AuditLog::typedEmail($email));
            return;
        }
        $id = (int) $user['id'];
        $reason = match (true) {
            User::isLocked($user)            => 'compte bloqué',
            (int) $user['is_active'] !== 1   => 'compte désactivé',
            default                          => 'mot de passe incorrect',
        };
        AuditLog::record('connexion_echouee', 'utilisateur', $id, "Raison : $reason");
        // Le blocage vient-il d'être déclenché par cet échec ?
        if (!$passwordOk && !User::isLocked($user)) {
            $now = User::find($id);
            if ($now !== null && User::isLocked($now)) {
                AuditLog::record('compte_bloque', 'utilisateur', $id,
                    User::MAX_FAILED_LOGINS . ' échecs consécutifs : bloqué ' . User::LOCK_MINUTES . ' minutes');
            }
        }
    }

    private function checkCsrf(): bool
    {
        if (csrf_valid()) {
            return true;
        }
        page('error', [
            'heading' => 'Erreur 403 : formulaire expiré',
            'message' => 'Votre session a expiré ou le formulaire est invalide. Retournez à la page précédente et réessayez.',
        ], 403, 'Formulaire expiré');
        return false;
    }
}

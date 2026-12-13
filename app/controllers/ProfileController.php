<?php
// Profil de l'utilisateur connecté : nom, e-mail et mot de passe. Jamais le rôle.
class ProfileController
{
    // Champs qui ne doivent jamais arriver dans une requête de profil
    private const FORBIDDEN_FIELDS = ['role', 'is_active', 'failed_logins', 'locked_until', 'id', 'password_hash'];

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
        if ($errors === []) {
            try {
                User::updateProfile((int) $user['id'], $values); // nom et e-mail seulement
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') {
                    throw $e;
                }
                $errors['email'] = 'Un compte existe déjà avec cette adresse e-mail.';
            }
            if ($errors === []) {
                flash('success', 'Succès : votre profil a été mis à jour.');
                Flight::redirect('/profil', 303);
                return;
            }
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
        session_regenerate_id(true); // nouvel identifiant de session après un changement sensible
        // Les AUTRES sessions de ce compte (autre navigateur, autre poste) sont fermées par Auth::user() ;
        // celle-ci reste ouverte : elle retient la nouvelle date de changement.
        $_SESSION['password_changed_at'] = User::find((int) $user['id'])['password_changed_at'] ?? '';
        flash('success', 'Succès : votre mot de passe a été changé.');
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
        ], $status, 'Mon profil');
    }
}

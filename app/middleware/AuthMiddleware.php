<?php
// Middleware Flight : vérifie, côté serveur et à chaque requête, la connexion et le rôle.
// Le rôle vient de la base de données (via la session), jamais d'une donnée envoyée par le navigateur.
class AuthMiddleware
{
    /** @param string[] $roles rôles autorisés ; refus par défaut si le rôle n'est pas dans la liste */
    public function __construct(private array $roles = [])
    {
    }

    public function before(array $params): void
    {
        $user = Auth::user();
        if ($user === null) {
            throw new AuthRequired();
        }
        if (!in_array($user['role'], $this->roles, true)) {
            throw new AccessDenied();
        }
    }
}

# Niveau 3, partie 1 : sécurité du compte et traçabilité

Ce document explique les choix techniques. Il sert de base pour remplir la fiche d'avancement
(`Avancement_binome_niveau3_partie1.md`) et la note de recherche.

## 1. Mot de passe oublié

### Parcours

1. Lien « Mot de passe oublié ? » sur la page de connexion → `GET /mot-de-passe/oublie`.
2. L'utilisateur saisit son adresse → `POST /mot-de-passe/oublie`.
   - La réponse est **toujours la même** (« Si un compte correspond à cette adresse, un e-mail… »),
     que le compte existe ou non.
   - Si le compte existe et est actif : un jeton est créé et un lien est envoyé par e-mail.
3. Le lien `GET /mot-de-passe/reinitialiser?jeton=…` affiche le formulaire du nouveau mot de passe.
4. `POST /mot-de-passe/reinitialiser` : le mot de passe est changé, le jeton est consommé.

### Choix

| Question | Choix | Raison |
|---|---|---|
| Jeton | `bin2hex(random_bytes(32))` : 256 bits aléatoires | `random_bytes` utilise le générateur cryptographique du système ; 256 bits sont impossibles à deviner par essais successifs. |
| Stockage | **Empreinte SHA-256** dans `password_resets.token_hash`, jamais le jeton en clair | Si la base fuit, les jetons ne sont pas utilisables. SHA-256 (rapide) suffit car le jeton est long et aléatoire ; un hachage lent (bcrypt, Argon2) n'est utile que pour un secret choisi par un humain. |
| Durée de validité | **30 minutes** (`PasswordReset::TTL_MINUTES`) | Assez pour ouvrir sa boîte aux lettres ; assez court pour qu'un lien oublié dans une boîte piratée ou un historique ne serve plus. |
| Usage unique | Colonne `used_at`, mise à jour par une requête `UPDATE … WHERE used_at IS NULL AND expires_at > maintenant` | La condition dans la requête rend l'opération atomique : deux envois simultanés du même lien ne peuvent pas réussir tous les deux. |
| Nouvelle demande | Les jetons précédents non utilisés sont invalidés | Seul le dernier lien reçu fonctionne. |
| Faute de frappe | Le jeton n'est consommé **qu'après** la validation du nouveau mot de passe | Un mot de passe trop court ne doit pas obliger à refaire une demande. |
| Limite | 3 demandes par adresse et 10 par adresse IP sur une heure glissante (table `password_reset_requests`) | Empêche d'inonder une boîte aux lettres ou de faire envoyer des milliers d'e-mails. Les demandes sont comptées **même pour une adresse inconnue** : le refus (code 429) ne révèle donc pas si le compte existe. |
| Adresse du lien | Fixée par `APP_URL` (`app/config/app.php`), jamais lue dans l'en-tête `Host` | Sinon un attaquant pourrait faire envoyer à la victime un lien vers son propre site (empoisonnement du lien). |
| Fuite par l'en-tête `Referer` | `Referrer-Policy: no-referrer` sur les pages du lien | Le jeton est dans l'adresse : il ne doit pas être transmis à un autre site. |
| Après la réinitialisation | `password_changed_at` mis à jour, blocage de connexion levé | Toutes les sessions ouvertes avec l'ancien mot de passe sont fermées (voir `Auth::user`). |
| Envoi des e-mails | **Simulé** : un fichier texte par message dans `storage/mails/` | Pas de serveur SMTP à configurer pour la démonstration. `php tools/dernier-mail.php` affiche le dernier message. `MAIL_MODE=mail` utilise la fonction `mail()` de PHP. |

### Codes HTTP

| Cas | Code |
|---|---|
| Demande acceptée (adresse connue ou inconnue) | 303 vers `/connexion` avec le même message |
| Adresse mal formée | 422 |
| Limite atteinte | 429 |
| Lien inventé ou tronqué | 400 |
| Lien expiré ou déjà utilisé | 410 (Gone) |

### Points ouverts

- La réponse d'une adresse connue prend un peu plus de temps (écriture du jeton et du fichier d'e-mail).
  La recommandation OWASP est d'envoyer l'e-mail en tâche de fond pour que la durée soit identique ;
  ce n'est pas fait ici (pas de file d'attente dans le projet).
- La limite par adresse IP compte toutes les personnes derrière la même box ou le même proxy.

### Sources

- OWASP, *Forgot Password Cheat Sheet* : https://cheatsheetseries.owasp.org/cheatsheets/Forgot_Password_Cheat_Sheet.html
- OWASP, *Authentication Cheat Sheet* (message identique pour un compte existant ou non) : https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html
- PHP, `random_bytes` : https://www.php.net/manual/fr/function.random-bytes.php

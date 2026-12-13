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

## 2. Vérification de l'adresse e-mail

### Parcours

- **Inscription** : le compte est créé avec `users.email_verified_at = NULL` et un lien est envoyé.
- **Lien** `GET /verification-email/confirmer?jeton=…` : affiche un bouton ; c'est le `POST` qui confirme.
  Certaines messageries ouvrent les liens des e-mails pour les analyser : un simple `GET` ne doit rien modifier.
- **Renvoi** : `/verification-email` (bouton « Renvoyer le lien »). Au plus un lien toutes les 2 minutes et 5 par heure.
  Un nouveau lien invalide les précédents.
- **Changement d'adresse** (profil, mot de passe actuel obligatoire) : un lien est envoyé à la **nouvelle** adresse,
  l'ancienne est prévenue. `users.email` n'est remplacé qu'au clic sur le lien : l'ancienne adresse reste
  l'identifiant de connexion jusque-là. Le changement en attente peut être annulé depuis le profil.

### Règle d'accès avant vérification

| Fonction | Adresse non vérifiée |
|---|---|
| Connexion, déconnexion | autorisée |
| Profil (nom, adresse, mot de passe) | autorisé : on doit pouvoir corriger une adresse mal saisie |
| Renvoi du lien | autorisé |
| Clients, véhicules, catégories, locations, tableau de bord, administration | **bloqué** (redirection vers `/verification-email`) |

Justification : l'inscription est libre et donne le rôle `utilisateur`, qui consulte des données personnelles de
clients (téléphone, numéro de permis). Exiger une adresse vérifiée garantit qu'on sait joindre le titulaire du
compte et que le mot de passe oublié fonctionnera pour lui. Le contrôle est fait côté serveur, dans
`AuthMiddleware` (paramètre `$verified`), pour toutes les routes de travail.

Les comptes de démonstration ont une adresse déjà vérifiée (`seed.sql`). Une réinitialisation de mot de passe
réussie vérifie aussi l'adresse (le lien a été reçu à cette adresse).

### Choix

| Question | Choix | Raison |
|---|---|---|
| Durée du lien | 24 heures (`EmailVerification::TTL_HOURS`) | On ne lit pas toujours ses e-mails dans l'heure ; le lien confirme une adresse mais ne donne pas accès au compte. |
| Stockage | Empreinte SHA-256, comme pour les mots de passe oubliés | Même raison : une fuite de la base ne donne aucun lien utilisable. |
| Adresse prise entre-temps | Refus (409) au moment de la confirmation, contrainte `UNIQUE` en dernier filet | Deux comptes ne peuvent pas partager une adresse. |

### Sources

- OWASP, *Authentication Cheat Sheet* (identifiants et adresses e-mail) : https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html

## 3. Journal des actions sensibles

Table `audit_logs` : auteur (`user_id`, vide pour un visiteur), action, élément visé (`target_type`, `target_id`),
détails lisibles, adresse IP, date (UTC). L'application **ajoute** des lignes mais n'en modifie ni n'en efface jamais.

Écran `/admin/journal` (administrateur seulement, 403 pour les autres rôles) : 20 lignes par page, filtres par action,
par utilisateur (auteur **ou** compte visé, pour retrouver les connexions échouées sur un compte) et par période.

Écran `/admin/utilisateurs` (administrateur seulement) : liste des comptes et **changement de rôle**. Un administrateur
ne peut pas changer son propre rôle (il ne peut donc pas retirer le dernier administrateur par erreur).

### Actions journalisées

| Action | Raison de la journaliser |
|---|---|
| Connexion échouée | Repérer une attaque par essais de mots de passe (beaucoup d'échecs sur un compte, ou sur beaucoup de comptes depuis une même IP). La vraie raison (compte inconnu, mot de passe faux, compte bloqué) est notée ici alors que l'écran affiche un message unique. |
| Compte bloqué | Savoir quand le blocage automatique s'est déclenché et pour quel compte. |
| Connexion réussie | Une connexion réussie juste après de nombreux échecs indique un mot de passe probablement deviné. |
| Inscription | Savoir quand et d'où un compte a été créé. |
| Mot de passe oublié : demande | Repérer les demandes en série visant un compte ou des adresses inconnues. |
| Mot de passe réinitialisé, modifié | Changement d'un moyen d'accès au compte : à pouvoir vérifier en cas de piratage. |
| Adresse e-mail vérifiée, modifiée (ancienne → nouvelle) | L'adresse sert à récupérer le compte : la changer est une prise de contrôle possible. |
| Rôle modifié (ancien → nouveau) | Un changement de droits doit toujours pouvoir être attribué à quelqu'un. |
| Suppression logique et définitive | Retrouver qui a supprimé quoi (une suppression définitive ne peut pas être annulée : le journal garde le libellé de l'élément). |
| Accès refusé (403) | Une suite de refus indique quelqu'un qui teste des adresses ou des actions interdites. |

### Ce qui n'est jamais écrit

- Ni mot de passe (même faux), ni jeton, ni empreinte de mot de passe.
- À une connexion échouée, l'adresse saisie n'est gardée **que si elle a la forme d'une adresse e-mail** : un mot de passe
  tapé par erreur dans le champ e-mail n'est donc pas recopié.
- `AuditLog::clean()` masque en dernier recours toute longue suite hexadécimale (jeton) et toute empreinte `$2y$` ou `$argon2id$`.

### Points ouverts

- Le journal grossit sans limite : il faudrait une durée de conservation (par exemple 1 an) et un archivage.
- L'adresse IP est celle vue par PHP : derrière un proxy, ce serait celle du proxy.

### Sources

- OWASP, *Logging Cheat Sheet* (quoi journaliser, données à exclure) : https://cheatsheetseries.owasp.org/cheatsheets/Logging_Cheat_Sheet.html
- OWASP Top 10 2021, A09 *Security Logging and Monitoring Failures* : https://owasp.org/Top10/A09_2021-Security_Logging_and_Monitoring_Failures/

## 4. Historique des changements de statut des locations

Table `order_status_history` : location, ancien statut (vide à la création), nouveau statut, auteur du changement, date.

- **Enregistrement automatique** : `Order::create` écrit la ligne « création → brouillon » et `Order::changeStatus`
  écrit une ligne à chaque changement, **dans la même transaction** que la mise à jour de `orders.status`.
  Il est donc impossible d'avoir un changement sans sa trace, ou une trace sans changement.
- **Affichage** : section « Historique des statuts » dans le détail d'une location, du plus ancien au plus récent,
  avec l'auteur de chaque changement (une seule requête avec jointure : pas de problème N+1).
- Les locations de démonstration ont un historique reconstitué dans `seed.sql` (et dans `tools/generer-volume.php`).
- Une suppression définitive efface l'historique avec la location ; la suppression elle-même reste au journal.

### Transitions autorisées (contrôlées côté serveur : `Order::TRANSITIONS` et `Order::canChangeStatus`)

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| Brouillon | Réservée | employé qui a saisi la location, gestionnaire, administrateur |
| Brouillon | Annulée | gestionnaire, administrateur |
| Réservée | En cours (véhicule remis) | employé qui a saisi la location, gestionnaire, administrateur |
| Réservée | Annulée | gestionnaire, administrateur |
| En cours | Rendue (véhicule revenu) | employé qui a saisi la location, gestionnaire, administrateur |
| Rendue | aucun (location terminée) | — |
| Annulée | aucun | — |

Une transition absente du tableau (par exemple Réservée → Rendue) est refusée avec un message ; une transition prévue
mais interdite au rôle (annulation par un utilisateur, location d'un autre employé) est refusée avec une page 403.
Le passage à « Réservée » vérifie aussi que les véhicules et options sont encore libres sur la période.

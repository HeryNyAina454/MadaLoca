# MadaLoca

## Membres
- ANDRIAFENOMANANA Hery Ny Aina ETU004156
- RATOVONDRAINY Davida Mamorisoa ETU003944

## Règles de travail

- La branche `main` contient uniquement du code qui fonctionne.
- Une branche par fonctionnalité et venant de la branche `dev`.
- Fusion dans `main` seulement après test.
- Messages de commit doit être court mais précis.
- Toujours faire un `git pull` avant de commencer à travailler, et faire un `git push` à chaque travail fini dans une branche.

## Comment installer et lancer le projet??
- Vérifier les dépendances:
  - Sur linux: `php -v`, `composer --version`, `php -m | grep -i sqlite`. Si les dépendances ne sont pas encore installés: `sudo apt install php-cli php-sqlite3 php-mbstring php-xml php-curl unzip curl` et `sudo apt install composer`
  - Sur windows: - Vérifier les dépendances : `php -v`, `composer --version`, `php -m | findstr /i sqlite`. Si les dépendances ne sont pas encore installées, installer PHP et ses extensions nécessaires depuis le fichier `php.ini` (activer `extension=pdo_sqlite`, `extension=sqlite3`, `extension=mbstring`, `extension=curl` et `extension=xml`), puis installer Composer depuis son installateur officiel. Vérifier également que PHP et Composer sont ajoutés à la variable d'environnement `PATH`.

- Cloner le dépôt git localement: git clone https://github.com/HeryNyAina454/MadaLoca.git
- Ouvrir un terminal à la racine du projet
- Installer les dépendances: `composer install`
- Créer la base de données: `php database/init.php`
- Lancer le serveur: `php -S localhost:8000 -t public`
- Ouvrir le lien http://localhost:8000/

## Comptes de démonstration

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Administrateur | `admin@madaloca.test` | `admin123` |
| Gestionnaire | `gerant@madaloca.test` | `gerant123` |
| Utilisateur (employé) | `employe@madaloca.test` | `employe123` |

## Envoi des e-mails (simulé)

L'application n'envoie pas de vrai e-mail : chaque message est écrit dans un fichier texte du dossier
`storage/mails/` (ce dossier n'est pas versionné). Pour lire le dernier message reçu (par exemple le lien
de réinitialisation) :

```
php tools/dernier-mail.php        # le dernier e-mail
php tools/dernier-mail.php 3      # les trois derniers
```

Les liens des e-mails commencent par `http://localhost:8000`. Pour une autre adresse :
`APP_URL=http://localhost:8080 php -S localhost:8080 -t public`.

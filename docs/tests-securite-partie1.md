# Tests de sécurité : niveau 3, partie 1

Tous les tests ci-dessous sont automatisés dans `tests/securite_partie1.php` : ils envoient de vraies requêtes HTTP
à l'application, comme un navigateur (cookies de session, jeton CSRF), et lisent la base pour vérifier le résultat.

```
php database/init.php                # base neuve (obligatoire avant chaque lancement)
php -S localhost:8000 -t public      # terminal 1
php tests/securite_partie1.php       # terminal 2
```

Le script affiche `[OK ]` ou `[ÉCHEC]` pour chaque test et se termine par le nombre de tests réussis
(code de sortie 0 si tout passe).

## Tests demandés par la fiche

| Test | Résultat attendu | Comment le script le vérifie |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | la date d'expiration est avancée dans la base, puis le lien est ouvert : code 410 et « Ce lien a expiré » |
| Jeton de réinitialisation déjà utilisé | Refusé | le même lien est rouvert, puis renvoyé directement en POST après usage : code 410 les deux fois |
| Demande pour une adresse inconnue | Même message que pour une adresse connue | le code HTTP et le message affiché sont comparés pour une adresse connue et une inconnue |
| Plusieurs demandes rapprochées | Limite appliquée | 4 demandes pour la même adresse : les 3 premières passent (303), la 4e est refusée (429) |
| Accès au journal sans être administrateur | Refus (403) | `/admin/journal` avec un compte utilisateur et avec un compte gestionnaire : 403 |
| Changement de statut non autorisé | Refus | un utilisateur tente d'annuler une location (réservé au gestionnaire) : 403, statut inchangé |

## Autres tests réalisés

- Jeton stocké haché (SHA-256), jamais en clair dans la base ; jeton inventé refusé (400).
- Session ouverte avec l'ancien mot de passe fermée après la réinitialisation.
- Adresse non vérifiée : clients et nouvelle location bloqués, profil accessible ; renvoi du lien limité (2 minutes) ;
  l'ancien lien ne fonctionne plus après un renvoi ; un simple GET sur le lien ne confirme rien.
- Changement d'adresse : ancienne adresse conservée et prévenue, connexion impossible avec la nouvelle avant confirmation.
- Journal : connexions échouées (compte connu, compte inconnu, mot de passe tapé dans le champ e-mail), blocage après
  5 échecs, suppressions logique et définitive, changement de rôle (ancien → nouveau), tentatives d'accès interdit ;
  filtres par action, utilisateur et date ; pagination ; aucun mot de passe, jeton ni empreinte dans le journal.
- Rôles : un utilisateur qui envoie lui-même le formulaire de changement de rôle reçoit 403 ; l'administrateur ne peut
  pas changer son propre rôle.
- Historique des statuts : ligne de création, ligne à chaque changement avec son auteur, transition non prévue
  (Réservée → Rendue) refusée, changement sur la location d'un autre employé refusé (403), affichage chronologique.

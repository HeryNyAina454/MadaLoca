# Pourquoi versionner l'API ? (partie 6)

L'API v1 de MadaLoca est utilisée par des clients que nous ne contrôlons pas (page JavaScript, application mobile,
script d'un partenaire). Si le format des réponses change, ils cessent de fonctionner : tout changement **cassant**
doit donc passer par une nouvelle version, l'ancienne restant disponible pendant la migration.

- **Compatible** : un client existant continue de fonctionner sans modification.
- **Cassant** : un client existant peut tomber en panne.

## Classement des changements

| # | Changement | Compatible ou cassant | Justification |
|---|------------|-----------------------|---------------|
| 1 | Ajouter le champ `email` dans la réponse | Compatible | Un champ supplémentaire n'empêche pas un client de lire les champs qu'il connaît déjà. |
| 2 | Renommer `date_cmd` en `date_commande` | Cassant | Le client qui lit l'ancien nom ne trouve plus le champ attendu. |
| 3 | Passer `montant` de `15000` à `{ "valeur": 15000, "devise": "MGA" }` | Cassant | Le type passe d'un entier à un objet : un calcul ou un affichage écrit pour un nombre échoue. |
| 4 | Ajouter un paramètre facultatif `?statut=payee` sur la liste | Compatible | Sans ce paramètre, la réponse reste exactement la même ; l'ajout est optionnel. |
| 5 | Entourer la liste d'un objet `{ "data": [...] }` | Cassant | La racine n'est plus un tableau : un client qui parcourt directement la réponse tombe en panne. |
| 6 | Renvoyer `404` au lieu de `200` avec une liste vide | Cassant | Le client qui attendait un tableau vide reçoit une erreur et change de chemin de traitement. |

Application à MadaLoca : les champs réels sont `created_at` (date de la commande), `total` (montant en Ariary)
et `status`. Les changements 2, 3 et 5 sont exactement ceux de la v2 (voir `docs/API.md`).

## Stratégie retenue

| Stratégie | Exemple | Avantage | Inconvénient |
|-----------|---------|----------|--------------|
| Dans l'URL | `/api/v2/commandes` | Visible, testable dans le navigateur et avec curl | L'adresse d'une ressource change d'une version à l'autre |
| En-tête | `Accept: application/vnd.madaloca.v2+json` | Adresses stables | Moins visible, plus difficile à tester |
| Paramètre | `/commandes?version=2` | Simple à mettre en place | Mélange version et filtres |

**Choix : la version dans l'URL** (`/api/v1`, `/api/v2`).

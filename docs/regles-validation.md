# Règles de validation des formulaires

Chaque règle est vérifiée **deux fois** :

1. dans le navigateur (attributs HTML `required`, `minlength`, `maxlength`, `min`, `max`, `pattern`, `type`, lus par `public/js/app.js`) pour un retour immédiat ;
2. sur le serveur (méthodes `validate()` des modèles), qui fait foi : le navigateur peut être contourné (outils de développement, `curl`).

Le serveur vérifie en plus ce que le navigateur ne peut pas savoir : unicité (permis, immatriculation, e-mail, nom de catégorie), existence du client ou du produit choisi, disponibilité d'un véhicule sur la période.

Après une erreur, la page est réaffichée avec le code HTTP 422, les valeurs saisies (sauf les mots de passe) et le message sous le champ concerné.

| Formulaire | Fichier serveur | Champ | Règle |
|---|---|---|---|
| Inscription | `User::validateRegistration` | Nom | 2 à 100 caractères |
| | | E-mail | format valide, 254 caractères au plus, pas déjà utilisé |
| | | Mot de passe | 15 caractères minimum, 72 octets maximum |
| | | Confirmation | identique au mot de passe |
| Client | `Customer::validate` | Prénom, nom | obligatoires, 100 caractères au plus |
| | | Téléphone | obligatoire, chiffres, espaces et `+ ( ) . -`, 30 caractères au plus |
| | | E-mail | facultatif, format valide |
| | | Adresse | facultative, 255 caractères au plus |
| | | Permis | obligatoire, 50 caractères au plus, unique parmi les clients non supprimés |
| Catégorie | `Category::validate` | Nom | 2 à 60 caractères, unique |
| | | Description | facultative, 255 caractères au plus |
| Produit | `Product::validate` | Nom | 2 à 100 caractères |
| | | Type | « véhicule » ou « option » |
| | | Catégorie | doit exister |
| | | Immatriculation | obligatoire pour un véhicule, 4 à 15 lettres, chiffres, espaces ou tirets, unique |
| | | Prix par jour | entier de 0 à 10 000 000 Ar |
| | | Stock | entier de 0 à 999 ; 0 ou 1 pour un véhicule |
| | | État | « disponible » ou « en maintenance » |
| Location | `Order::validate` | Client | doit exister et ne pas être supprimé |
| | | Premier jour | date valide ; pas dans le passé à la création |
| | | Dernier jour | date valide, après ou égale au premier jour, 90 jours au plus |
| | | Lignes | au moins une ; produit existant ; quantité entière de 1 à 99 ; pas deux fois le même produit ; produit pas en maintenance ; quantité disponible sur la période |

## Double envoi

- Dans le navigateur : le bouton est désactivé et affiche « Enregistrement… » dès l'envoi (`public/js/app.js`).
- Sur le serveur : chaque formulaire de création contient un jeton à usage unique `_once` (`once_field()` dans `app/helpers.php`). Un second envoi du même jeton n'enregistre rien et affiche « ce formulaire a déjà été envoyé ».
- Après un enregistrement réussi, le serveur redirige (Post/Redirect/Get) : la touche F5 ne renvoie pas le formulaire.

## Webservices (API)

Les routes `POST` et `PUT` de l'API (`/api/v1/commandes`, `/api/v2/commandes`) appellent la **même** méthode
`Order::validate()` que le formulaire web : une règle ajoutée ou modifiée dans le modèle s'applique aux deux.
Le corps JSON reprend les noms des champs du formulaire : `customer_id`, `start_date`, `end_date`,
`line_product` (tableau d'identifiants de produits) et `line_qty` (tableau des quantités, dans le même ordre).

En cas d'erreur, l'API répond `400`. Format v1 : `{"erreur": "champ : message, champ : message"}`.

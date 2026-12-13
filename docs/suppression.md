# Suppression logique et suppression définitive

## Deux niveaux

| Action | Qui | Effet en base |
|---|---|---|
| Supprimer (suppression logique) | gestionnaire, administrateur | `deleted_at` reçoit la date du jour ; la ligne reste en base |
| Restaurer | gestionnaire, administrateur, depuis la **Corbeille** (`/corbeille`) | `deleted_at` remis à `NULL` : l'élément revient dans les listes |
| Supprimer définitivement | administrateur seulement, depuis la **Corbeille** (`/corbeille`) | `DELETE` : la ligne est effacée |

Un élément doit d'abord être supprimé logiquement avant de pouvoir être effacé : deux étapes, deux personnes possibles, moins d'erreurs irréversibles.

Toutes les listes, recherches, menus déroulants, fiches et le tableau de bord filtrent `deleted_at IS NULL`. Une fiche supprimée répond 404.

Entités concernées : `customers`, `products`, `categories`, `orders` (colonne `deleted_at`).

## Règle pour les données liées : blocage

| Élément | Suppression logique refusée si… | Suppression définitive refusée si… |
|---|---|---|
| Client | il a une location en brouillon, réservée ou en cours | il apparaît sur au moins une location (même rendue) |
| Produit | il figure sur une location en brouillon, réservée ou en cours | il figure sur au moins une location |
| Catégorie | des produits non supprimés y sont rangés | un produit (même supprimé) y est rattaché |
| Location | elle n'est ni en brouillon ni annulée | jamais : ses lignes sont effacées **avec** elle (cascade dans une transaction) |

Pourquoi le blocage plutôt que la cascade :

- une location rendue est une trace comptable (chiffre d'affaires) : effacer un client ou un véhicule ne doit pas faire disparaître l'historique ni changer les totaux du tableau de bord ;
- la cascade n'est utilisée que pour les lignes d'une location : une ligne n'a aucun sens sans sa location.

Dernier filet de sécurité : toutes les clés étrangères sont en `ON DELETE RESTRICT` et `PRAGMA foreign_keys = ON` est activé à chaque connexion. Même si le code oubliait une vérification, SQLite refuserait d'effacer une ligne encore utilisée.

## Code

- `app/models/Trash.php` : liste des éléments supprimés, règles de blocage (`blocker`), suppression définitive (`purge`).
- `softDelete()` dans `Customer`, `Product`, `Category`, `Order`.
- `app/views/confirm-delete.php` : page de confirmation commune (rien n'est supprimé sans validation).

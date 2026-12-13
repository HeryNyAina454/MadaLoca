# Niveau 3, partie 2 : confort et robustesse

Ce document explique les choix techniques. Il sert de base pour remplir la fiche d'avancement
(`Avancement_binome_niveau3_partie2.md`).

## 1. Corbeille et restauration

Écran `/corbeille` (gestionnaire et administrateur) : tous les éléments dont `deleted_at` est rempli (clients, produits,
catégories, locations), avec la date et l'auteur de la suppression (retrouvé dans le journal).

| Action | Qui | Effet |
|---|---|---|
| Restaurer | gestionnaire, administrateur | `deleted_at` remis à `NULL` ; action `restauration` écrite au journal |
| Supprimer définitivement | administrateur seulement | `DELETE` ; action `suppression_definitive` écrite au journal |

L'ancienne adresse `/admin/supprimes` (niveau 2) redirige vers `/corbeille`.

### Règle pour les données liées : pas de restauration en cascade

- Restaurer un élément **ne restaure pas** ce qui dépend de lui : restaurer un client ne ramène pas ses locations
  supprimées. Chaque élément a été supprimé pour une raison ; c'est au gestionnaire de décider pour chacun.
- Un élément **ne revient pas** si un élément dont il dépend est encore à la corbeille : un produit dont la catégorie
  est supprimée, une location dont le client ou un produit est supprimé. Message : « restaurez d'abord … ».
  On ne crée jamais un élément actif qui pointe vers un élément supprimé (il serait invisible dans les listes et
  les formulaires).
- Un élément **ne revient pas** s'il entre en conflit avec un élément actif : même numéro de permis, même
  immatriculation, même nom de catégorie. Les index uniques de la base sont le dernier filet de sécurité.

### Faut-il vider la corbeille automatiquement ?

Non. Une suppression définitive ne peut pas être annulée et une location rendue est une trace comptable :
c'est une décision humaine, prise par l'administrateur. La corbeille affiche la date de suppression pour l'aider à
faire le tri. Une purge automatique se justifierait pour des données personnelles sans historique (un client sans
aucune location, après un délai à fixer avec l'agence) : c'est noté comme point ouvert.

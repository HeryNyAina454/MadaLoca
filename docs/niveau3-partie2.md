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

## 2. Alertes du tableau de bord

Section « Alertes » en haut du tableau de bord (gestionnaire et administrateur). Chaque alerte a une **icône et un texte**
(« ⚠ Stock bas : 1 produit », « ⏰ Locations en retard : 3 »), jamais la couleur seule, et un lien vers la liste filtrée.

### Définitions

- **Disponible maintenant** = stock − exemplaires sortis (locations « en cours », même en retard) − exemplaires
  réservés pour aujourd'hui (locations « réservées » dont la période contient aujourd'hui). Un produit en maintenance
  a 0 disponible.
- **Stock bas** : seuil **propre à chaque produit** (`products.low_stock_threshold`, réglable dans le formulaire
  produit). Alerte quand disponible ≤ seuil. Seuil vide = pas d'alerte : c'est le cas des véhicules (un véhicule = une
  immatriculation, son stock vaut 1). Un seuil par produit plutôt qu'une valeur fixe : 1 chauffeur libre n'a pas la
  même gravité que 1 GPS libre.
- **Location en retard** : « en cours » dont la date de fin est passée (véhicule pas rentré), ou « réservée » dont la
  date de début est passée (véhicule pas remis : client absent ou oubli de saisie).

### Calcul côté base

Les deux conditions sont écrites une seule fois en SQL (`Product::AVAILABLE_SQL`, `Product::LOW_STOCK_SQL`,
`Order::LATE_SQL`) et utilisées à la fois par le tableau de bord et par les listes filtrées
(`/produits?alerte=stock_bas`, `/commandes?retard=1`) : l'alerte et la liste affichent toujours le même nombre.

Requête de l'alerte de stock bas :

```sql
SELECT p.id, p.name, p.low_stock_threshold,
       CASE WHEN p.status = 'maintenance' THEN 0 ELSE p.stock - COALESCE((
           SELECT SUM(l.quantity) FROM order_lines l JOIN orders o ON o.id = l.order_id
           WHERE l.product_id = p.id AND o.deleted_at IS NULL
             AND (o.status = 'en_cours'
                  OR (o.status = 'reservee' AND o.start_date <= :today AND o.end_date >= :today))
       ), 0) END AS available_now
FROM products p
WHERE p.deleted_at IS NULL
  AND p.low_stock_threshold IS NOT NULL
  AND available_now <= p.low_stock_threshold
ORDER BY p.name;
```

(Dans le code, la condition répète l'expression au lieu de l'alias `available_now`, que SQLite accepte aussi dans
le `WHERE`.)

## 3. Préférences de l'utilisateur

Section « Préférences » du profil (`POST /profil/preferences`) : **langue** (français, anglais) et **notifications**.
Table `user_preferences` (une ligne par compte, valeurs par défaut sans ligne : français, notifications activées).
Les préférences sont lues en base à chaque page : elles suivent le compte, pas le navigateur, et sont donc retrouvées
après une déconnexion et sur un autre navigateur.

- **Langue** : aussi modifiable depuis le pied de page de toutes les pages (`POST /langue`). Pour un visiteur non connecté,
  le choix est gardé dans sa session. L'attribut `<html lang>` suit la langue (lecteurs d'écran).
- **Notifications** : e-mail à l'employé qui a saisi une location quand **une autre personne** change son statut,
  écrit dans la langue de l'employé. Les e-mails de sécurité (réinitialisation, vérification, changement d'adresse)
  sont toujours envoyés : on ne peut pas les couper.

### Organisation des textes traduits

Le **texte français sert de clé** (principe de gettext) : `t('Nouvelle location')` affiche « New rental » en anglais.
Chaque autre langue a un fichier `app/lang/<code>.php` qui retourne un tableau « texte français => traduction ».
Des variables sont possibles : `t('Locations en retard : {n}', ['n' => 3])`.

Pourquoi : les vues restent lisibles (on voit le vrai texte, pas une clé comme `dashboard.alerts.late`) ; un texte
non traduit s'affiche en français au lieu d'une clé technique ; ajouter une langue = ajouter un fichier.
Limite : si l'on modifie un texte français, il faut modifier la clé dans `en.php` (sinon il s'affiche en français).

Traduit : menu, en-tête, pied de page, titres des pages, accueil, connexion, titres et boutons principaux des listes,
tableau de bord (alertes et indicateurs), statuts des locations, profil (titres et préférences), notification e-mail.
Non traduit (point ouvert) : messages de succès et d'erreur, libellés des formulaires de saisie, textes d'aide.

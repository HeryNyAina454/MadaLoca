# API REST de MadaLoca — locations (« commandes »)

Ce document suffit pour utiliser l'API sans lire le code. Toutes les réponses sont en JSON (UTF-8).

## Démarrer

```bash
composer install
php database/init.php                 # crée la base de démonstration (9 locations)
php -S localhost:8000 -t public       # lance le serveur
curl -i http://localhost:8000/api/v2/commandes
```

- Adresse de base : `http://localhost:8000/api/v1` ou `http://localhost:8000/api/v2`.
- Corps des requêtes `POST` et `PUT` : JSON, avec l'en-tête `Content-Type: application/json`.
- Pas d'authentification dans cette version du TP. Les locations créées par l'API sont rattachées à l'employé
  `API_USER_ID` (réglage de `app/config/app.php`, par défaut le compte « Administrateur MadaLoca »),
  ou à l'utilisateur connecté si la requête porte un cookie de session.
- Le web et l'API partagent le même modèle (`app/models/Order.php`) : une location créée par l'API apparaît
  aussitôt sur la page `/commandes`, et les mêmes règles de validation s'appliquent.

## Calendrier des versions

| Version | État | Depuis | Retrait (`Sunset`) |
|---------|------|--------|--------------------|
| v1 | **Dépréciée** | dépréciée le 18 décembre 2026 | **30 juin 2027, 23:59:59 GMT** |
| v2 | Stable (recommandée) | 18 décembre 2026 | — |

Chaque réponse de la v1 porte ces en-têtes :

```
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2>; rel="successor-version"
```

Après le 30 juin 2027, les adresses `/api/v1/...` répondront `404`. Une version inconnue (`/api/v9/...`) répond
déjà `404` en JSON.

## Données envoyées (POST et PUT, v1 et v2)

| Champ | Type | Règle |
|-------|------|-------|
| `customer_id` | entier | client existant (non supprimé) |
| `start_date` | texte `AAAA-MM-JJ` | date valide ; à la création, pas dans le passé |
| `end_date` | texte `AAAA-MM-JJ` | égale ou après `start_date` ; 90 jours de location au plus |
| `line_product` | tableau d'entiers | produits (véhicules ou options), au moins un, sans doublon, non en maintenance |
| `line_qty` | tableau d'entiers | quantités de 1 à 99, dans le même ordre que `line_product` ; dans la limite du stock libre sur la période |

Exemple : `{"customer_id":2,"start_date":"2030-01-10","end_date":"2030-01-12","line_product":[1,9],"line_qty":[1,2]}`
(une Renault Clio et deux chauffeurs du 10 au 12 janvier 2030).

Une location est créée au statut `brouillon`. Le total est calculé par le serveur :
somme (prix par jour × quantité) × nombre de jours, dates incluses.
Statuts possibles : `brouillon`, `reservee`, `en_cours`, `rendue`, `annulee`.

## Codes de retour

| Code | Signification dans l'API |
|------|--------------------------|
| 200 | Lecture ou modification réussie |
| 201 | Création réussie ; l'en-tête `Location` donne l'adresse de la nouvelle location |
| 204 | Suppression réussie (aucun corps) |
| 400 | Corps JSON invalide, données invalides ou paramètres de liste invalides |
| 404 | Location inexistante (ou supprimée), adresse ou version inconnue |
| 405 | Verbe non prévu sur cette adresse ; l'en-tête `Allow` liste les verbes acceptés |
| 409 | Action impossible dans le statut actuel : modifier une location qui n'est plus en `brouillon` ou `reservee`, supprimer une location qui n'est pas en `brouillon` ou `annulee` |
| 500 | Erreur interne (aucun détail technique dans la réponse) |

---

## Version 2 (recommandée)

| Verbe | Adresse | Description | Codes |
|-------|---------|-------------|-------|
| GET | `/api/v2/commandes` | Liste paginée ; paramètres facultatifs `page` (≥ 1, défaut 1), `limite` (1 à 100, défaut 10), `statut` | 200, 400 |
| GET | `/api/v2/commandes/{id}` | Une location avec ses lignes | 200, 404 |
| POST | `/api/v2/commandes` | Crée une location en brouillon | 201, 400 |
| PUT | `/api/v2/commandes/{id}` | Remplace le client, les dates et les lignes | 200, 400, 404, 409 |
| DELETE | `/api/v2/commandes/{id}` | Suppression logique (la location part dans la corbeille) | 204, 404, 409 |

### GET /api/v2/commandes

```bash
curl -s "http://localhost:8000/api/v2/commandes?page=1&limite=5&statut=reservee"
```

```json
{
  "data": [
    {"id": 6, "client": "Hasina Ravelo", "montant": {"valeur": 520000, "devise": "MGA"}, "statut": "reservee",
     "date_commande": "2026-12-05", "date_debut": "2026-12-12", "date_fin": "2026-12-15"},
    {"id": 7, "client": "Njaka Rasolofo", "montant": {"valeur": 1750000, "devise": "MGA"}, "statut": "reservee",
     "date_commande": "2026-12-07", "date_debut": "2026-12-18", "date_fin": "2026-12-22"},
    {"id": 8, "client": "Rakoto Andrianina", "montant": {"valeur": 630000, "devise": "MGA"}, "statut": "reservee",
     "date_commande": "2026-12-08", "date_debut": "2026-12-09", "date_fin": "2026-12-11"}
  ],
  "meta": {"page": 1, "limite": 5, "total": 3}
}
```

`meta.total` est le nombre de locations correspondant au filtre, toutes pages confondues. Une page au-delà de la
dernière renvoie `"data": []`.

Paramètres invalides (`?page=0&limite=500&statut=payee`) → `400` :

```json
{"erreur": {"code": "VALIDATION", "message": "Paramètres de la liste invalides", "champs": {
  "page": "Entier supérieur ou égal à 1 attendu.",
  "limite": "Entier entre 1 et 100 attendu.",
  "statut": "Valeurs possibles : brouillon, reservee, en_cours, rendue, annulee."}}}
```

### GET /api/v2/commandes/{id}

```bash
curl -s http://localhost:8000/api/v2/commandes/6
```

```json
{"data": {"id": 6, "client": "Hasina Ravelo", "montant": {"valeur": 520000, "devise": "MGA"}, "statut": "reservee",
  "date_commande": "2026-12-05", "date_debut": "2026-12-12", "date_fin": "2026-12-15",
  "lignes": [{"produit_id": 2, "produit": "Peugeot 208", "quantite": 1, "prix_unitaire": {"valeur": 130000, "devise": "MGA"}}]}}
```

Inexistante (`/api/v2/commandes/99999`) → `404` : `{"erreur": {"code": "INTROUVABLE", "message": "Ressource introuvable"}}`

### POST /api/v2/commandes

```bash
curl -i -X POST http://localhost:8000/api/v2/commandes -H "Content-Type: application/json" \
  -d '{"customer_id":2,"start_date":"2030-01-10","end_date":"2030-01-12","line_product":[1,9],"line_qty":[1,2]}'
```

```
HTTP/1.1 201 Created
Location: /api/v2/commandes/10
```
```json
{"data": {"id": 10, "client": "Soa Razafy", "montant": {"valeur": 660000, "devise": "MGA"}, "statut": "brouillon",
  "date_commande": "2026-12-18", "date_debut": "2030-01-10", "date_fin": "2030-01-12",
  "lignes": [{"produit_id": 1, "produit": "Renault Clio", "quantite": 1, "prix_unitaire": {"valeur": 120000, "devise": "MGA"}},
             {"produit_id": 9, "produit": "Chauffeur", "quantite": 2, "prix_unitaire": {"valeur": 50000, "devise": "MGA"}}]}}
```

Données invalides → `400`, détail champ par champ (les erreurs de lignes sont nommées `line_0`, `line_1`…
selon le rang dans `line_product`) :

```json
{"erreur": {"code": "VALIDATION", "message": "Données invalides", "champs": {
  "customer_id": "Choisissez un client dans la liste.",
  "end_date": "La date de fin doit être le même jour ou après la date de début.",
  "lines": "Ajoutez au moins une ligne (un véhicule ou une option)."}}}
```

Corps qui n'est pas du JSON → `400` : `{"erreur": {"code": "JSON_INVALIDE", "message": "Corps JSON invalide"}}`

### PUT /api/v2/commandes/{id}

```bash
curl -s -X PUT http://localhost:8000/api/v2/commandes/10 -H "Content-Type: application/json" \
  -d '{"customer_id":2,"start_date":"2030-01-10","end_date":"2030-01-14","line_product":[1],"line_qty":[1]}'
```

```json
{"data": {"id": 10, "client": "Soa Razafy", "montant": {"valeur": 600000, "devise": "MGA"}, "statut": "brouillon",
  "date_commande": "2026-12-18", "date_debut": "2030-01-10", "date_fin": "2030-01-14",
  "lignes": [{"produit_id": 1, "produit": "Renault Clio", "quantite": 1, "prix_unitaire": {"valeur": 120000, "devise": "MGA"}}]}}
```

Location rendue (`PUT /api/v2/commandes/1`) → `409` :
`{"erreur": {"code": "CONFLIT", "message": "Location non modifiable dans son statut actuel (rendue)"}}`

### DELETE /api/v2/commandes/{id}

```bash
curl -i -X DELETE http://localhost:8000/api/v2/commandes/10
```

```
HTTP/1.1 204 No Content
```

Location réservée (`DELETE /api/v2/commandes/6`) → `409` (`"code": "CONFLIT"`). Déjà supprimée → `404`.

Verbe non prévu (`PATCH /api/v2/commandes/6`) → `405`, en-tête `Allow: GET, PUT, DELETE`,
`{"erreur": {"code": "METHODE_NON_AUTORISEE", "message": "Méthode non autorisée"}}`.

Codes d'erreur v2 : `VALIDATION`, `JSON_INVALIDE`, `INTROUVABLE`, `CONFLIT`, `METHODE_NON_AUTORISEE`, `ERREUR_INTERNE`.

---

## Version 1 (dépréciée)

Mêmes adresses, mêmes verbes et mêmes codes que la v2, préfixe `/api/v1`. Différences : pas de pagination ni de
filtre, champs tels que la base les fournit, erreurs sous forme d'un simple texte.

| Verbe | Adresse | Description | Codes |
|-------|---------|-------------|-------|
| GET | `/api/v1/commandes` | Toutes les locations (tableau) | 200 |
| GET | `/api/v1/commandes/{id}` | Une location | 200, 404 |
| POST | `/api/v1/commandes` | Crée une location en brouillon | 201, 400 |
| PUT | `/api/v1/commandes/{id}` | Remplace le client, les dates et les lignes | 200, 400, 404, 409 |
| DELETE | `/api/v1/commandes/{id}` | Suppression logique | 204, 404, 409 |

### GET /api/v1/commandes

```bash
curl -i http://localhost:8000/api/v1/commandes
```

```
HTTP/1.1 200 OK
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2>; rel="successor-version"
Content-Type: application/json; charset=utf-8
```
```json
[{"id": 1, "customer_id": 1, "user_id": 3, "start_date": "2026-11-20", "end_date": "2026-11-23", "status": "rendue",
  "total": 520000, "created_at": "2026-11-15 08:00:00", "updated_at": "2026-11-15 08:00:00", "deleted_at": null,
  "first_name": "Rakoto", "last_name": "Andrianina"},
 ...]
```

Base vide : `[]` (tableau vide, JSON valide).

### GET /api/v1/commandes/{id}

```bash
curl -s http://localhost:8000/api/v1/commandes/6
```

```json
{"id": 6, "customer_id": 6, "user_id": 3, "start_date": "2026-12-12", "end_date": "2026-12-15", "status": "reservee",
 "total": 520000, "created_at": "2026-12-05 15:00:00", "updated_at": "2026-12-05 15:00:00", "deleted_at": null,
 "first_name": "Hasina", "last_name": "Ravelo", "phone": "032 66 666 66", "license_number": "MG-AB-10006",
 "customer_deleted_at": null, "user_name": "Tojo Rakoto", "days": 4}
```

Inexistante → `404` : `{"erreur": "Ressource introuvable"}` ; adresse inconnue → `404` : `{"erreur": "Route introuvable"}`

### POST /api/v1/commandes

```bash
curl -i -X POST http://localhost:8000/api/v1/commandes -H "Content-Type: application/json" \
  -d '{"customer_id":2,"start_date":"2030-01-10","end_date":"2030-01-12","line_product":[1,9],"line_qty":[1,2]}'
```

```
HTTP/1.1 201 Created
Location: /api/v1/commandes/10
```
```json
{"id": 10, "customer_id": 2, "user_id": 1, "start_date": "2030-01-10", "end_date": "2030-01-12", "status": "brouillon",
 "total": 660000, "created_at": "2026-12-18 02:21:02", "updated_at": "2026-12-18 02:21:02", "deleted_at": null,
 "first_name": "Soa", "last_name": "Razafy", "phone": "033 22 222 22", "license_number": "MG-AB-10002",
 "customer_deleted_at": null, "user_name": "Administrateur MadaLoca", "days": 3}
```

Données invalides → `400` :

```json
{"erreur": "customer_id : Choisissez un client dans la liste., end_date : La date de fin doit être le même jour ou après la date de début., lines : Ajoutez au moins une ligne (un véhicule ou une option)."}
```

### PUT /api/v1/commandes/{id}

```bash
curl -s -X PUT http://localhost:8000/api/v1/commandes/10 -H "Content-Type: application/json" \
  -d '{"customer_id":2,"start_date":"2030-01-10","end_date":"2030-01-14","line_product":[1],"line_qty":[1]}'
```

Réponse `200` : la location au format v1 (`"total": 600000`, `"days": 5`). Location rendue → `409` :
`{"erreur": "Location non modifiable dans son statut actuel (rendue)"}`

### DELETE /api/v1/commandes/{id}

```bash
curl -i -X DELETE http://localhost:8000/api/v1/commandes/10
```

`204 No Content` sans corps ; `404` si elle n'existe pas ; `409` si elle n'est ni en brouillon ni annulée.

---

## Différences entre la v1 et la v2

| # | Changement | v1 | v2 |
|---|------------|----|----|
| 1 | Enveloppe de la réponse | `[ {...}, {...} ]` (et l'objet seul pour une location) | `{ "data": [...], "meta": {...} }` (et `{ "data": {...} }` pour une location) |
| 2 | Nom du champ date | `created_at` (`"2026-12-05 15:00:00"`) | `date_commande` (`"2026-12-05"`) |
| 3 | Forme du montant | `"total": 520000` | `"montant": { "valeur": 520000, "devise": "MGA" }` |
| 4 | Pagination | aucune | `?page=1&limite=10` + `meta` (`page`, `limite`, `total`) |
| 5 | Filtre | aucun | `?statut=reservee` |
| 6 | Format d'erreur | `{ "erreur": "champ : message, ..." }` | `{ "erreur": { "code": "VALIDATION", "message": "...", "champs": {...} } }` |

Autres renommages de la v2 : `status` → `statut`, `first_name` + `last_name` → `client`,
`start_date` / `end_date` → `date_debut` / `date_fin`. La v2 n'expose plus les champs internes
(`user_id`, `updated_at`, `deleted_at`…) et ajoute les `lignes` à la lecture d'une location.

## Migrer un client de la v1 vers la v2

1. Remplacez `/api/v1/` par `/api/v2/` ; les données envoyées en `POST` et `PUT` ne changent pas.
2. Lisez la liste dans `reponse.data` (et une location dans `reponse.data`), plus à la racine.
3. Renommez : `total` → `montant.valeur`, `created_at` → `date_commande`, `status` → `statut`, `first_name`/`last_name` → `client`.
4. Parcourez les pages avec `?page=` jusqu'à `page × limite ≥ meta.total` (10 par page par défaut).
5. Affichez les erreurs avec `erreur.message` et `erreur.champs` au lieu du texte `erreur`.

## Tests

```bash
tests/v1.sh            # non-régression : compare la v1 aux réponses de référence (tests/reference/v1)
tests/v2.sh            # vérifie les codes et le format de la v2
```

Les deux scripts réinitialisent la base de démonstration (`RESET=0` pour l'éviter).

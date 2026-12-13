# Modèle de données MadaLoca

Schéma entité-relation (Mermaid, affiché automatiquement par GitHub et GitLab).

```mermaid
erDiagram
    USERS ||--o{ ORDERS : "saisit"
    CUSTOMERS ||--o{ ORDERS : "passe"
    CATEGORIES ||--o{ PRODUCTS : "classe"
    ORDERS ||--|{ ORDER_LINES : "contient"
    PRODUCTS ||--o{ ORDER_LINES : "concerne"

    USERS {
        integer id PK
        text name
        text email UK
        text password_hash
        text role "utilisateur, gestionnaire, administrateur"
        integer is_active
        text created_at
    }
    CUSTOMERS {
        integer id PK
        text first_name
        text last_name
        text phone
        text email
        text address
        text license_number "unique parmi les non supprimés"
        text created_at
        text updated_at
        text deleted_at "suppression logique"
    }
    CATEGORIES {
        integer id PK
        text name "unique parmi les non supprimées"
        text description
        text created_at
        text deleted_at "suppression logique"
    }
    PRODUCTS {
        integer id PK
        integer category_id FK
        text kind "vehicule ou option"
        text name
        text plate "unique parmi les non supprimés"
        integer daily_price "prix par jour, >= 0"
        integer stock "exemplaires louables, >= 0 ; 1 max pour un véhicule"
        text status "disponible ou maintenance"
        text created_at
        text deleted_at "suppression logique"
    }
    ORDERS {
        integer id PK
        integer customer_id FK
        integer user_id FK
        text start_date
        text end_date
        text status "brouillon, reservee, en_cours, rendue, annulee"
        integer total "recalculé à chaque modification des lignes"
        text created_at
        text updated_at
        text deleted_at "suppression logique"
    }
    ORDER_LINES {
        integer id PK
        integer order_id FK
        integer product_id FK
        integer quantity "> 0"
        integer unit_price "prix copié au moment de l'ajout"
    }
```

## Niveau 3, partie 1 : tables ajoutées

```mermaid
erDiagram
    USERS ||--o{ PASSWORD_RESETS : "demande"
    USERS ||--o{ EMAIL_VERIFICATIONS : "confirme"
    USERS ||--o{ AUDIT_LOGS : "est l'auteur de"
    USERS ||--o{ ORDER_STATUS_HISTORY : "change le statut"
    ORDERS ||--|{ ORDER_STATUS_HISTORY : "a pour historique"

    USERS {
        text password_changed_at "ferme les sessions plus anciennes"
        text email_verified_at "NULL = adresse non vérifiée"
    }
    PASSWORD_RESETS {
        integer id PK
        integer user_id FK
        text token_hash UK "SHA-256 du jeton, jamais le jeton"
        text expires_at "création + 30 min (UTC)"
        text used_at "usage unique"
        text created_at
    }
    PASSWORD_RESET_REQUESTS {
        integer id PK
        text email "même inconnue"
        text ip
        text created_at
    }
    EMAIL_VERIFICATIONS {
        integer id PK
        integer user_id FK
        text kind "inscription, changement"
        text email "adresse à vérifier"
        text token_hash UK
        text expires_at "création + 24 h (UTC)"
        text used_at
        text created_at
    }
    AUDIT_LOGS {
        integer id PK
        integer user_id FK "auteur, NULL si visiteur"
        text action
        text target_type "utilisateur, client, produit, categorie, location"
        integer target_id
        text details "jamais de secret"
        text ip
        text created_at
    }
    ORDER_STATUS_HISTORY {
        integer id PK
        integer order_id FK
        text old_status "NULL à la création"
        text new_status
        integer user_id FK
        text created_at
    }
```

`PASSWORD_RESET_REQUESTS` n'a pas de clé étrangère : elle compte aussi les demandes pour des adresses sans compte
(limite du nombre de demandes). Détail des choix : [`securite-compte.md`](securite-compte.md).

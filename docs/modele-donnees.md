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
        integer failed_logins "échecs de connexion consécutifs"
        text locked_until "blocage temporaire"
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
        text name UK
        text description
    }
    PRODUCTS {
        integer id PK
        integer category_id FK
        text kind "vehicule ou option"
        text name
        text plate "unique parmi les non supprimés"
        integer daily_price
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
        text status "reservee, en_cours, rendue, annulee"
        text created_at
        text deleted_at "suppression logique"
    }
    ORDER_LINES {
        integer id PK
        integer order_id FK
        integer product_id FK
        integer quantity
        integer unit_price
    }
```

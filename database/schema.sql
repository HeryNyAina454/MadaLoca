-- MadaLoca : schéma SQLite
-- Dates au format ISO 'AAAA-MM-JJ' (TEXT), montants en Ariary (entiers).
-- Les clés étrangères sont désactivées par défaut dans SQLite : cette ligne ne vaut
-- que pour l'exécution du script. La connexion PDO de l'application doit aussi l'activer.
PRAGMA foreign_keys = ON;

DROP TABLE IF EXISTS user_preferences;
DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS email_verifications;
DROP TABLE IF EXISTS password_reset_requests;
DROP TABLE IF EXISTS password_resets;
DROP TABLE IF EXISTS order_status_history;
DROP TABLE IF EXISTS order_lines;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS users;

-- Comptes de l'application (employés, gérant, administrateur)
CREATE TABLE users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    name          TEXT    NOT NULL CHECK (length(name) BETWEEN 2 AND 100),
    email         TEXT    NOT NULL UNIQUE,
    password_hash TEXT    NOT NULL,
    role          TEXT    NOT NULL DEFAULT 'utilisateur'
                  CHECK (role IN ('utilisateur', 'gestionnaire', 'administrateur')),
    is_active     INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
    failed_logins INTEGER NOT NULL DEFAULT 0,   -- échecs de connexion consécutifs
    locked_until  TEXT,                         -- compte bloqué jusqu'à cette date (UTC)
    password_changed_at TEXT,                   -- dernier changement de mot de passe (UTC) : les sessions plus anciennes sont fermées
    email_verified_at   TEXT,                   -- NULL tant que l'adresse n'est pas vérifiée (accès limité)
    created_at    TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Clients de l'agence (suppression logique : deleted_at)
CREATE TABLE customers (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    first_name     TEXT NOT NULL CHECK (length(first_name) BETWEEN 1 AND 100),
    last_name      TEXT NOT NULL CHECK (length(last_name) BETWEEN 1 AND 100),
    phone          TEXT NOT NULL,
    email          TEXT,
    address        TEXT,
    license_number TEXT NOT NULL,          -- numéro de permis de conduire
    created_at     TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at     TEXT
);
-- Unicité du permis uniquement parmi les clients non supprimés
CREATE UNIQUE INDEX ux_customers_license
    ON customers (license_number) WHERE deleted_at IS NULL;

-- Catégories de véhicules et d'options (suppression logique : deleted_at)
CREATE TABLE categories (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    name        TEXT NOT NULL CHECK (length(name) BETWEEN 2 AND 60),
    description TEXT CHECK (description IS NULL OR length(description) <= 255),
    created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at  TEXT
);
-- Nom unique parmi les catégories non supprimées (on peut recréer un nom supprimé)
CREATE UNIQUE INDEX ux_categories_name
    ON categories (lower(name)) WHERE deleted_at IS NULL;

-- Véhicules et options (chauffeur, siège bébé...), suppression logique
CREATE TABLE products (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id INTEGER NOT NULL REFERENCES categories (id) ON DELETE RESTRICT,
    kind        TEXT    NOT NULL DEFAULT 'vehicule' CHECK (kind IN ('vehicule', 'option')),
    name        TEXT    NOT NULL CHECK (length(name) BETWEEN 2 AND 100), -- ex. « Toyota Hilux »
    plate       TEXT,                       -- immatriculation (véhicules seulement)
    daily_price INTEGER NOT NULL CHECK (daily_price >= 0),          -- prix par jour, en Ariary
    -- Stock = nombre d'exemplaires louables en même temps.
    -- Un véhicule (une immatriculation) vaut 1 ; une option peut en avoir plusieurs (3 sièges bébé).
    stock       INTEGER NOT NULL DEFAULT 1 CHECK (stock >= 0),
    status      TEXT    NOT NULL DEFAULT 'disponible'
                CHECK (status IN ('disponible', 'maintenance')),
    -- Niveau 3 : seuil d'alerte « stock bas », propre à chaque produit. NULL = pas d'alerte (cas d'un véhicule seul).
    -- Alerte quand le nombre d'exemplaires disponibles MAINTENANT est inférieur ou égal au seuil.
    low_stock_threshold INTEGER CHECK (low_stock_threshold IS NULL OR low_stock_threshold >= 0),
    created_at  TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at  TEXT,
    CHECK ((kind = 'vehicule' AND plate IS NOT NULL) OR (kind = 'option' AND plate IS NULL)),
    CHECK (kind = 'option' OR stock <= 1)
);
CREATE UNIQUE INDEX ux_products_plate
    ON products (plate) WHERE plate IS NOT NULL AND deleted_at IS NULL;
CREATE INDEX ix_products_category ON products (category_id);

-- Locations (commandes).
-- Statuts : brouillon (draft) -> reservee (validated) -> en_cours (delivered : véhicule remis)
--           -> rendue (véhicule revenu) ; annulee (cancelled) depuis brouillon ou reservee.
-- total = somme(unit_price x quantity) x nombre de jours. Il est recalculé par l'application
-- (Order::recalculateTotal) à chaque modification des lignes ou des dates.
CREATE TABLE orders (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    customer_id INTEGER NOT NULL REFERENCES customers (id) ON DELETE RESTRICT,
    user_id     INTEGER NOT NULL REFERENCES users (id)     ON DELETE RESTRICT, -- employé qui a saisi
    start_date  TEXT    NOT NULL,           -- 1er jour de location (inclus)
    end_date    TEXT    NOT NULL,           -- dernier jour de location (inclus)
    status      TEXT    NOT NULL DEFAULT 'brouillon'
                CHECK (status IN ('brouillon', 'reservee', 'en_cours', 'rendue', 'annulee')),
    total       INTEGER NOT NULL DEFAULT 0 CHECK (total >= 0),  -- en Ariary
    created_at  TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at  TEXT,
    CHECK (end_date >= start_date)
);
CREATE INDEX ix_orders_customer ON orders (customer_id);
CREATE INDEX ix_orders_user     ON orders (user_id);
CREATE INDEX ix_orders_status   ON orders (status);
CREATE INDEX ix_orders_dates    ON orders (start_date, end_date);

-- Suppression : voir docs/suppression.md (logique pour le gestionnaire, définitive pour l'administrateur).
-- ON DELETE RESTRICT partout : la base refuse d'effacer une ligne encore utilisée ailleurs.

-- Lignes d'une location : un véhicule ou une option.
-- unit_price = prix par jour COPIÉ au moment de l'ajout : un changement de tarif ne modifie pas les anciennes locations.
CREATE TABLE order_lines (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id   INTEGER NOT NULL REFERENCES orders (id)   ON DELETE RESTRICT,
    product_id INTEGER NOT NULL REFERENCES products (id) ON DELETE RESTRICT,
    quantity   INTEGER NOT NULL DEFAULT 1 CHECK (quantity > 0),
    unit_price INTEGER NOT NULL CHECK (unit_price >= 0),
    UNIQUE (order_id, product_id)
);
CREATE INDEX ix_order_lines_order   ON order_lines (order_id);
CREATE INDEX ix_order_lines_product ON order_lines (product_id);

-- Niveau 3 : mot de passe oublié.
-- Le jeton envoyé par e-mail n'est JAMAIS stocké en clair : on garde son empreinte SHA-256.
-- Une fuite de la base ne donne donc aucun lien de réinitialisation utilisable.
-- Un jeton vaut pour une seule utilisation (used_at) et expire (expires_at, en UTC).
CREATE TABLE password_resets (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id     INTEGER NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
    token_hash  TEXT    NOT NULL UNIQUE CHECK (length(token_hash) = 64),
    expires_at  TEXT    NOT NULL,
    used_at     TEXT,
    created_at  TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX ix_password_resets_user ON password_resets (user_id);

-- Toutes les demandes de réinitialisation, que l'adresse existe ou non.
-- Sert uniquement à limiter le nombre de demandes (par adresse et par adresse IP).
CREATE TABLE password_reset_requests (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    email      TEXT NOT NULL,
    ip         TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX ix_reset_requests_email ON password_reset_requests (email, created_at);
CREATE INDEX ix_reset_requests_ip    ON password_reset_requests (ip, created_at);

-- Niveau 3 : vérification de l'adresse e-mail.
-- kind = 'inscription' : vérifier l'adresse donnée à l'inscription (email = adresse actuelle du compte) ;
-- kind = 'changement'  : nouvelle adresse demandée depuis le profil. users.email n'est remplacé
--                        qu'au clic sur le lien : l'ancienne adresse reste valable jusque-là.
-- Comme pour les mots de passe oubliés, seule l'empreinte SHA-256 du jeton est stockée.
CREATE TABLE email_verifications (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id     INTEGER NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
    kind        TEXT    NOT NULL CHECK (kind IN ('inscription', 'changement')),
    email       TEXT    NOT NULL,           -- adresse à vérifier (celle qui reçoit le lien)
    token_hash  TEXT    NOT NULL UNIQUE CHECK (length(token_hash) = 64),
    expires_at  TEXT    NOT NULL,
    used_at     TEXT,                       -- utilisé, ou annulé / remplacé par un lien plus récent
    created_at  TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX ix_email_verifications_user ON email_verifications (user_id, kind);

-- Niveau 3 : journal des actions sensibles (consulté par l'administrateur dans /admin/journal).
-- user_id     : auteur de l'action (NULL pour un visiteur, ex. connexion échouée)
-- target_type : type de l'élément visé (utilisateur, client, produit, categorie, location) et target_id son identifiant
-- details     : texte lisible SANS aucun secret (jamais de mot de passe, de jeton ni d'empreinte)
-- Le journal n'est jamais modifié ni effacé par l'application (ajout seulement).
CREATE TABLE audit_logs (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id     INTEGER REFERENCES users (id) ON DELETE RESTRICT,
    action      TEXT    NOT NULL,
    target_type TEXT    CHECK (target_type IS NULL OR target_type IN ('utilisateur', 'client', 'produit', 'categorie', 'location')),
    target_id   INTEGER,
    details     TEXT    NOT NULL DEFAULT '',
    ip          TEXT,
    created_at  TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX ix_audit_logs_date   ON audit_logs (created_at);
CREATE INDEX ix_audit_logs_action ON audit_logs (action, created_at);
CREATE INDEX ix_audit_logs_user   ON audit_logs (user_id, created_at);
CREATE INDEX ix_audit_logs_target ON audit_logs (target_type, target_id);

-- Niveau 3 : historique des changements de statut d'une location.
-- Une ligne à la création (old_status NULL -> 'brouillon') puis une ligne par changement,
-- écrite dans la MÊME transaction que la mise à jour de orders.status (Order::create, Order::changeStatus).
-- user_id : la personne qui a fait le changement (pas forcément celle qui a saisi la location).
CREATE TABLE order_status_history (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id    INTEGER NOT NULL REFERENCES orders (id) ON DELETE RESTRICT,
    old_status  TEXT    CHECK (old_status IS NULL OR old_status IN ('brouillon', 'reservee', 'en_cours', 'rendue', 'annulee')),
    new_status  TEXT    NOT NULL CHECK (new_status IN ('brouillon', 'reservee', 'en_cours', 'rendue', 'annulee')),
    user_id     INTEGER NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
    created_at  TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK (old_status IS NULL OR old_status <> new_status)
);
CREATE INDEX ix_order_status_history_order ON order_status_history (order_id, created_at);

-- Niveau 3, partie 2 : préférences de chaque utilisateur, enregistrées côté serveur
-- (retrouvées après déconnexion, sur n'importe quel navigateur). Une ligne par compte au plus ;
-- sans ligne, les valeurs par défaut s'appliquent (français, notifications activées).
CREATE TABLE user_preferences (
    user_id       INTEGER PRIMARY KEY REFERENCES users (id) ON DELETE RESTRICT,
    language      TEXT    NOT NULL DEFAULT 'fr' CHECK (language IN ('fr', 'en')),
    notifications INTEGER NOT NULL DEFAULT 1 CHECK (notifications IN (0, 1)), -- e-mail quand un autre change le statut de MES locations
    updated_at    TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP
);


-- MadaLoca : données de démonstration
-- Comptes de démonstration (mots de passe à changer hors démonstration) :
--   admin@madaloca.test   / admin123    (administrateur)
--   gerant@madaloca.test  / gerant123   (gestionnaire)
--   employe@madaloca.test / employe123  (utilisateur)
PRAGMA foreign_keys = ON;

INSERT INTO users (name, email, password_hash, role) VALUES
 ('Administrateur MadaLoca', 'admin@madaloca.test',   '$2y$10$.Vr8AT9coqquxj5TTQ0OXe4p5Q9R8kaumpS4XD6Y/EFQgjZotUUju', 'administrateur'),
 ('Hanitra Rasoa',           'gerant@madaloca.test',  '$2y$10$TE6HRy0hWEHsqfQQYhpNi.uoAhR7EkvYdOAf2yuQ79j9LD4R2GSz6', 'gestionnaire'),
 ('Tojo Rakoto',             'employe@madaloca.test', '$2y$10$quypK/OX5wYocMgrT8hE4enSt.gw6eIE4vXq/n0OO5FmvK9k/R5z2', 'utilisateur');

-- Les comptes de démonstration ont une adresse déjà vérifiée (niveau 3)
UPDATE users SET email_verified_at = created_at;

INSERT INTO categories (name, description) VALUES
 ('Citadine', 'Petites voitures économiques pour la ville'),
 ('4x4',      'Véhicules tout-terrain pour les routes difficiles'),
 ('Minibus',  'Transport de groupe'),
 ('Pick-up',  'Transport de charges et pistes'),
 ('Options',  'Services et équipements ajoutés à une location');

INSERT INTO products (category_id, kind, name, plate, daily_price, stock, status) VALUES
 (1, 'vehicule', 'Renault Clio',      '1234 TAA', 120000, 1, 'disponible'),
 (1, 'vehicule', 'Peugeot 208',       '2345 TAB', 130000, 1, 'disponible'),
 (1, 'vehicule', 'Toyota Yaris',      '3456 TAC', 125000, 1, 'maintenance'),
 (2, 'vehicule', 'Toyota Land Cruiser','4567 TAD', 250000, 1, 'disponible'),
 (2, 'vehicule', 'Mitsubishi Pajero', '5678 TAE', 240000, 1, 'disponible'),
 (3, 'vehicule', 'Toyota Hiace',      '6789 TAF', 300000, 1, 'disponible'),
 (4, 'vehicule', 'Toyota Hilux',      '7890 TAG', 220000, 1, 'disponible'),
 (4, 'vehicule', 'Isuzu D-Max',       '8901 TAH', 210000, 1, 'disponible'),
 (5, 'option',   'Chauffeur',         NULL,        50000, 2, 'disponible'),
 (5, 'option',   'Siège bébé',        NULL,        10000, 3, 'disponible'),
 (5, 'option',   'GPS',               NULL,        15000, 4, 'disponible');

INSERT INTO customers (first_name, last_name, phone, email, address, license_number) VALUES
 ('Rakoto',    'Andrianina', '034 11 111 11', 'rakoto@example.mg',    'Andoharanofotsy, Antananarivo', 'MG-AB-10001'),
 ('Soa',       'Razafy',     '033 22 222 22', 'soa.razafy@example.mg','Ivandry, Antananarivo',         'MG-AB-10002'),
 ('Mamy',      'Randria',    '032 33 333 33', NULL,                   'Analakely, Antananarivo',       'MG-AB-10003'),
 ('Lalaina',   'Rabe',       '034 44 444 44', 'lalaina@example.mg',   'Antsirabe',                     'MG-AB-10004'),
 ('Fenitra',   'Rajaona',    '033 55 555 55', NULL,                   'Mahajanga',                     'MG-AB-10005'),
 ('Hasina',    'Ravelo',     '032 66 666 66', 'hasina@example.mg',    'Toamasina',                     'MG-AB-10006'),
 ('Njaka',     'Rasolofo',   '034 77 777 77', NULL,                   'Fianarantsoa',                  'MG-AB-10007'),
 ('Volana',    'Andriamihaja','033 88 888 88','volana@example.mg',    'Ambohimanarina, Antananarivo',  'MG-AB-10008');

-- Locations (user_id : 3 = employé, 2 = gérante). Statuts variés, sans chevauchement de véhicule.
-- created_at est fixé pour que le tableau de bord ait un historique.
INSERT INTO orders (customer_id, user_id, start_date, end_date, status, created_at) VALUES
 (1, 3, '2026-11-20', '2026-11-23', 'rendue', '2026-11-15 08:00:00'),
 (2, 3, '2026-11-25', '2026-11-27', 'rendue', '2026-11-20 09:30:00'),
 (3, 3, '2026-11-28', '2026-12-01', 'annulee', '2026-11-22 10:00:00'),
 (4, 2, '2026-12-04', '2026-12-06', 'en_cours', '2026-11-30 14:00:00'),
 (5, 3, '2026-12-07', '2026-12-10', 'en_cours', '2026-12-02 11:00:00'),
 (6, 3, '2026-12-12', '2026-12-15', 'reservee', '2026-12-05 15:00:00'),
 (7, 2, '2026-12-18', '2026-12-22', 'reservee', '2026-12-07 16:00:00'),
 (1, 3, '2026-12-09', '2026-12-11', 'reservee', '2026-12-08 08:30:00'),
 (8, 3, '2026-12-20', '2026-12-21', 'brouillon', '2026-12-08 10:00:00');

INSERT INTO order_lines (order_id, product_id, quantity, unit_price) VALUES
 (4, 10, 2, 10000),   -- 2 sièges bébé sortis avec la location en cours n° 4 (alerte de stock bas de démonstration)
 (1, 1, 1, 120000),
 (1, 10, 1, 10000),
 (2, 4, 1, 250000),
 (2, 9, 1, 50000),
 (3, 6, 1, 300000),
 (4, 7, 1, 220000),
 (5, 5, 1, 240000),
 (5, 11, 1, 15000),
 (6, 2, 1, 130000),
 (7, 6, 1, 300000),
 (7, 9, 1, 50000),
 (8, 8, 1, 210000),
 (9, 1, 1, 120000),
 (9, 10, 2, 10000);

-- Total de chaque location : même formule que Order::recalculateTotal
UPDATE orders SET
    updated_at = created_at,
    total = (SELECT COALESCE(SUM(l.unit_price * l.quantity), 0) FROM order_lines l WHERE l.order_id = orders.id)
          * (CAST(julianday(end_date) - julianday(start_date) AS INTEGER) + 1);

-- Historique des statuts des locations de démonstration (niveau 3).
-- Chaque location part de « brouillon » ; les étapes suivantes sont reconstituées selon son statut actuel :
-- réservée : +1 h ; remise (en cours) : le matin du 1er jour ; rendue : le soir du dernier jour.
-- Les validations et remises sont attribuées à la personne qui a saisi la location, les annulations à la gérante (id 2).
INSERT INTO order_status_history (order_id, old_status, new_status, user_id, created_at)
SELECT id, NULL, 'brouillon', user_id, created_at FROM orders;

INSERT INTO order_status_history (order_id, old_status, new_status, user_id, created_at)
SELECT id, 'brouillon', 'reservee', user_id, datetime(created_at, '+1 hour')
FROM orders WHERE status IN ('reservee', 'en_cours', 'rendue');

INSERT INTO order_status_history (order_id, old_status, new_status, user_id, created_at)
SELECT id, 'reservee', 'en_cours', user_id, start_date || ' 05:00:00'
FROM orders WHERE status IN ('en_cours', 'rendue');

INSERT INTO order_status_history (order_id, old_status, new_status, user_id, created_at)
SELECT id, 'en_cours', 'rendue', user_id, end_date || ' 14:00:00'
FROM orders WHERE status = 'rendue';

INSERT INTO order_status_history (order_id, old_status, new_status, user_id, created_at)
SELECT id, 'brouillon', 'annulee', 2, datetime(created_at, '+2 days')
FROM orders WHERE status = 'annulee';

-- Seuils d'alerte « stock bas » (niveau 3, partie 2) : options seulement ; un véhicule seul n'a pas de seuil.
-- Chauffeur : alerte quand plus aucun n'est libre ; siège bébé et GPS : alerte quand il en reste 1 ou moins.
UPDATE products SET low_stock_threshold = 0 WHERE name = 'Chauffeur';
UPDATE products SET low_stock_threshold = 1 WHERE name IN ('Siège bébé', 'GPS');


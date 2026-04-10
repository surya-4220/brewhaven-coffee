-- ─────────────────────────────────────────────────────────────
--  BrewHaven Coffee — Database Schema
--  Run once on your MySQL / RDS instance:
--    mysql -u root -p < setup/schema.sql
-- ─────────────────────────────────────────────────────────────

CREATE DATABASE IF NOT EXISTS brewhaven
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE brewhaven;

-- ── ORDERS ────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS orders (
    id              INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    order_ref       VARCHAR(20)      NOT NULL UNIQUE,
    customer_name   VARCHAR(100)     NOT NULL,
    customer_email  VARCHAR(255)     NOT NULL,
    customer_phone  VARCHAR(30)      NOT NULL,
    items_json      TEXT             NOT NULL,
    milk_choice     ENUM('whole','skimmed','oat','almond','soy','none') NOT NULL DEFAULT 'whole',
    size            ENUM('small','medium','large')                       NOT NULL DEFAULT 'medium',
    notes           TEXT,
    total_pence     INT UNSIGNED     NOT NULL DEFAULT 0,
    status          ENUM('pending','preparing','ready','collected','cancelled') NOT NULL DEFAULT 'pending',
    created_at      DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    KEY idx_order_ref   (order_ref),
    KEY idx_status      (status),
    KEY idx_created_at  (created_at),
    KEY idx_email       (customer_email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Online orders placed via the website';

-- ── RESERVATIONS ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS reservations (
    id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    res_ref             VARCHAR(20)  NOT NULL UNIQUE,
    customer_name       VARCHAR(100) NOT NULL,
    customer_email      VARCHAR(255) NOT NULL,
    customer_phone      VARCHAR(30)  NOT NULL,
    reservation_date    DATE         NOT NULL,
    reservation_time    TIME         NOT NULL,
    guests              TINYINT UNSIGNED NOT NULL DEFAULT 2,
    notes               TEXT,
    status              ENUM('confirmed','cancelled','no_show','completed') NOT NULL DEFAULT 'confirmed',
    created_at          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    KEY idx_res_ref     (res_ref),
    KEY idx_date_time   (reservation_date, reservation_time),
    KEY idx_status      (status),
    KEY idx_email       (customer_email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Table reservations';

-- ── MENU ITEMS (for admin/API use) ────────────────────────────
CREATE TABLE IF NOT EXISTS menu_items (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug        VARCHAR(60)  NOT NULL UNIQUE,
    name        VARCHAR(100) NOT NULL,
    category    ENUM('espresso','filter','cold','tea','food') NOT NULL,
    description TEXT,
    price_pence INT UNSIGNED NOT NULL DEFAULT 0,
    is_vegan    TINYINT(1)   NOT NULL DEFAULT 0,
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    KEY idx_category (category),
    KEY idx_active   (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Coffee shop menu items';

-- ── SEED MENU DATA ────────────────────────────────────────────
INSERT IGNORE INTO menu_items (slug, name, category, description, price_pence, is_vegan) VALUES
('espresso',              'Espresso',                 'espresso', 'Single or double shot of our house blend',          250, 1),
('flat_white',            'Flat White',               'espresso', 'Ristretto shots with silky micro-foamed milk',      380, 0),
('oat_latte',             'Oat Latte',                'espresso', 'Double espresso with steamed oat milk',             420, 1),
('cappuccino',            'Cappuccino',               'espresso', 'Classic Italian espresso with foam cap',            360, 0),
('cortado',               'Cortado',                  'espresso', 'Equal parts espresso and warm milk',                340, 0),
('americano',             'Americano',                'espresso', 'Espresso topped with hot water',                    300, 1),
('v60_pour_over',         'V60 Pour Over',            'filter',   'Weekly rotating single origin, brewed by hand',     480, 1),
('batch_filter',          'Batch Filter',             'filter',   'Fresh batch brewed every 30 minutes',               280, 1),
('chemex_two_cup',        'Chemex (2-cup)',            'filter',   'Brewed tableside, serves two',                      750, 1),
('cold_brew',             'Cold Brew',                'cold',     '18-hour cold-steeped single origin over ice',       400, 1),
('cold_brew_caramel',     'Salted Caramel Cold Brew', 'cold',     'Cold brew with salted caramel cream',               450, 0),
('iced_matcha_latte',     'Iced Matcha Latte',        'cold',     'Ceremonial matcha with oat milk over ice',          420, 1),
('matcha_oat_latte',      'Matcha Oat Latte',         'tea',      'Ceremonial matcha with steamed oat milk',           420, 1),
('masala_chai_latte',     'Masala Chai Latte',        'tea',      'House-spiced black tea with steamed milk',          380, 0),
('hot_chocolate',         'Hot Chocolate',            'tea',      'Belgian dark chocolate with steamed milk',          380, 0),
('butter_croissant',      'Butter Croissant',         'food',     'French all-butter croissant, baked fresh',          290, 0),
('almond_croissant',      'Almond Croissant',         'food',     'Frangipane-filled with flaked almonds',             350, 0),
('banana_bread',          'Banana Bread',             'food',     'Moist, walnut, hint of cinnamon',                   320, 1),
('avocado_toast',         'Avocado Toast',            'food',     'Smashed avocado on sourdough with chilli',          750, 1),
('granola_bowl',          'Granola Bowl',             'food',     'House granola, coconut yoghurt, fresh berries',     650, 1);

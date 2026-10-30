-- =====================================================================
-- Coin Vault - database schema
-- MySQL 5.7+ / MariaDB 10.3+
--
-- Import: phpMyAdmin -> Import -> this file
--     or: mysql -u root < backend/db/schema.sql
-- =====================================================================

CREATE DATABASE IF NOT EXISTS coins_app
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE coins_app;

-- ---------------------------------------------------------------------
-- countries: every country that issues euro coins
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS countries (
    id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code  CHAR(2)      NOT NULL,              -- ISO 3166-1 alpha-2 (GR, DE, IT...)
    name  VARCHAR(100) NOT NULL,

    PRIMARY KEY (id),
    UNIQUE KEY uq_countries_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- catalog_coins: reference list of every coin that EXISTS
-- (filled from the images in assets/images). Needed for the
-- "missing coins" checklist and the completion percentage per country,
-- because the collection alone cannot tell us what we do NOT have.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS catalog_coins (
    id               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    nominal_value    DECIMAL(3,2)  NOT NULL,          -- 2.00, 1.00, 0.50 ...
    country_id       INT UNSIGNED  NOT NULL,
    year             SMALLINT UNSIGNED NULL,          -- NULL when the year is unknown
    issue_number     TINYINT UNSIGNED NOT NULL DEFAULT 0, -- 1, 2, 3 when a country issues several coins in one year
    is_commemorative BOOLEAN       NOT NULL DEFAULT FALSE,
    title            VARCHAR(255)  NULL,
    image_path       VARCHAR(255)  NOT NULL,          -- relative path, e.g. assets/images/...

    PRIMARY KEY (id),
    UNIQUE KEY uq_catalog_image (image_path),
    KEY idx_catalog_filter (nominal_value, country_id, year),
    CONSTRAINT fk_catalog_country
        FOREIGN KEY (country_id) REFERENCES countries (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- coins: the coins that are actually in MY collection
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS coins (
    id               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    catalog_id       INT UNSIGNED  NULL,              -- link to catalog_coins (NULL for coins not in the catalog)
    nominal_value    DECIMAL(3,2)  NOT NULL,
    country_id       INT UNSIGNED  NOT NULL,
    year             SMALLINT UNSIGNED NULL,
    is_commemorative BOOLEAN       NOT NULL DEFAULT FALSE,
    title            VARCHAR(255)  NULL,
    description      TEXT          NULL,
    image_path       VARCHAR(255)  NOT NULL,          -- my photo, e.g. uploads/coins/abc123.jpg (required: proof that I own the coin)
    quantity         INT UNSIGNED  NOT NULL DEFAULT 1,
    created_at       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    KEY idx_coins_filter (nominal_value, country_id, year),
    KEY idx_coins_catalog (catalog_id),
    CONSTRAINT fk_coins_country
        FOREIGN KEY (country_id) REFERENCES countries (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_coins_catalog
        FOREIGN KEY (catalog_id) REFERENCES catalog_coins (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_coins_quantity CHECK (quantity >= 1),
    CONSTRAINT chk_coins_photo CHECK (image_path <> '')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- users: the account(s) that can log in (this app has only one: mine).
-- Created with: php backend/scripts/set_password.php <username>
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username      VARCHAR(50)  NOT NULL,
    password_hash VARCHAR(255) NOT NULL,           -- password_hash() result, never the password itself
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- login_attempts: failed logins, to block password guessing
-- (too many failures from one IP address in a short time)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS login_attempts (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ip           VARCHAR(45)  NOT NULL,             -- IPv4 or IPv6
    attempted_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    KEY idx_attempts_ip (ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Seed: the 25 countries that issue euro coins
-- (INSERT IGNORE so the script can be run again safely)
-- ---------------------------------------------------------------------
INSERT IGNORE INTO countries (code, name) VALUES
    ('AD', 'Andorra'),
    ('AT', 'Austria'),
    ('BE', 'Belgium'),
    ('BG', 'Bulgaria'),
    ('HR', 'Croatia'),
    ('CY', 'Cyprus'),
    ('EE', 'Estonia'),
    ('FI', 'Finland'),
    ('FR', 'France'),
    ('DE', 'Germany'),
    ('GR', 'Greece'),
    ('IE', 'Ireland'),
    ('IT', 'Italy'),
    ('LV', 'Latvia'),
    ('LT', 'Lithuania'),
    ('LU', 'Luxembourg'),
    ('MT', 'Malta'),
    ('MC', 'Monaco'),
    ('NL', 'Netherlands'),
    ('PT', 'Portugal'),
    ('SM', 'San Marino'),
    ('SK', 'Slovakia'),
    ('SI', 'Slovenia'),
    ('ES', 'Spain'),
    ('VA', 'Vatican City');

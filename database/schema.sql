-- LOKU baseline schema for MySQL 8.0+.
-- Run this against an empty database with a deployment administrator account.
-- The runtime account should receive only the grants in app-grants.sql.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS klientet (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    emri VARCHAR(100) NOT NULL,
    telefoni VARCHAR(30) NOT NULL DEFAULT '',
    username VARCHAR(50) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_klientet_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS parukerite (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    emri VARCHAR(120) NOT NULL,
    qyteti VARCHAR(80) NOT NULL,
    adresa VARCHAR(200) NOT NULL,
    telefoni VARCHAR(30) NOT NULL,
    pershkrimi VARCHAR(1000) NOT NULL DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_parukerite_qyteti (qyteti)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS parukeri_users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    parukeria_id INT UNSIGNED NOT NULL,
    username VARCHAR(50) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_parukeri_users_username (username),
    KEY ix_parukeri_users_parukeria (parukeria_id),
    CONSTRAINT fk_parukeri_users_parukeria FOREIGN KEY (parukeria_id) REFERENCES parukerite (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS punetoret (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    parukeria_id INT UNSIGNED NOT NULL,
    emri VARCHAR(100) NOT NULL,
    aktive TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_punetoret_parukeria_aktive (parukeria_id, aktive),
    CONSTRAINT fk_punetoret_parukeria FOREIGN KEY (parukeria_id) REFERENCES parukerite (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sherbimet (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    parukeria_id INT UNSIGNED NOT NULL,
    emri VARCHAR(150) NOT NULL,
    pershkrimi VARCHAR(1000) NOT NULL DEFAULT '',
    cmimi DECIMAL(10,2) NOT NULL,
    kohezgjatja_minuta SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_sherbimet_parukeria_emri (parukeria_id, emri),
    KEY ix_sherbimet_parukeria (parukeria_id),
    CONSTRAINT fk_sherbimet_parukeria FOREIGN KEY (parukeria_id) REFERENCES parukerite (id) ON DELETE CASCADE,
    CONSTRAINT chk_sherbimet_cmimi CHECK (cmimi >= 0),
    CONSTRAINT chk_sherbimet_kohezgjatja CHECK (kohezgjatja_minuta BETWEEN 1 AND 1440)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS oraret_parukerive (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    parukeria_id INT UNSIGNED NOT NULL,
    dita_javes TINYINT UNSIGNED NOT NULL,
    ora_hapjes TIME NOT NULL,
    ora_mbylljes TIME NOT NULL,
    pushim TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_oraret_parukeria_dita (parukeria_id, dita_javes),
    CONSTRAINT fk_oraret_parukeria FOREIGN KEY (parukeria_id) REFERENCES parukerite (id) ON DELETE CASCADE,
    CONSTRAINT chk_oraret_dita CHECK (dita_javes BETWEEN 1 AND 7),
    CONSTRAINT chk_oraret_koha CHECK (ora_mbylljes > ora_hapjes OR pushim = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rezervimet (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    klient_id INT UNSIGNED NULL,
    emri_klientit VARCHAR(100) NOT NULL,
    telefoni VARCHAR(30) NOT NULL,
    sherbimi_id INT UNSIGNED NULL,
    sherbimi VARCHAR(150) NOT NULL,
    cmimi DECIMAL(10,2) NOT NULL DEFAULT 0,
    kohezgjatja_minuta SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    data_rezervimit DATE NOT NULL,
    ora_rezervimit TIME NOT NULL,
    parukeria_id INT UNSIGNED NOT NULL,
    statusi VARCHAR(20) NOT NULL DEFAULT 'Ne pritje',
    punetore_id INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_rezervimet_worker_time (parukeria_id, data_rezervimit, punetore_id, statusi),
    KEY ix_rezervimet_salon_time (parukeria_id, data_rezervimit, ora_rezervimit),
    CONSTRAINT fk_rezervimet_klient FOREIGN KEY (klient_id) REFERENCES klientet (id) ON DELETE SET NULL,
    CONSTRAINT fk_rezervimet_sherbim FOREIGN KEY (sherbimi_id) REFERENCES sherbimet (id) ON DELETE SET NULL,
    CONSTRAINT fk_rezervimet_parukeria FOREIGN KEY (parukeria_id) REFERENCES parukerite (id) ON DELETE CASCADE,
    CONSTRAINT fk_rezervimet_punetore FOREIGN KEY (punetore_id) REFERENCES punetoret (id) ON DELETE SET NULL,
    CONSTRAINT chk_rezervimet_status CHECK (statusi IN ('Ne pritje', 'Konfirmuar', 'Anuluar'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_admin_users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_type ENUM('customer', 'provider', 'admin') NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    token_hash BINARY(32) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_password_reset_token (token_hash),
    KEY ix_password_reset_lookup (user_type, user_id, expires_at, used_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

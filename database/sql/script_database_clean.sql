-- --------------------------------------------------------------------
-- Nama    : Pram45
-- Tanggal : 08 - 09 - 2026
-- Catatan : Pembuatan Database DBGV (versi rapi)
-- Target  : MySQL 8.0.16+ / MariaDB 10.2+  (butuh CHECK constraint &
--           generated column STORED)
-- --------------------------------------------------------------------

CREATE DATABASE IF NOT EXISTS DBGV
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE DBGV;

SET NAMES utf8mb4;
SET time_zone = '+07:00';

-- Script ini idempoten: aman dijalankan ulang. Urutan DROP = anak dulu.
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS data_instagram;
DROP TABLE IF EXISTS data_tiktok;
DROP TABLE IF EXISTS data_twitter;
DROP TABLE IF EXISTS data_thread;
DROP TABLE IF EXISTS data_youtube;
DROP TABLE IF EXISTS influencer_categories;
DROP TABLE IF EXISTS master_categories;
DROP TABLE IF EXISTS influencers;
DROP TABLE IF EXISTS region;
DROP TABLE IF EXISTS role_permissions;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS permissions;
DROP TABLE IF EXISTS roles;
SET FOREIGN_KEY_CHECKS = 1;

-- ====================================================================
-- 1. AUTENTIKASI & HAK AKSES (RBAC)
-- ====================================================================

CREATE TABLE roles (
    id          SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_name   VARCHAR(50)  NOT NULL,
    description VARCHAR(255) NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_roles_role_name UNIQUE (role_name)
) ENGINE=InnoDB;

CREATE TABLE permissions (
    id              SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    permission_code VARCHAR(100) NOT NULL,
    resource        VARCHAR(50)  NOT NULL,
    action          ENUM('create','read','update','delete') NOT NULL,
    description     VARCHAR(255) NULL,
    CONSTRAINT uq_permissions_code UNIQUE (permission_code),
    CONSTRAINT uq_permissions_resource_action UNIQUE (resource, action)
) ENGINE=InnoDB;

CREATE TABLE role_permissions (
    role_id       SMALLINT UNSIGNED NOT NULL,
    permission_id SMALLINT UNSIGNED NOT NULL,
    granted_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (role_id, permission_id),
    CONSTRAINT fk_role_permissions_role
        FOREIGN KEY (role_id) REFERENCES roles(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_role_permissions_permission
        FOREIGN KEY (permission_id) REFERENCES permissions(id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_id       SMALLINT UNSIGNED NOT NULL,
    username      VARCHAR(100) NOT NULL,
    email         VARCHAR(150) NULL,
    password_hash VARCHAR(255) NOT NULL,
    nama_lengkap  VARCHAR(150) NULL,
    is_active     BOOLEAN NOT NULL DEFAULT TRUE,
    last_login_at TIMESTAMP NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                  ON UPDATE CURRENT_TIMESTAMP,
    deleted_at    TIMESTAMP NULL,
    CONSTRAINT uq_users_username UNIQUE (username),
    CONSTRAINT uq_users_email UNIQUE (email),
    CONSTRAINT fk_users_role
        FOREIGN KEY (role_id) REFERENCES roles(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ====================================================================
-- 2. WILAYAH
-- ====================================================================

CREATE TABLE region (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    city       VARCHAR(100) NULL,
    province   VARCHAR(100) NULL,
    country    VARCHAR(100) NOT NULL DEFAULT 'Indonesia',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
               ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ====================================================================
-- 3. INFLUENCER (entitas induk)
-- ====================================================================

CREATE TABLE influencers (
    id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    input_date       DATE NULL
                     COMMENT 'Tanggal penerimaan/input manual; created_at = waktu record dibuat',
    nama             VARCHAR(150) NOT NULL,
    tanggal_lahir    DATE NULL,
    gender           ENUM('L','P') NULL,
    region_id        INT UNSIGNED NULL,
    cp_nama          VARCHAR(150) NULL,
    cp_no_hp         VARCHAR(50)  NULL,
    catatan_tambahan TEXT NULL,
    sumber_data      VARCHAR(100) NULL,
    created_by       INT UNSIGNED NULL,
    updated_by       INT UNSIGNED NULL,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                     ON UPDATE CURRENT_TIMESTAMP,
    deleted_at       TIMESTAMP NULL,
    is_active        BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT fk_influencers_region
        FOREIGN KEY (region_id) REFERENCES region(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_influencers_created_by
        FOREIGN KEY (created_by) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_influencers_updated_by
        FOREIGN KEY (updated_by) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ====================================================================
-- 4. KATEGORI (master 2 tingkat: parent_id NULL = main, selain itu = sub)
--    Backend wajib memastikan: induk harus main category, tidak membentuk
--    siklus, main category beranak tidak boleh jadi subcategory (maks 2 tingkat).
--    is_active = FALSE menyembunyikan master beserta pemakaiannya.
-- ====================================================================

CREATE TABLE master_categories (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    parent_id  BIGINT UNSIGNED NULL,
    name       VARCHAR(100) NOT NULL,
    root_name  VARCHAR(100) GENERATED ALWAYS AS
               (CASE WHEN parent_id IS NULL THEN name ELSE NULL END) STORED,
    is_active  BOOLEAN NOT NULL DEFAULT TRUE,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
               ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_mc_root UNIQUE (root_name),
    CONSTRAINT uq_mc_parent_name UNIQUE (parent_id, name),
    CONSTRAINT chk_mc_name CHECK (CHAR_LENGTH(TRIM(name)) > 0),
    CONSTRAINT fk_mc_parent
        FOREIGN KEY (parent_id) REFERENCES master_categories(id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_mc_creator
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_mc_updater
        FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE influencer_categories (
    id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    influencer_id BIGINT UNSIGNED NOT NULL,
    category_id   BIGINT UNSIGNED NOT NULL,
    created_by    INT UNSIGNED NULL,
    updated_by    INT UNSIGNED NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                  ON UPDATE CURRENT_TIMESTAMP,
    deleted_at    TIMESTAMP NULL,
    CONSTRAINT uq_ic_pair UNIQUE (influencer_id, category_id),
    CONSTRAINT fk_ic_influencer
        FOREIGN KEY (influencer_id) REFERENCES influencers(id) ON DELETE CASCADE,
    CONSTRAINT fk_ic_category
        FOREIGN KEY (category_id) REFERENCES master_categories(id) ON DELETE RESTRICT,
    CONSTRAINT fk_ic_creator
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_ic_updater
        FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ====================================================================
-- 5. DATA AKUN PER PLATFORM
--    tier & er dihitung backend (tier dari followers, er dari metrik).
--    Satu influencer boleh punya banyak akun lintas platform.
-- ====================================================================

CREATE TABLE data_instagram (
    id                     BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    influencer_id          BIGINT UNSIGNED NOT NULL,
    username               VARCHAR(100) NOT NULL,
    link                   VARCHAR(500) NULL,
    followers              BIGINT UNSIGNED NOT NULL DEFAULT 0,
    tier                   VARCHAR(50) NULL,
    er                     DECIMAL(5,2) NULL COMMENT 'Persentase 0-100; NULL = belum diukur',
    rate_reels             BIGINT UNSIGNED NULL,
    rate_feed              BIGINT UNSIGNED NULL,
    rate_carousel_post     BIGINT UNSIGNED NULL,
    rate_ig_story          BIGINT UNSIGNED NULL,
    rate_tag_collaboration BIGINT UNSIGNED NULL,
    rate_boost_ads         BIGINT UNSIGNED NULL,
    rate_owning            BIGINT UNSIGNED NULL,
    catatan                TEXT NULL,
    created_by             INT UNSIGNED NULL,
    updated_by             INT UNSIGNED NULL,
    created_at             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                           ON UPDATE CURRENT_TIMESTAMP,
    deleted_at             TIMESTAMP NULL,
    is_active              BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT uq_instagram_username UNIQUE (username),
    CONSTRAINT chk_instagram_er CHECK (er BETWEEN 0 AND 100),
    CONSTRAINT fk_instagram_influencer
        FOREIGN KEY (influencer_id) REFERENCES influencers(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_instagram_created_by
        FOREIGN KEY (created_by) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_instagram_updated_by
        FOREIGN KEY (updated_by) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE data_tiktok (
    id                      BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    influencer_id           BIGINT UNSIGNED NOT NULL,
    username                VARCHAR(100) NOT NULL,
    link                    VARCHAR(500) NULL,
    followers               BIGINT UNSIGNED NOT NULL DEFAULT 0,
    tier                    VARCHAR(50) NULL,
    er                      DECIMAL(5,2) NULL COMMENT 'Persentase 0-100; NULL = belum diukur',
    rate_video_tiktok       BIGINT UNSIGNED NULL,
    rate_video_yellow_cart  BIGINT UNSIGNED NULL,
    rate_owning             BIGINT UNSIGNED NULL,
    rate_tag_collab         BIGINT UNSIGNED NULL,
    rate_live_stream        BIGINT UNSIGNED NULL,
    rate_live_exclusive     BIGINT UNSIGNED NULL,
    rate_boost_ads          BIGINT UNSIGNED NULL,
    catatan                 TEXT NULL,
    created_by              INT UNSIGNED NULL,
    updated_by              INT UNSIGNED NULL,
    created_at              TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at              TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                            ON UPDATE CURRENT_TIMESTAMP,
    deleted_at              TIMESTAMP NULL,
    is_active               BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT uq_tiktok_username UNIQUE (username),
    CONSTRAINT chk_tiktok_er CHECK (er BETWEEN 0 AND 100),
    CONSTRAINT fk_tiktok_influencer
        FOREIGN KEY (influencer_id) REFERENCES influencers(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_tiktok_created_by
        FOREIGN KEY (created_by) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_tiktok_updated_by
        FOREIGN KEY (updated_by) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE data_twitter (
    id                   BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    influencer_id        BIGINT UNSIGNED NOT NULL,
    username             VARCHAR(100) NOT NULL,
    link                 VARCHAR(500) NULL,
    followers            BIGINT UNSIGNED NOT NULL DEFAULT 0,
    tier                 VARCHAR(50) NULL,
    er                   DECIMAL(5,2) NULL COMMENT 'Persentase 0-100; NULL = belum diukur',
    rate_1x_thread       BIGINT UNSIGNED NULL,
    rate_multiple_thread BIGINT UNSIGNED NULL,
    rate_text_photo      BIGINT UNSIGNED NULL,
    rate_carousel_post   BIGINT UNSIGNED NULL,
    rate_text_video      BIGINT UNSIGNED NULL,
    catatan              TEXT NULL,
    created_by           INT UNSIGNED NULL,
    updated_by           INT UNSIGNED NULL,
    created_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                         ON UPDATE CURRENT_TIMESTAMP,
    deleted_at           TIMESTAMP NULL,
    is_active            BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT uq_twitter_username UNIQUE (username),
    CONSTRAINT chk_twitter_er CHECK (er BETWEEN 0 AND 100),
    CONSTRAINT fk_twitter_influencer
        FOREIGN KEY (influencer_id) REFERENCES influencers(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_twitter_created_by
        FOREIGN KEY (created_by) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_twitter_updated_by
        FOREIGN KEY (updated_by) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE data_thread (
    id                   BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    influencer_id        BIGINT UNSIGNED NOT NULL,
    username             VARCHAR(100) NOT NULL,
    link                 VARCHAR(500) NULL,
    followers            BIGINT UNSIGNED NOT NULL DEFAULT 0,
    tier                 VARCHAR(50) NULL,
    er                   DECIMAL(5,2) NULL COMMENT 'Persentase 0-100; NULL = belum diukur',
    rate_1x_thread       BIGINT UNSIGNED NULL,
    rate_multiple_thread BIGINT UNSIGNED NULL,
    rate_photo_post      BIGINT UNSIGNED NULL,
    rate_video_post      BIGINT UNSIGNED NULL,
    rate_carousel_post   BIGINT UNSIGNED NULL,
    catatan              TEXT NULL,
    created_by           INT UNSIGNED NULL,
    updated_by           INT UNSIGNED NULL,
    created_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                         ON UPDATE CURRENT_TIMESTAMP,
    deleted_at           TIMESTAMP NULL,
    is_active            BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT uq_thread_username UNIQUE (username),
    CONSTRAINT chk_thread_er CHECK (er BETWEEN 0 AND 100),
    CONSTRAINT fk_thread_influencer
        FOREIGN KEY (influencer_id) REFERENCES influencers(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_thread_created_by
        FOREIGN KEY (created_by) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_thread_updated_by
        FOREIGN KEY (updated_by) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE data_youtube (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    influencer_id       BIGINT UNSIGNED NOT NULL,
    username            VARCHAR(100) NOT NULL,
    link                VARCHAR(500) NULL,
    followers           BIGINT UNSIGNED NOT NULL DEFAULT 0,
    tier                VARCHAR(50) NULL,
    er                  DECIMAL(5,2) NULL COMMENT 'Persentase 0-100; NULL = belum diukur',
    rate_video_long     BIGINT UNSIGNED NULL,
    rate_video_shorts   BIGINT UNSIGNED NULL,
    rate_community_tab  BIGINT UNSIGNED NULL,
    rate_live_stream    BIGINT UNSIGNED NULL,
    catatan             TEXT NULL,
    created_by          INT UNSIGNED NULL,
    updated_by          INT UNSIGNED NULL,
    created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                        ON UPDATE CURRENT_TIMESTAMP,
    deleted_at          TIMESTAMP NULL,
    is_active           BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT uq_youtube_username UNIQUE (username),
    CONSTRAINT chk_youtube_er CHECK (er BETWEEN 0 AND 100),
    CONSTRAINT fk_youtube_influencer
        FOREIGN KEY (influencer_id) REFERENCES influencers(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_youtube_created_by
        FOREIGN KEY (created_by) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_youtube_updated_by
        FOREIGN KEY (updated_by) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ====================================================================
-- Selesai. Lanjutkan dengan seed_rbac.sql untuk mengisi roles/permissions
-- (tanpa itu tabel users tidak bisa diisi karena role_id NOT NULL).
-- ====================================================================

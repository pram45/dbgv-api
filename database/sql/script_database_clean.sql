-- --------------------------------------------------------------------
-- Nama    : Pram45
-- Tanggal : 08 - 09 - 2026
-- Revisi  : 12 - 10 - 2026
-- Catatan : Pembuatan Database DBGV
--           Revisi: (1) tier dipisah ke tabel sendiri `tiers` (berbasis
--           rentang followers; kolom tier VARCHAR di tabel data_* diganti
--           tier_id FK, diisi otomatis oleh trigger setiap followers berubah).
--           (3) 10 trigger (BEFORE INSERT/UPDATE x 5 tabel data_*) pengisi
--           tier_id otomatis dari tabel tiers berdasarkan followers.
--           (4) tabel data_twitter diganti nama menjadi data_x.
--           (2) RBAC dilengkapi: 3 level role (super_admin, admin, user)
--           + seed permissions & role_permissions + 1 user super_admin awal.
--           Perbaikan: nama database diseragamkan `dbgv`.
-- --------------------------------------------------------------------
CREATE DATABASE IF NOT EXISTS dbgv
  CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
USE dbgv;

SET NAMES utf8mb4;

-- Idempoten: aman dijalankan ulang. Urutan DROP = view & anak dulu.
DROP VIEW IF EXISTS v_kol_ringkas;
DROP VIEW IF EXISTS v_kol_tiktok;
DROP VIEW IF EXISTS v_kol_instagram;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS data_instagram;
DROP TABLE IF EXISTS data_tiktok;
DROP TABLE IF EXISTS data_x;
DROP TABLE IF EXISTS data_twitter;
DROP TABLE IF EXISTS data_thread;
DROP TABLE IF EXISTS data_youtube;
DROP TABLE IF EXISTS tiers;
DROP TABLE IF EXISTS influencer_categories;
DROP TABLE IF EXISTS master_categories;
DROP TABLE IF EXISTS influencers;
DROP TABLE IF EXISTS region;
DROP TABLE IF EXISTS role_permissions;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS permissions;
DROP TABLE IF EXISTS roles;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE roles (
    id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(50) NOT NULL,
    description VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_roles_role_name UNIQUE (role_name)
) ENGINE=InnoDB;

CREATE TABLE permissions (
    id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    permission_code VARCHAR(100) NOT NULL,
    resource VARCHAR(50) NOT NULL,
    action ENUM('create', 'read', 'update', 'delete') NOT NULL,
    description VARCHAR(255) NULL,
    CONSTRAINT uq_permissions_code UNIQUE (permission_code),
    CONSTRAINT uq_permissions_resource_action UNIQUE (resource, action)
) ENGINE=InnoDB;

CREATE TABLE role_permissions (
    role_id SMALLINT UNSIGNED NOT NULL,
    permission_id SMALLINT UNSIGNED NOT NULL,
    granted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (role_id, permission_id),
    CONSTRAINT fk_role_permissions_role
        FOREIGN KEY (role_id) REFERENCES roles(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_role_permissions_permission
        FOREIGN KEY (permission_id) REFERENCES permissions(id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_id SMALLINT UNSIGNED NOT NULL,
    username VARCHAR(100) NOT NULL,
    email VARCHAR(150) NULL,
    password_hash VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(150) NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    last_login_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    CONSTRAINT uq_users_username UNIQUE (username),
    CONSTRAINT uq_users_email UNIQUE (email),
    CONSTRAINT fk_users_role
        FOREIGN KEY (role_id) REFERENCES roles(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- --------------------------------------------------------------------
-- SEED RBAC: 3 tingkatan role
--   super_admin : semua akses, termasuk tambah/hapus akses user (kelola user & role)
--   admin       : sama seperti user + boleh delete data (tanpa kelola user/role)
--   user        : input, update, view; TIDAK boleh delete
-- --------------------------------------------------------------------
INSERT INTO roles (role_name, description) VALUES
    ('super_admin', 'Akses penuh termasuk tambah/hapus akses user (kelola user & role)'),
    ('admin',       'Kelola data KOL termasuk delete data; tanpa kelola user/role'),
    ('user',        'Input, update, view data; tidak boleh delete');

INSERT INTO permissions (permission_code, resource, action) VALUES
    ('influencer.create','influencer','create'),('influencer.read','influencer','read'),
    ('influencer.update','influencer','update'),('influencer.delete','influencer','delete'),
    ('account.create','account','create'),('account.read','account','read'),
    ('account.update','account','update'),('account.delete','account','delete'),
    ('tier.create','tier','create'),('tier.read','tier','read'),
    ('tier.update','tier','update'),('tier.delete','tier','delete'),
    ('category.create','category','create'),('category.read','category','read'),
    ('category.update','category','update'),('category.delete','category','delete'),
    ('user.create','user','create'),('user.read','user','read'),
    ('user.update','user','update'),('user.delete','user','delete'),
    ('role.create','role','create'),('role.read','role','read'),
    ('role.update','role','update'),('role.delete','role','delete');

-- super_admin (id 1): semua permission
INSERT INTO role_permissions (role_id, permission_id)
    SELECT 1, id FROM permissions;

-- admin (id 2): full CRUD data (influencer, account, tier, category); tanpa user/role
INSERT INTO role_permissions (role_id, permission_id)
    SELECT 2, id FROM permissions
    WHERE resource IN ('influencer','account','tier','category');

-- user (id 3): input/update/view data; tanpa delete; tanpa user/role
INSERT INTO role_permissions (role_id, permission_id)
    SELECT 3, id FROM permissions
    WHERE resource IN ('influencer','account','tier','category')
      AND action IN ('create','read','update');

-- User awal super_admin.
-- PENTING: ganti 'GANTI_DENGAN_HASH_ASLI' dengan hasil Hash::make('passwordmu')
-- dari Laravel (atau jalankan RbacSeeder), JANGAN pakai placeholder ini di production.
INSERT INTO users (role_id, username, email, password_hash, nama_lengkap) VALUES
    (1, 'superadmin', 'admin@dbgv.local', 'GANTI_DENGAN_HASH_ASLI', 'Super Admin');

CREATE TABLE region (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    parent_id INT UNSIGNED NULL COMMENT 'NULL = level country; selain itu = anak dari wilayah di atasnya',
    name VARCHAR(100) NOT NULL,
    type ENUM('country','province','kota','kabupaten') NOT NULL
        COMMENT 'country > province > kota/kabupaten',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_region_parent_name UNIQUE (parent_id, name),
    CONSTRAINT chk_region_name CHECK (CHAR_LENGTH(TRIM(name)) > 0),
    CONSTRAINT fk_region_parent FOREIGN KEY (parent_id) REFERENCES region(id)
        ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE influencers (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    input_date DATE NULL COMMENT 'Tanggal penerimaan/input manual; created_at adalah waktu record dibuat',
    nama VARCHAR(150) NOT NULL,
    tanggal_lahir DATE NULL,
    gender ENUM('L', 'P', 'Other') NULL COMMENT 'L=Laki-laki, P=Perempuan, Other=Akun nonperorangan (brand/perusahaan/media/komunitas/keluarga)',
    region_id INT UNSIGNED NULL,
    cp_nama VARCHAR(150) NULL,
    cp_no_hp VARCHAR(50) NULL,
    catatan_tambahan TEXT NULL,
    sumber_data VARCHAR(100) NULL,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    INDEX idx_influencers_nama (nama),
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

CREATE TABLE master_categories (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    parent_id BIGINT UNSIGNED NULL,
    name VARCHAR(100) NOT NULL,
    root_name VARCHAR(100) NULL
        COMMENT 'nama kategori utama; diisi otomatis oleh trigger trg_mc_root_bi/bu',
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_mc_parent_name UNIQUE (parent_id, name),
    CONSTRAINT chk_mc_name CHECK (CHAR_LENGTH(TRIM(name)) > 0),
    CONSTRAINT fk_mc_parent FOREIGN KEY (parent_id) REFERENCES master_categories(id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT fk_mc_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_mc_updater FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- root_name tidak bisa generated column (MySQL melarang subquery/JOIN ke baris
-- lain di generated expression), jadi diisi trigger. Unique nama kategori
-- utama dijaga index fungsional (pengganti uq_mc_root yang lama).
CREATE UNIQUE INDEX uq_mc_main_name
    ON master_categories ((CASE WHEN parent_id IS NULL THEN name END));

DELIMITER $$

CREATE TRIGGER trg_mc_root_bi BEFORE INSERT ON master_categories
FOR EACH ROW
BEGIN
    IF NEW.parent_id IS NULL THEN
        SET NEW.root_name = NEW.name;
    ELSE
        SET NEW.root_name = (SELECT name FROM master_categories WHERE id = NEW.parent_id);
    END IF;
END$$

CREATE TRIGGER trg_mc_root_bu BEFORE UPDATE ON master_categories
FOR EACH ROW
BEGIN
    IF NEW.parent_id IS NULL THEN
        SET NEW.root_name = NEW.name;
    ELSE
        SET NEW.root_name = (SELECT name FROM master_categories WHERE id = NEW.parent_id);
    END IF;
END$$

DELIMITER ;

CREATE TABLE influencer_categories (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    influencer_id BIGINT UNSIGNED NOT NULL,
    platform ENUM('instagram','tiktok','youtube','thread','x') NOT NULL COMMENT 'platform akun yang dikategorikan',
    category_id BIGINT UNSIGNED NOT NULL,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    CONSTRAINT uq_ic_platform_pair UNIQUE (influencer_id, platform, category_id),
    CONSTRAINT fk_ic_influencer FOREIGN KEY (influencer_id) REFERENCES influencers(id) ON DELETE CASCADE,
    CONSTRAINT fk_ic_category FOREIGN KEY (category_id) REFERENCES master_categories(id) ON DELETE RESTRICT,
    CONSTRAINT fk_ic_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_ic_updater FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- --------------------------------------------------------------------
-- TABEL TIER (master, berbasis rentang followers — bukan teks bebas)
-- Cara pakai: tier = baris di mana
--   followers >= min_followers AND (max_followers IS NULL OR followers <= max_followers)
-- Trigger mengisi tier_id otomatis setiap followers INSERT/UPDATE.
-- --------------------------------------------------------------------
CREATE TABLE tiers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL,
    name VARCHAR(50) NOT NULL,
    min_followers BIGINT UNSIGNED NOT NULL,
    max_followers BIGINT UNSIGNED NULL COMMENT 'NULL = tanpa batas atas',
    sort_order INT NOT NULL DEFAULT 0,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_tiers_code UNIQUE (code),
    CONSTRAINT chk_tiers_range CHECK (max_followers IS NULL OR max_followers >= min_followers)
) ENGINE=InnoDB;

INSERT INTO tiers (code, name, min_followers, max_followers, sort_order) VALUES
    ('nano',  'Nano',  1,       9999,   1),
    ('micro', 'Micro', 10000,   99999,  2),
    ('macro', 'Macro', 100000,  999999, 3),
    ('mega',  'Mega',  1000000, NULL,    4);

CREATE TABLE data_instagram (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    influencer_id BIGINT UNSIGNED NOT NULL,
    username VARCHAR(100) NOT NULL,
    link VARCHAR(500) NULL,
    followers BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'NULL = belum diketahui',
    tier_id INT UNSIGNED NULL COMMENT 'FK ke tiers; dihitung trigger dari followers',
    er DECIMAL(5,2) NULL COMMENT 'Persentase 0-100; NULL = belum diukur',
    rate_reels BIGINT UNSIGNED NULL,
    rate_feed BIGINT UNSIGNED NULL,
    rate_carousel_post BIGINT UNSIGNED NULL,
    rate_ig_story BIGINT UNSIGNED NULL,
    rate_tag_collaboration BIGINT UNSIGNED NULL,
    rate_boost_ads BIGINT UNSIGNED NULL,
    rate_owning BIGINT UNSIGNED NULL,
    catatan TEXT NULL,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT uq_instagram_username UNIQUE (username),
    CONSTRAINT chk_instagram_er CHECK (er BETWEEN 0 AND 100),
    CONSTRAINT fk_instagram_tier
        FOREIGN KEY (tier_id) REFERENCES tiers(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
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
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    influencer_id BIGINT UNSIGNED NOT NULL,
    username VARCHAR(100) NOT NULL,
    link VARCHAR(500) NULL,
    followers BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'NULL = belum diketahui',
    tier_id INT UNSIGNED NULL COMMENT 'FK ke tiers; dihitung trigger dari followers',
    er DECIMAL(5,2) NULL COMMENT 'Persentase 0-100; NULL = belum diukur',
    rate_video_tiktok BIGINT UNSIGNED NULL,
    rate_video_yellow_cart BIGINT UNSIGNED NULL,
    rate_carousel_post BIGINT UNSIGNED NULL,
    rate_owning BIGINT UNSIGNED NULL,
    rate_tag_collab BIGINT UNSIGNED NULL,
    rate_live_stream BIGINT UNSIGNED NULL,
    rate_live_exclusive BIGINT UNSIGNED NULL,
    rate_boost_ads BIGINT UNSIGNED NULL,
    catatan TEXT NULL,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT uq_tiktok_username UNIQUE (username),
    CONSTRAINT chk_tiktok_er CHECK (er BETWEEN 0 AND 100),
    CONSTRAINT fk_tiktok_tier
        FOREIGN KEY (tier_id) REFERENCES tiers(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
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

CREATE TABLE data_x (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    influencer_id BIGINT UNSIGNED NOT NULL,
    username VARCHAR(100) NOT NULL,
    link VARCHAR(500) NULL,
    followers BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'NULL = belum diketahui',
    tier_id INT UNSIGNED NULL COMMENT 'FK ke tiers; dihitung trigger dari followers',
    er DECIMAL(5,2) NULL COMMENT 'Persentase 0-100; NULL = belum diukur',
    rate_1x_thread BIGINT UNSIGNED NULL,
    rate_multiple_thread BIGINT UNSIGNED NULL,
    rate_text_photo BIGINT UNSIGNED NULL,
    rate_carousel_post BIGINT UNSIGNED NULL,
    rate_text_video BIGINT UNSIGNED NULL,
    catatan TEXT NULL,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT uq_x_username UNIQUE (username),
    CONSTRAINT chk_x_er CHECK (er BETWEEN 0 AND 100),
    CONSTRAINT fk_x_tier
        FOREIGN KEY (tier_id) REFERENCES tiers(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_x_influencer
        FOREIGN KEY (influencer_id) REFERENCES influencers(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_x_created_by
        FOREIGN KEY (created_by) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_x_updated_by
        FOREIGN KEY (updated_by) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE data_thread (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    influencer_id BIGINT UNSIGNED NOT NULL,
    username VARCHAR(100) NOT NULL,
    link VARCHAR(500) NULL,
    followers BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'NULL = belum diketahui',
    tier_id INT UNSIGNED NULL COMMENT 'FK ke tiers; dihitung trigger dari followers',
    er DECIMAL(5,2) NULL COMMENT 'Persentase 0-100; NULL = belum diukur',
    rate_1x_thread BIGINT UNSIGNED NULL,
    rate_multiple_thread BIGINT UNSIGNED NULL,
    rate_photo_post BIGINT UNSIGNED NULL,
    rate_video_post BIGINT UNSIGNED NULL,
    rate_carousel_post BIGINT UNSIGNED NULL,
    catatan TEXT NULL,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT uq_thread_username UNIQUE (username),
    CONSTRAINT chk_thread_er CHECK (er BETWEEN 0 AND 100),
    CONSTRAINT fk_thread_tier
        FOREIGN KEY (tier_id) REFERENCES tiers(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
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
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    influencer_id BIGINT UNSIGNED NOT NULL,
    username VARCHAR(100) NOT NULL,
    link VARCHAR(500) NULL,
    followers BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'NULL = belum diketahui',
    tier_id INT UNSIGNED NULL COMMENT 'FK ke tiers; dihitung trigger dari followers',
    er DECIMAL(5,2) NULL COMMENT 'Persentase 0-100; NULL = belum diukur',
    rate_video_long BIGINT UNSIGNED NULL,
    rate_video_shorts BIGINT UNSIGNED NULL,
    rate_community_tab BIGINT UNSIGNED NULL,
    rate_live_stream BIGINT UNSIGNED NULL,
    catatan TEXT NULL,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT uq_youtube_username UNIQUE (username),
    CONSTRAINT chk_youtube_er CHECK (er BETWEEN 0 AND 100),
    CONSTRAINT fk_youtube_tier
        FOREIGN KEY (tier_id) REFERENCES tiers(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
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

-- --------------------------------------------------------------------
-- TRIGGER: tier_id otomatis dari tabel tiers berdasarkan followers
-- Setiap INSERT/UPDATE di 5 tabel data_* -> tier_id dihitung ulang.
-- followers NULL -> tidak masuk rentang mana pun -> tier_id = NULL.
-- CATATAN: trigger selalu menimpa tier_id, jadi backend JANGAN mengisi
-- tier_id sendiri.
-- --------------------------------------------------------------------
DELIMITER $$

CREATE TRIGGER trg_instagram_tier_bi BEFORE INSERT ON data_instagram
FOR EACH ROW
BEGIN
    SET NEW.tier_id = (
        SELECT id FROM tiers
        WHERE NEW.followers >= min_followers
          AND (max_followers IS NULL OR NEW.followers <= max_followers)
          AND is_active = TRUE
        ORDER BY sort_order LIMIT 1
    );
END$$

CREATE TRIGGER trg_instagram_tier_bu BEFORE UPDATE ON data_instagram
FOR EACH ROW
BEGIN
    SET NEW.tier_id = (
        SELECT id FROM tiers
        WHERE NEW.followers >= min_followers
          AND (max_followers IS NULL OR NEW.followers <= max_followers)
          AND is_active = TRUE
        ORDER BY sort_order LIMIT 1
    );
END$$

CREATE TRIGGER trg_tiktok_tier_bi BEFORE INSERT ON data_tiktok
FOR EACH ROW
BEGIN
    SET NEW.tier_id = (
        SELECT id FROM tiers
        WHERE NEW.followers >= min_followers
          AND (max_followers IS NULL OR NEW.followers <= max_followers)
          AND is_active = TRUE
        ORDER BY sort_order LIMIT 1
    );
END$$

CREATE TRIGGER trg_tiktok_tier_bu BEFORE UPDATE ON data_tiktok
FOR EACH ROW
BEGIN
    SET NEW.tier_id = (
        SELECT id FROM tiers
        WHERE NEW.followers >= min_followers
          AND (max_followers IS NULL OR NEW.followers <= max_followers)
          AND is_active = TRUE
        ORDER BY sort_order LIMIT 1
    );
END$$

CREATE TRIGGER trg_x_tier_bi BEFORE INSERT ON data_x
FOR EACH ROW
BEGIN
    SET NEW.tier_id = (
        SELECT id FROM tiers
        WHERE NEW.followers >= min_followers
          AND (max_followers IS NULL OR NEW.followers <= max_followers)
          AND is_active = TRUE
        ORDER BY sort_order LIMIT 1
    );
END$$

CREATE TRIGGER trg_x_tier_bu BEFORE UPDATE ON data_x
FOR EACH ROW
BEGIN
    SET NEW.tier_id = (
        SELECT id FROM tiers
        WHERE NEW.followers >= min_followers
          AND (max_followers IS NULL OR NEW.followers <= max_followers)
          AND is_active = TRUE
        ORDER BY sort_order LIMIT 1
    );
END$$

CREATE TRIGGER trg_thread_tier_bi BEFORE INSERT ON data_thread
FOR EACH ROW
BEGIN
    SET NEW.tier_id = (
        SELECT id FROM tiers
        WHERE NEW.followers >= min_followers
          AND (max_followers IS NULL OR NEW.followers <= max_followers)
          AND is_active = TRUE
        ORDER BY sort_order LIMIT 1
    );
END$$

CREATE TRIGGER trg_thread_tier_bu BEFORE UPDATE ON data_thread
FOR EACH ROW
BEGIN
    SET NEW.tier_id = (
        SELECT id FROM tiers
        WHERE NEW.followers >= min_followers
          AND (max_followers IS NULL OR NEW.followers <= max_followers)
          AND is_active = TRUE
        ORDER BY sort_order LIMIT 1
    );
END$$

CREATE TRIGGER trg_youtube_tier_bi BEFORE INSERT ON data_youtube
FOR EACH ROW
BEGIN
    SET NEW.tier_id = (
        SELECT id FROM tiers
        WHERE NEW.followers >= min_followers
          AND (max_followers IS NULL OR NEW.followers <= max_followers)
          AND is_active = TRUE
        ORDER BY sort_order LIMIT 1
    );
END$$

CREATE TRIGGER trg_youtube_tier_bu BEFORE UPDATE ON data_youtube
FOR EACH ROW
BEGIN
    SET NEW.tier_id = (
        SELECT id FROM tiers
        WHERE NEW.followers >= min_followers
          AND (max_followers IS NULL OR NEW.followers <= max_followers)
          AND is_active = TRUE
        ORDER BY sort_order LIMIT 1
    );
END$$

DELIMITER ;

-- --------------------------------------------------------------------
-- VIEW display per platform. ORDER BY tidak disimpan di dalam view
-- (MySQL mengabaikannya); tambahkan ORDER BY saat query view-nya.
-- --------------------------------------------------------------------
CREATE VIEW v_kol_instagram AS
SELECT
    i.id,
    i.nama,
    i.gender,
    CASE
        WHEN r.id IS NULL THEN NULL
        WHEN r.type IN ('kota','kabupaten') THEN CONCAT(r.name, ', ', p.name)
        ELSE r.name
    END AS lokasi,
    ig.username AS username_ig,
    (
        SELECT GROUP_CONCAT(
                   CASE WHEN mc.parent_id IS NULL THEN mc.name
                        ELSE CONCAT(mc.name, ', ', mc.root_name)
                   END
                   ORDER BY mc.name SEPARATOR '; ')
        FROM influencer_categories ic
        JOIN master_categories mc ON mc.id = ic.category_id
        WHERE ic.influencer_id = i.id
          AND ic.platform = 'instagram'
    ) AS kategori_ig,
    ig.followers AS follower_ig,
    t.name AS tier_ig,
    ig.link AS link_ig,
    ig.rate_reels,
    ig.rate_feed,
    ig.rate_carousel_post,
    ig.rate_ig_story,
    ig.rate_owning,
    ig.rate_tag_collaboration,
    ig.rate_boost_ads,
    ig.catatan AS catatan_ig
FROM influencers i
JOIN data_instagram ig ON ig.influencer_id = i.id
LEFT JOIN tiers t ON t.id = ig.tier_id
LEFT JOIN region r ON r.id = i.region_id
LEFT JOIN region p ON p.id = r.parent_id
WHERE i.deleted_at IS NULL
  AND ig.deleted_at IS NULL;

CREATE VIEW v_kol_tiktok AS
SELECT
    i.id,
    i.nama,
    i.gender,
    CASE
        WHEN r.id IS NULL THEN NULL
        WHEN r.type IN ('kota','kabupaten') THEN CONCAT(r.name, ', ', p.name)
        ELSE r.name
    END AS lokasi,
    tt.username AS username_tiktok,
    (
        SELECT GROUP_CONCAT(
                   CASE WHEN mc.parent_id IS NULL THEN mc.name
                        ELSE CONCAT(mc.name, ', ', mc.root_name)
                   END
                   ORDER BY mc.name SEPARATOR '; ')
        FROM influencer_categories ic
        JOIN master_categories mc ON mc.id = ic.category_id
        WHERE ic.influencer_id = i.id
          AND ic.platform = 'tiktok'
    ) AS kategori_tiktok,
    tt.followers AS follower_tiktok,
    t.name AS tier_tiktok,
    tt.link AS link_tiktok,
    tt.rate_video_tiktok,
    tt.rate_video_yellow_cart,
    tt.rate_carousel_post,
    tt.rate_owning,
    tt.rate_tag_collab,
    tt.rate_live_stream,
    tt.rate_live_exclusive,
    tt.rate_boost_ads,
    tt.catatan AS catatan_tiktok
FROM influencers i
JOIN data_tiktok tt ON tt.influencer_id = i.id
LEFT JOIN tiers t ON t.id = tt.tier_id
LEFT JOIN region r ON r.id = i.region_id
LEFT JOIN region p ON p.id = r.parent_id
WHERE i.deleted_at IS NULL
  AND tt.deleted_at IS NULL;

-- Ringkasan lintas platform: satu baris per influencer.
CREATE VIEW v_kol_ringkas AS
SELECT
    i.id,
    i.nama,
    i.gender,
    CASE
        WHEN r.id IS NULL THEN NULL
        WHEN r.type IN ('kota','kabupaten') THEN CONCAT(r.name, ', ', p.name)
        ELSE r.name
    END AS lokasi,
    -- DISTINCT + ORDER BY: ekspresi ORDER BY harus sama persis dengan
    -- ekspresi DISTINCT, kalau tidak MySQL menolak dengan error 3065.
    (
        SELECT GROUP_CONCAT(DISTINCT
                   CASE WHEN mc.parent_id IS NULL THEN mc.name
                        ELSE CONCAT(mc.name, ', ', mc.root_name)
                   END
                   ORDER BY CASE WHEN mc.parent_id IS NULL THEN mc.name
                                 ELSE CONCAT(mc.name, ', ', mc.root_name)
                            END SEPARATOR '; ')
        FROM influencer_categories ic
        JOIN master_categories mc ON mc.id = ic.category_id
        WHERE ic.influencer_id = i.id
    ) AS kategori,
    GROUP_CONCAT(DISTINCT ig.username ORDER BY ig.username SEPARATOR ', ') AS username_ig,
    GROUP_CONCAT(DISTINCT tt.username ORDER BY tt.username SEPARATOR ', ') AS username_tiktok,
    GROUP_CONCAT(DISTINCT yt.username ORDER BY yt.username SEPARATOR ', ') AS username_youtube,
    GROUP_CONCAT(DISTINCT th.username ORDER BY th.username SEPARATOR ', ') AS username_threads
FROM influencers i
LEFT JOIN region r ON r.id = i.region_id
LEFT JOIN region p ON p.id = r.parent_id
LEFT JOIN data_instagram ig ON ig.influencer_id = i.id AND ig.deleted_at IS NULL
LEFT JOIN data_tiktok tt ON tt.influencer_id = i.id AND tt.deleted_at IS NULL
LEFT JOIN data_youtube yt ON yt.influencer_id = i.id AND yt.deleted_at IS NULL
LEFT JOIN data_thread th ON th.influencer_id = i.id AND th.deleted_at IS NULL
WHERE i.deleted_at IS NULL
GROUP BY i.id, r.id, p.id;

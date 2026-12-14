-- =====================================================================
-- DBGV - Skema kanonis database (struktur saja, tanpa data)
-- =====================================================================
-- Sumber: export development_datalib 14 Des 2026 (MariaDB 5.5.68),
-- skema yang sama dengan database live/server. File ini menggantikan
-- versi lama yang sudah tidak sinkron (data_twitter, region
-- city/province/country, tanpa tiers/trigger/view).
--
-- Cara pakai (database KOSONG):
--   1. script_database_clean.sql   (file ini: tabel + trigger + view)
--   2. seed_rbac.sql               (roles + permissions)
--   3. seed_region.sql             (1 negara, 38 provinsi, 514 kabkota)
--   4. seed_master_categories.sql  (23 utama + 115 sub)
--   5. seed_tiers.sql              (Nano/Micro/Macro/Mega)
--   6. personal_access_tokens.sql  (token API Sanctum)
-- Lalu buat user admin: php artisan db:seed --class=RbacSeeder
--
-- JANGAN jalankan file ini (atau migrate) di database yang berisi data.
-- =====================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";
SET FOREIGN_KEY_CHECKS = 0;

-- --------------------------------------------------------

--
-- Struktur dari tabel `data_instagram`
--

CREATE TABLE `data_instagram` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `influencer_id` bigint(20) UNSIGNED NOT NULL,
  `username` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `link` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `followers` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'NULL = belum diketahui',
  `tier_id` int(10) UNSIGNED DEFAULT NULL COMMENT 'FK ke tiers; diisi otomatis oleh trigger dari followers',
  `er` decimal(5,2) DEFAULT NULL COMMENT 'Persentase 0-100; NULL = belum diukur',
  `rate_reels` bigint(20) UNSIGNED DEFAULT NULL,
  `rate_feed` bigint(20) UNSIGNED DEFAULT NULL,
  `rate_carousel_post` bigint(20) UNSIGNED DEFAULT NULL,
  `rate_ig_story` bigint(20) UNSIGNED DEFAULT NULL,
  `rate_tag_collaboration` bigint(20) UNSIGNED DEFAULT NULL,
  `rate_boost_ads` bigint(20) UNSIGNED DEFAULT NULL,
  `rate_owning` bigint(20) UNSIGNED DEFAULT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `updated_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `data_instagram`
--

--
-- Trigger `data_instagram`
--
DELIMITER $$
CREATE TRIGGER `trg_instagram_tier_bi` BEFORE INSERT ON `data_instagram` FOR EACH ROW BEGIN
    IF NEW.er IS NOT NULL AND (NEW.er < 0 OR NEW.er > 100) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'data_instagram.er harus berada di antara 0 dan 100';
    END IF;
    IF NEW.created_at IS NULL THEN
        SET NEW.created_at = NOW();
    END IF;
    SET NEW.tier_id = (
        SELECT id FROM tiers
        WHERE NEW.followers >= min_followers
          AND (max_followers IS NULL OR NEW.followers <= max_followers)
          AND is_active = TRUE
        ORDER BY sort_order LIMIT 1
    );
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_instagram_tier_bu` BEFORE UPDATE ON `data_instagram` FOR EACH ROW BEGIN
    IF NEW.er IS NOT NULL AND (NEW.er < 0 OR NEW.er > 100) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'data_instagram.er harus berada di antara 0 dan 100';
    END IF;
    SET NEW.tier_id = (
        SELECT id FROM tiers
        WHERE NEW.followers >= min_followers
          AND (max_followers IS NULL OR NEW.followers <= max_followers)
          AND is_active = TRUE
        ORDER BY sort_order LIMIT 1
    );
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `data_thread`
--

CREATE TABLE `data_thread` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `influencer_id` bigint(20) UNSIGNED NOT NULL,
  `username` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `link` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `followers` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'NULL = belum diketahui',
  `tier_id` int(10) UNSIGNED DEFAULT NULL COMMENT 'FK ke tiers; diisi otomatis oleh trigger dari followers',
  `er` decimal(5,2) DEFAULT NULL COMMENT 'Persentase 0-100; NULL = belum diukur',
  `rate_1x_thread` bigint(20) UNSIGNED DEFAULT NULL,
  `rate_multiple_thread` bigint(20) UNSIGNED DEFAULT NULL,
  `rate_photo_post` bigint(20) UNSIGNED DEFAULT NULL,
  `rate_video_post` bigint(20) UNSIGNED DEFAULT NULL,
  `rate_carousel_post` bigint(20) UNSIGNED DEFAULT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `updated_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Trigger `data_thread`
--
DELIMITER $$
CREATE TRIGGER `trg_thread_tier_bi` BEFORE INSERT ON `data_thread` FOR EACH ROW BEGIN
    IF NEW.er IS NOT NULL AND (NEW.er < 0 OR NEW.er > 100) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'data_thread.er harus berada di antara 0 dan 100';
    END IF;
    IF NEW.created_at IS NULL THEN
        SET NEW.created_at = NOW();
    END IF;
    SET NEW.tier_id = (
        SELECT id FROM tiers
        WHERE NEW.followers >= min_followers
          AND (max_followers IS NULL OR NEW.followers <= max_followers)
          AND is_active = TRUE
        ORDER BY sort_order LIMIT 1
    );
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_thread_tier_bu` BEFORE UPDATE ON `data_thread` FOR EACH ROW BEGIN
    IF NEW.er IS NOT NULL AND (NEW.er < 0 OR NEW.er > 100) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'data_thread.er harus berada di antara 0 dan 100';
    END IF;
    SET NEW.tier_id = (
        SELECT id FROM tiers
        WHERE NEW.followers >= min_followers
          AND (max_followers IS NULL OR NEW.followers <= max_followers)
          AND is_active = TRUE
        ORDER BY sort_order LIMIT 1
    );
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `data_tiktok`
--

CREATE TABLE `data_tiktok` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `influencer_id` bigint(20) UNSIGNED NOT NULL,
  `username` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `link` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `followers` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'NULL = belum diketahui',
  `tier_id` int(10) UNSIGNED DEFAULT NULL COMMENT 'FK ke tiers; diisi otomatis oleh trigger dari followers',
  `er` decimal(5,2) DEFAULT NULL COMMENT 'Persentase 0-100; NULL = belum diukur',
  `rate_video_tiktok` bigint(20) UNSIGNED DEFAULT NULL,
  `rate_video_yellow_cart` bigint(20) UNSIGNED DEFAULT NULL,
  `rate_carousel_post` bigint(20) UNSIGNED DEFAULT NULL,
  `rate_owning` bigint(20) UNSIGNED DEFAULT NULL,
  `rate_tag_collab` bigint(20) UNSIGNED DEFAULT NULL,
  `rate_live_stream` bigint(20) UNSIGNED DEFAULT NULL,
  `rate_live_exclusive` bigint(20) UNSIGNED DEFAULT NULL,
  `rate_boost_ads` bigint(20) UNSIGNED DEFAULT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `updated_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `data_tiktok`
--

--
-- Trigger `data_tiktok`
--
DELIMITER $$
CREATE TRIGGER `trg_tiktok_tier_bi` BEFORE INSERT ON `data_tiktok` FOR EACH ROW BEGIN
    IF NEW.er IS NOT NULL AND (NEW.er < 0 OR NEW.er > 100) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'data_tiktok.er harus berada di antara 0 dan 100';
    END IF;
    IF NEW.created_at IS NULL THEN
        SET NEW.created_at = NOW();
    END IF;
    SET NEW.tier_id = (
        SELECT id FROM tiers
        WHERE NEW.followers >= min_followers
          AND (max_followers IS NULL OR NEW.followers <= max_followers)
          AND is_active = TRUE
        ORDER BY sort_order LIMIT 1
    );
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_tiktok_tier_bu` BEFORE UPDATE ON `data_tiktok` FOR EACH ROW BEGIN
    IF NEW.er IS NOT NULL AND (NEW.er < 0 OR NEW.er > 100) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'data_tiktok.er harus berada di antara 0 dan 100';
    END IF;
    SET NEW.tier_id = (
        SELECT id FROM tiers
        WHERE NEW.followers >= min_followers
          AND (max_followers IS NULL OR NEW.followers <= max_followers)
          AND is_active = TRUE
        ORDER BY sort_order LIMIT 1
    );
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `data_x`
--

CREATE TABLE `data_x` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `influencer_id` bigint(20) UNSIGNED NOT NULL,
  `username` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `link` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `followers` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'NULL = belum diketahui',
  `tier_id` int(10) UNSIGNED DEFAULT NULL COMMENT 'FK ke tiers; diisi otomatis oleh trigger dari followers',
  `er` decimal(5,2) DEFAULT NULL COMMENT 'Persentase 0-100; NULL = belum diukur',
  `rate_1x_thread` bigint(20) UNSIGNED DEFAULT NULL,
  `rate_multiple_thread` bigint(20) UNSIGNED DEFAULT NULL,
  `rate_text_photo` bigint(20) UNSIGNED DEFAULT NULL,
  `rate_carousel_post` bigint(20) UNSIGNED DEFAULT NULL,
  `rate_text_video` bigint(20) UNSIGNED DEFAULT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `updated_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Trigger `data_x`
--
DELIMITER $$
CREATE TRIGGER `trg_x_tier_bi` BEFORE INSERT ON `data_x` FOR EACH ROW BEGIN
    IF NEW.er IS NOT NULL AND (NEW.er < 0 OR NEW.er > 100) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'data_x.er harus berada di antara 0 dan 100';
    END IF;
    IF NEW.created_at IS NULL THEN
        SET NEW.created_at = NOW();
    END IF;
    SET NEW.tier_id = (
        SELECT id FROM tiers
        WHERE NEW.followers >= min_followers
          AND (max_followers IS NULL OR NEW.followers <= max_followers)
          AND is_active = TRUE
        ORDER BY sort_order LIMIT 1
    );
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_x_tier_bu` BEFORE UPDATE ON `data_x` FOR EACH ROW BEGIN
    IF NEW.er IS NOT NULL AND (NEW.er < 0 OR NEW.er > 100) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'data_x.er harus berada di antara 0 dan 100';
    END IF;
    SET NEW.tier_id = (
        SELECT id FROM tiers
        WHERE NEW.followers >= min_followers
          AND (max_followers IS NULL OR NEW.followers <= max_followers)
          AND is_active = TRUE
        ORDER BY sort_order LIMIT 1
    );
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `data_youtube`
--

CREATE TABLE `data_youtube` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `influencer_id` bigint(20) UNSIGNED NOT NULL,
  `username` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `link` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `followers` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'NULL = belum diketahui',
  `tier_id` int(10) UNSIGNED DEFAULT NULL COMMENT 'FK ke tiers; diisi otomatis oleh trigger dari followers',
  `er` decimal(5,2) DEFAULT NULL COMMENT 'Persentase 0-100; NULL = belum diukur',
  `rate_video_long` bigint(20) UNSIGNED DEFAULT NULL,
  `rate_video_shorts` bigint(20) UNSIGNED DEFAULT NULL,
  `rate_community_tab` bigint(20) UNSIGNED DEFAULT NULL,
  `rate_live_stream` bigint(20) UNSIGNED DEFAULT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `updated_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Trigger `data_youtube`
--
DELIMITER $$
CREATE TRIGGER `trg_youtube_tier_bi` BEFORE INSERT ON `data_youtube` FOR EACH ROW BEGIN
    IF NEW.er IS NOT NULL AND (NEW.er < 0 OR NEW.er > 100) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'data_youtube.er harus berada di antara 0 dan 100';
    END IF;
    IF NEW.created_at IS NULL THEN
        SET NEW.created_at = NOW();
    END IF;
    SET NEW.tier_id = (
        SELECT id FROM tiers
        WHERE NEW.followers >= min_followers
          AND (max_followers IS NULL OR NEW.followers <= max_followers)
          AND is_active = TRUE
        ORDER BY sort_order LIMIT 1
    );
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_youtube_tier_bu` BEFORE UPDATE ON `data_youtube` FOR EACH ROW BEGIN
    IF NEW.er IS NOT NULL AND (NEW.er < 0 OR NEW.er > 100) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'data_youtube.er harus berada di antara 0 dan 100';
    END IF;
    SET NEW.tier_id = (
        SELECT id FROM tiers
        WHERE NEW.followers >= min_followers
          AND (max_followers IS NULL OR NEW.followers <= max_followers)
          AND is_active = TRUE
        ORDER BY sort_order LIMIT 1
    );
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `influencers`
--

CREATE TABLE `influencers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `input_date` date DEFAULT NULL COMMENT 'Tanggal penerimaan/input manual; created_at adalah waktu record dibuat',
  `nama` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `gender` enum('L','P','Other') COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'L=Laki-laki, P=Perempuan, Other=Akun nonperorangan (brand/perusahaan/media/komunitas/keluarga)',
  `region_id` int(10) UNSIGNED DEFAULT NULL,
  `cp_nama` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cp_no_hp` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `catatan_tambahan` text COLLATE utf8mb4_unicode_ci,
  `sumber_data` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `updated_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `influencers`
--

--
-- Trigger `influencers`
--
DELIMITER $$
CREATE TRIGGER `trg_influencers_bi` BEFORE INSERT ON `influencers` FOR EACH ROW BEGIN
    IF NEW.created_at IS NULL THEN
        SET NEW.created_at = NOW();
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `influencer_categories`
--

CREATE TABLE `influencer_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `influencer_id` bigint(20) UNSIGNED NOT NULL,
  `platform` enum('instagram','tiktok','youtube','thread','x') COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'platform akun yang dikategorikan',
  `category_id` bigint(20) UNSIGNED NOT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `updated_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `influencer_categories`
--

--
-- Trigger `influencer_categories`
--
DELIMITER $$
CREATE TRIGGER `trg_ic_bi` BEFORE INSERT ON `influencer_categories` FOR EACH ROW BEGIN
    IF NEW.created_at IS NULL THEN
        SET NEW.created_at = NOW();
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `master_categories`
--

CREATE TABLE `master_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `parent_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `root_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'nama kategori utama; diisi otomatis oleh trigger trg_mc_root_bi/bu',
  `main_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'helper unique nama kategori utama (NULL jika subcategory); diisi trigger',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `updated_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `master_categories`
--

--
-- Trigger `master_categories`
--
DELIMITER $$
CREATE TRIGGER `trg_mc_root_bi` BEFORE INSERT ON `master_categories` FOR EACH ROW BEGIN
    IF CHAR_LENGTH(TRIM(NEW.name)) = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'master_categories.name tidak boleh kosong';
    END IF;
    IF NEW.created_at IS NULL THEN
        SET NEW.created_at = NOW();
    END IF;
    IF NEW.parent_id IS NULL THEN
        SET NEW.root_name = NEW.name;
        SET NEW.main_name = NEW.name;
    ELSE
        SET NEW.root_name = (SELECT name FROM master_categories WHERE id = NEW.parent_id);
        SET NEW.main_name = NULL;
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_mc_root_bu` BEFORE UPDATE ON `master_categories` FOR EACH ROW BEGIN
    IF CHAR_LENGTH(TRIM(NEW.name)) = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'master_categories.name tidak boleh kosong';
    END IF;
    IF NEW.parent_id IS NULL THEN
        SET NEW.root_name = NEW.name;
        SET NEW.main_name = NEW.name;
    ELSE
        SET NEW.root_name = (SELECT name FROM master_categories WHERE id = NEW.parent_id);
        SET NEW.main_name = NULL;
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `permissions`
--

CREATE TABLE `permissions` (
  `id` smallint(5) UNSIGNED NOT NULL,
  `permission_code` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `resource` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `action` enum('create','read','update','delete') COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `permissions`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `region`
--

CREATE TABLE `region` (
  `id` int(10) UNSIGNED NOT NULL,
  `parent_id` int(10) UNSIGNED DEFAULT NULL COMMENT 'NULL = level country; selain itu = anak dari wilayah di atasnya',
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` enum('country','province','kota','kabupaten') COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'country > province > kota/kabupaten',
  `created_at` datetime DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `region`
--

--
-- Trigger `region`
--
DELIMITER $$
CREATE TRIGGER `trg_region_bi` BEFORE INSERT ON `region` FOR EACH ROW BEGIN
    IF CHAR_LENGTH(TRIM(NEW.name)) = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'region.name tidak boleh kosong';
    END IF;
    IF NEW.created_at IS NULL THEN
        SET NEW.created_at = NOW();
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_region_bu` BEFORE UPDATE ON `region` FOR EACH ROW BEGIN
    IF CHAR_LENGTH(TRIM(NEW.name)) = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'region.name tidak boleh kosong';
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `roles`
--

CREATE TABLE `roles` (
  `id` smallint(5) UNSIGNED NOT NULL,
  `role_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `roles`
--

--
-- Trigger `roles`
--
DELIMITER $$
CREATE TRIGGER `trg_roles_bi` BEFORE INSERT ON `roles` FOR EACH ROW BEGIN
    IF NEW.created_at IS NULL THEN
        SET NEW.created_at = NOW();
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `role_permissions`
--

CREATE TABLE `role_permissions` (
  `role_id` smallint(5) UNSIGNED NOT NULL,
  `permission_id` smallint(5) UNSIGNED NOT NULL,
  `granted_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `role_permissions`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `tiers`
--

CREATE TABLE `tiers` (
  `id` int(10) UNSIGNED NOT NULL,
  `code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `min_followers` bigint(20) UNSIGNED NOT NULL,
  `max_followers` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'NULL = tanpa batas atas',
  `sort_order` int(11) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `tiers`
--

--
-- Trigger `tiers`
--
DELIMITER $$
CREATE TRIGGER `trg_tiers_bi` BEFORE INSERT ON `tiers` FOR EACH ROW BEGIN
    IF NEW.max_followers IS NOT NULL AND NEW.max_followers < NEW.min_followers THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'tiers.max_followers harus >= min_followers';
    END IF;
    IF NEW.created_at IS NULL THEN
        SET NEW.created_at = NOW();
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_tiers_bu` BEFORE UPDATE ON `tiers` FOR EACH ROW BEGIN
    IF NEW.max_followers IS NOT NULL AND NEW.max_followers < NEW.min_followers THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'tiers.max_followers harus >= min_followers';
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `role_id` smallint(5) UNSIGNED NOT NULL,
  `username` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_lengkap` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `last_login_at` timestamp NULL DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `users`
--

--
-- Trigger `users`
--
DELIMITER $$
CREATE TRIGGER `trg_users_bi` BEFORE INSERT ON `users` FOR EACH ROW BEGIN
    IF NEW.created_at IS NULL THEN
        SET NEW.created_at = NOW();
    END IF;
END
$$
DELIMITER ;




-- --------------------------------------------------------

--
-- Struktur untuk view `v_kol_instagram`
--

CREATE OR REPLACE VIEW `v_kol_instagram`  AS SELECT `i`.`id` AS `id`, `i`.`nama` AS `nama`, `i`.`gender` AS `gender`, (case when isnull(`r`.`id`) then NULL when (`r`.`type` in ('kota','kabupaten')) then concat(`r`.`name`,', ',`p`.`name`) else `r`.`name` end) AS `lokasi`, `ig`.`username` AS `username_ig`, (select group_concat((case when isnull(`mc`.`parent_id`) then `mc`.`name` else concat(`mc`.`name`,', ',`mc`.`root_name`) end) order by `mc`.`name` ASC separator '; ') from (`influencer_categories` `ic` join `master_categories` `mc` on((`mc`.`id` = `ic`.`category_id`))) where ((`ic`.`influencer_id` = `i`.`id`) and (`ic`.`platform` = 'instagram'))) AS `kategori_ig`, `ig`.`followers` AS `follower_ig`, `t`.`name` AS `tier_ig`, `ig`.`link` AS `link_ig`, `ig`.`rate_reels` AS `rate_reels`, `ig`.`rate_feed` AS `rate_feed`, `ig`.`rate_carousel_post` AS `rate_carousel_post`, `ig`.`rate_ig_story` AS `rate_ig_story`, `ig`.`rate_owning` AS `rate_owning`, `ig`.`rate_tag_collaboration` AS `rate_tag_collaboration`, `ig`.`rate_boost_ads` AS `rate_boost_ads`, `ig`.`catatan` AS `catatan_ig` FROM ((((`influencers` `i` join `data_instagram` `ig` on((`ig`.`influencer_id` = `i`.`id`))) left join `tiers` `t` on((`t`.`id` = `ig`.`tier_id`))) left join `region` `r` on((`r`.`id` = `i`.`region_id`))) left join `region` `p` on((`p`.`id` = `r`.`parent_id`))) WHERE (isnull(`i`.`deleted_at`) AND isnull(`ig`.`deleted_at`)) ;

-- --------------------------------------------------------

--
-- Struktur untuk view `v_kol_ringkas`
--

CREATE OR REPLACE VIEW `v_kol_ringkas`  AS SELECT `i`.`id` AS `id`, `i`.`nama` AS `nama`, `i`.`gender` AS `gender`, (case when isnull(`r`.`id`) then NULL when (`r`.`type` in ('kota','kabupaten')) then concat(`r`.`name`,', ',`p`.`name`) else `r`.`name` end) AS `lokasi`, (select group_concat(distinct (case when isnull(`mc`.`parent_id`) then `mc`.`name` else concat(`mc`.`name`,', ',`mc`.`root_name`) end) order by (case when isnull(`mc`.`parent_id`) then `mc`.`name` else concat(`mc`.`name`,', ',`mc`.`root_name`) end) ASC separator '; ') from (`influencer_categories` `ic` join `master_categories` `mc` on((`mc`.`id` = `ic`.`category_id`))) where (`ic`.`influencer_id` = `i`.`id`)) AS `kategori`, group_concat(distinct `ig`.`username` order by `ig`.`username` ASC separator ', ') AS `username_ig`, group_concat(distinct `tt`.`username` order by `tt`.`username` ASC separator ', ') AS `username_tiktok`, group_concat(distinct `yt`.`username` order by `yt`.`username` ASC separator ', ') AS `username_youtube`, group_concat(distinct `th`.`username` order by `th`.`username` ASC separator ', ') AS `username_threads` FROM ((((((`influencers` `i` left join `region` `r` on((`r`.`id` = `i`.`region_id`))) left join `region` `p` on((`p`.`id` = `r`.`parent_id`))) left join `data_instagram` `ig` on(((`ig`.`influencer_id` = `i`.`id`) and isnull(`ig`.`deleted_at`)))) left join `data_tiktok` `tt` on(((`tt`.`influencer_id` = `i`.`id`) and isnull(`tt`.`deleted_at`)))) left join `data_youtube` `yt` on(((`yt`.`influencer_id` = `i`.`id`) and isnull(`yt`.`deleted_at`)))) left join `data_thread` `th` on(((`th`.`influencer_id` = `i`.`id`) and isnull(`th`.`deleted_at`)))) WHERE isnull(`i`.`deleted_at`) GROUP BY `i`.`id`, `r`.`id`, `p`.`id` ;

-- --------------------------------------------------------

--
-- Struktur untuk view `v_kol_tiktok`
--

CREATE OR REPLACE VIEW `v_kol_tiktok`  AS SELECT `i`.`id` AS `id`, `i`.`nama` AS `nama`, `i`.`gender` AS `gender`, (case when isnull(`r`.`id`) then NULL when (`r`.`type` in ('kota','kabupaten')) then concat(`r`.`name`,', ',`p`.`name`) else `r`.`name` end) AS `lokasi`, `tt`.`username` AS `username_tiktok`, (select group_concat((case when isnull(`mc`.`parent_id`) then `mc`.`name` else concat(`mc`.`name`,', ',`mc`.`root_name`) end) order by `mc`.`name` ASC separator '; ') from (`influencer_categories` `ic` join `master_categories` `mc` on((`mc`.`id` = `ic`.`category_id`))) where ((`ic`.`influencer_id` = `i`.`id`) and (`ic`.`platform` = 'tiktok'))) AS `kategori_tiktok`, `tt`.`followers` AS `follower_tiktok`, `t`.`name` AS `tier_tiktok`, `tt`.`link` AS `link_tiktok`, `tt`.`rate_video_tiktok` AS `rate_video_tiktok`, `tt`.`rate_video_yellow_cart` AS `rate_video_yellow_cart`, `tt`.`rate_carousel_post` AS `rate_carousel_post`, `tt`.`rate_owning` AS `rate_owning`, `tt`.`rate_tag_collab` AS `rate_tag_collab`, `tt`.`rate_live_stream` AS `rate_live_stream`, `tt`.`rate_live_exclusive` AS `rate_live_exclusive`, `tt`.`rate_boost_ads` AS `rate_boost_ads`, `tt`.`catatan` AS `catatan_tiktok` FROM ((((`influencers` `i` join `data_tiktok` `tt` on((`tt`.`influencer_id` = `i`.`id`))) left join `tiers` `t` on((`t`.`id` = `tt`.`tier_id`))) left join `region` `r` on((`r`.`id` = `i`.`region_id`))) left join `region` `p` on((`p`.`id` = `r`.`parent_id`))) WHERE (isnull(`i`.`deleted_at`) AND isnull(`tt`.`deleted_at`)) ;

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `data_instagram`
--
ALTER TABLE `data_instagram`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_instagram_username` (`username`),
  ADD KEY `fk_instagram_tier` (`tier_id`),
  ADD KEY `fk_instagram_influencer` (`influencer_id`),
  ADD KEY `fk_instagram_created_by` (`created_by`),
  ADD KEY `fk_instagram_updated_by` (`updated_by`);

--
-- Indeks untuk tabel `data_thread`
--
ALTER TABLE `data_thread`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_thread_username` (`username`),
  ADD KEY `fk_thread_tier` (`tier_id`),
  ADD KEY `fk_thread_influencer` (`influencer_id`),
  ADD KEY `fk_thread_created_by` (`created_by`),
  ADD KEY `fk_thread_updated_by` (`updated_by`);

--
-- Indeks untuk tabel `data_tiktok`
--
ALTER TABLE `data_tiktok`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_tiktok_username` (`username`),
  ADD KEY `fk_tiktok_tier` (`tier_id`),
  ADD KEY `fk_tiktok_influencer` (`influencer_id`),
  ADD KEY `fk_tiktok_created_by` (`created_by`),
  ADD KEY `fk_tiktok_updated_by` (`updated_by`);

--
-- Indeks untuk tabel `data_x`
--
ALTER TABLE `data_x`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_x_username` (`username`),
  ADD KEY `fk_x_tier` (`tier_id`),
  ADD KEY `fk_x_influencer` (`influencer_id`),
  ADD KEY `fk_x_created_by` (`created_by`),
  ADD KEY `fk_x_updated_by` (`updated_by`);

--
-- Indeks untuk tabel `data_youtube`
--
ALTER TABLE `data_youtube`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_youtube_username` (`username`),
  ADD KEY `fk_youtube_tier` (`tier_id`),
  ADD KEY `fk_youtube_influencer` (`influencer_id`),
  ADD KEY `fk_youtube_created_by` (`created_by`),
  ADD KEY `fk_youtube_updated_by` (`updated_by`);

--
-- Indeks untuk tabel `influencers`
--
ALTER TABLE `influencers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_influencers_nama` (`nama`),
  ADD KEY `fk_influencers_region` (`region_id`),
  ADD KEY `fk_influencers_created_by` (`created_by`),
  ADD KEY `fk_influencers_updated_by` (`updated_by`);

--
-- Indeks untuk tabel `influencer_categories`
--
ALTER TABLE `influencer_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_ic_platform_pair` (`influencer_id`,`platform`,`category_id`),
  ADD KEY `fk_ic_category` (`category_id`),
  ADD KEY `fk_ic_creator` (`created_by`),
  ADD KEY `fk_ic_updater` (`updated_by`);

--
-- Indeks untuk tabel `master_categories`
--
ALTER TABLE `master_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_mc_parent_name` (`parent_id`,`name`),
  ADD UNIQUE KEY `uq_mc_main_name` (`main_name`),
  ADD KEY `fk_mc_creator` (`created_by`),
  ADD KEY `fk_mc_updater` (`updated_by`);

--
-- Indeks untuk tabel `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_permissions_code` (`permission_code`),
  ADD UNIQUE KEY `uq_permissions_resource_action` (`resource`,`action`);

--
-- Indeks untuk tabel `region`
--
ALTER TABLE `region`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_region_parent_name` (`parent_id`,`name`);

--
-- Indeks untuk tabel `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_roles_role_name` (`role_name`);

--
-- Indeks untuk tabel `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD PRIMARY KEY (`role_id`,`permission_id`),
  ADD KEY `fk_role_permissions_permission` (`permission_id`);

--
-- Indeks untuk tabel `tiers`
--
ALTER TABLE `tiers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_tiers_code` (`code`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_username` (`username`),
  ADD UNIQUE KEY `uq_users_email` (`email`),
  ADD KEY `fk_users_role` (`role_id`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `data_instagram`
--
ALTER TABLE `data_instagram`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

--
-- AUTO_INCREMENT untuk tabel `data_thread`
--
ALTER TABLE `data_thread`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `data_tiktok`
--
ALTER TABLE `data_tiktok`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

--
-- AUTO_INCREMENT untuk tabel `data_x`
--
ALTER TABLE `data_x`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `data_youtube`
--
ALTER TABLE `data_youtube`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `influencers`
--
ALTER TABLE `influencers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

--
-- AUTO_INCREMENT untuk tabel `influencer_categories`
--
ALTER TABLE `influencer_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

--
-- AUTO_INCREMENT untuk tabel `master_categories`
--
ALTER TABLE `master_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

--
-- AUTO_INCREMENT untuk tabel `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` smallint(5) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

--
-- AUTO_INCREMENT untuk tabel `region`
--
ALTER TABLE `region`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

--
-- AUTO_INCREMENT untuk tabel `roles`
--
ALTER TABLE `roles`
  MODIFY `id` smallint(5) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

--
-- AUTO_INCREMENT untuk tabel `tiers`
--
ALTER TABLE `tiers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `data_instagram`
--
ALTER TABLE `data_instagram`
  ADD CONSTRAINT `fk_instagram_tier` FOREIGN KEY (`tier_id`) REFERENCES `tiers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_instagram_influencer` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_instagram_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_instagram_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `data_thread`
--
ALTER TABLE `data_thread`
  ADD CONSTRAINT `fk_thread_tier` FOREIGN KEY (`tier_id`) REFERENCES `tiers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_thread_influencer` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_thread_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_thread_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `data_tiktok`
--
ALTER TABLE `data_tiktok`
  ADD CONSTRAINT `fk_tiktok_tier` FOREIGN KEY (`tier_id`) REFERENCES `tiers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tiktok_influencer` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tiktok_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tiktok_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `data_x`
--
ALTER TABLE `data_x`
  ADD CONSTRAINT `fk_x_tier` FOREIGN KEY (`tier_id`) REFERENCES `tiers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_x_influencer` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_x_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_x_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `data_youtube`
--
ALTER TABLE `data_youtube`
  ADD CONSTRAINT `fk_youtube_tier` FOREIGN KEY (`tier_id`) REFERENCES `tiers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_youtube_influencer` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_youtube_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_youtube_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `influencers`
--
ALTER TABLE `influencers`
  ADD CONSTRAINT `fk_influencers_region` FOREIGN KEY (`region_id`) REFERENCES `region` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_influencers_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_influencers_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `influencer_categories`
--
ALTER TABLE `influencer_categories`
  ADD CONSTRAINT `fk_ic_influencer` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ic_category` FOREIGN KEY (`category_id`) REFERENCES `master_categories` (`id`),
  ADD CONSTRAINT `fk_ic_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_ic_updater` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `master_categories`
--
ALTER TABLE `master_categories`
  ADD CONSTRAINT `fk_mc_parent` FOREIGN KEY (`parent_id`) REFERENCES `master_categories` (`id`),
  ADD CONSTRAINT `fk_mc_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_mc_updater` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `region`
--
ALTER TABLE `region`
  ADD CONSTRAINT `fk_region_parent` FOREIGN KEY (`parent_id`) REFERENCES `region` (`id`);

--
-- Ketidakleluasaan untuk tabel `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD CONSTRAINT `fk_role_permissions_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_role_permissions_permission` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

SET FOREIGN_KEY_CHECKS = 1;

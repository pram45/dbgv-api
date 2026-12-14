-- Seed tiers: Nano / Micro / Macro / Mega. Tier akun dihitung trigger dari followers.
-- Sumber: export development_datalib 14 Des 2026. Jalankan setelah script_database_clean.sql.

INSERT INTO `tiers` (`id`, `code`, `name`, `min_followers`, `max_followers`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'nano', 'Nano', 1, 9999, 1, 1, '2026-11-27 15:35:37', '2026-11-27 08:35:37'),
(2, 'micro', 'Micro', 10000, 99999, 2, 1, '2026-11-27 15:35:37', '2026-11-27 08:35:37'),
(3, 'macro', 'Macro', 100000, 999999, 3, 1, '2026-11-27 15:35:37', '2026-11-27 08:35:37'),
(4, 'mega', 'Mega', 1000000, NULL, 4, 1, '2026-11-27 15:35:37', '2026-11-27 08:35:37');


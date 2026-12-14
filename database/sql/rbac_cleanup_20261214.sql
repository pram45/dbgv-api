-- =====================================================================
-- Pembersihan RBAC untuk database hasil import development_datalib.sql
-- =====================================================================
-- Urutan WAJIB:
--   1. Import development_datalib.sql ke database kosong.
--   2. php artisan db:seed --class=RbacSeeder
--      (menambah permission region.* + platform_data.*, role editor/viewer,
--       user admin, dan menyelaraskan grant super_admin/admin/editor/viewer)
--   3. Baru jalankan file ini untuk menghapus sisa lama yang yatim:
--      permission account.* / tier.* / role.* dan role 'user' lama.
-- Backup database dulu sebelum menjalankan file ini.
-- =====================================================================

-- Hapus grant ke permission yatim, lalu permission-nya.
DELETE rp FROM role_permissions rp
JOIN permissions p ON p.id = rp.permission_id
WHERE p.resource IN ('account', 'tier', 'role');

DELETE FROM permissions
WHERE resource IN ('account', 'tier', 'role');

-- Hapus role 'user' lama hanya bila tidak ada user yang memakainya.
DELETE rp FROM role_permissions rp
JOIN roles r ON r.id = rp.role_id
WHERE r.role_name = 'user'
  AND r.id NOT IN (SELECT role_id FROM users WHERE role_id IS NOT NULL);

DELETE FROM roles
WHERE role_name = 'user'
  AND id NOT IN (SELECT role_id FROM users WHERE role_id IS NOT NULL);

-- Verifikasi: harus tersisa 20 permission (influencer/category/region/
-- platform_data/user) dan 4 role (super_admin/admin/editor/viewer).
SELECT resource, COUNT(*) AS jumlah FROM permissions GROUP BY resource;
SELECT id, role_name FROM roles ORDER BY id;

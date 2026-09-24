-- --------------------------------------------------------------------
-- DBGV : Seed RBAC (roles, permissions, role_permissions) + user admin
-- Jalankan SETELAH script_database_clean.sql
-- --------------------------------------------------------------------

USE DBGV;

INSERT INTO roles (role_name, description) VALUES
  ('super_admin', 'Akses penuh termasuk manajemen user & role'),
  ('admin',       'Kelola data influencer, kategori, dan wilayah'),
  ('editor',      'Input dan ubah data influencer'),
  ('viewer',      'Hanya melihat data')
ON DUPLICATE KEY UPDATE description = VALUES(description);

-- Resource: influencer, category, region, user, role, platform_data
INSERT INTO permissions (permission_code, resource, action, description) VALUES
  ('influencer.create','influencer','create','Tambah influencer'),
  ('influencer.read',  'influencer','read',  'Lihat influencer'),
  ('influencer.update','influencer','update','Ubah influencer'),
  ('influencer.delete','influencer','delete','Hapus influencer'),
  ('category.create',  'category','create','Tambah kategori'),
  ('category.read',    'category','read',  'Lihat kategori'),
  ('category.update',  'category','update','Ubah kategori'),
  ('category.delete',  'category','delete','Hapus kategori'),
  ('region.create',    'region','create','Tambah wilayah'),
  ('region.read',      'region','read',  'Lihat wilayah'),
  ('region.update',    'region','update','Ubah wilayah'),
  ('region.delete',    'region','delete','Hapus wilayah'),
  ('platform.create',  'platform_data','create','Tambah data akun platform'),
  ('platform.read',    'platform_data','read',  'Lihat data akun platform'),
  ('platform.update',  'platform_data','update','Ubah data akun platform'),
  ('platform.delete',  'platform_data','delete','Hapus data akun platform'),
  ('user.create',      'user','create','Tambah user'),
  ('user.read',        'user','read',  'Lihat user'),
  ('user.update',      'user','update','Ubah user'),
  ('user.delete',      'user','delete','Hapus user')
ON DUPLICATE KEY UPDATE description = VALUES(description);

-- super_admin: semua permission
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.role_name = 'super_admin'
ON DUPLICATE KEY UPDATE granted_at = granted_at;

-- admin: semua kecuali manajemen user
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.role_name = 'admin' AND p.resource <> 'user'
ON DUPLICATE KEY UPDATE granted_at = granted_at;

-- editor: read semua + create/update data operasional
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.role_name = 'editor'
  AND (p.action = 'read' OR (p.action IN ('create','update') AND p.resource IN ('influencer','platform_data')))
ON DUPLICATE KEY UPDATE granted_at = granted_at;

-- viewer: read semua
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.role_name = 'viewer' AND p.action = 'read'
ON DUPLICATE KEY UPDATE granted_at = granted_at;

-- User admin awal. GANTI password_hash ini sebelum produksi:
--   node -e "console.log(require('bcryptjs').hashSync('GantiPasswordIni',10))"
INSERT INTO users (role_id, username, email, password_hash, nama_lengkap)
SELECT id, 'admin', 'admin@dbgv.test', '$2a$10$GANTI_DENGAN_HASH_BCRYPT_ASLI', 'Administrator'
FROM roles WHERE role_name = 'super_admin'
ON DUPLICATE KEY UPDATE nama_lengkap = VALUES(nama_lengkap);

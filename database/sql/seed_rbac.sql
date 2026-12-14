-- --------------------------------------------------------------------
-- DBGV : Seed RBAC (roles, permissions, role_permissions) + user superadmin
-- Jalankan SETELAH script_database_clean.sql (idempoten).
-- --------------------------------------------------------------------

USE dbgv;

INSERT INTO roles (role_name, description) VALUES
  ('super_admin', 'Akses penuh termasuk tambah/hapus akses user (kelola user & role)'),
  ('admin',       'Kelola data KOL termasuk delete data; tanpa kelola user/role'),
  ('user',        'Input, update, view data; tidak boleh delete')
ON DUPLICATE KEY UPDATE description = VALUES(description);

INSERT INTO permissions (permission_code, resource, action, description) VALUES
  ('influencer.create','influencer','create','Tambah influencer'),
  ('influencer.read',  'influencer','read',  'Lihat influencer'),
  ('influencer.update','influencer','update','Ubah influencer'),
  ('influencer.delete','influencer','delete','Hapus influencer'),
  ('account.create',   'account','create',   'Tambah data akun platform'),
  ('account.read',     'account','read',     'Lihat data akun platform'),
  ('account.update',   'account','update',   'Ubah data akun platform'),
  ('account.delete',   'account','delete',   'Hapus data akun platform'),
  ('tier.create',      'tier','create',      'Tambah master tier'),
  ('tier.read',        'tier','read',        'Lihat master tier'),
  ('tier.update',      'tier','update',      'Ubah master tier'),
  ('tier.delete',      'tier','delete',      'Hapus master tier'),
  ('category.create',  'category','create',  'Tambah kategori'),
  ('category.read',    'category','read',    'Lihat kategori'),
  ('category.update',  'category','update',  'Ubah kategori'),
  ('category.delete',  'category','delete',  'Hapus kategori'),
  ('user.create',      'user','create',      'Tambah user'),
  ('user.read',        'user','read',        'Lihat user'),
  ('user.update',      'user','update',      'Ubah user'),
  ('user.delete',      'user','delete',      'Hapus user'),
  ('role.create',      'role','create',      'Tambah role'),
  ('role.read',        'role','read',        'Lihat role'),
  ('role.update',      'role','update',      'Ubah role'),
  ('role.delete',      'role','delete',      'Hapus role')
ON DUPLICATE KEY UPDATE description = VALUES(description);

-- super_admin: semua permission
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.role_name = 'super_admin'
ON DUPLICATE KEY UPDATE granted_at = granted_at;

-- admin: full CRUD data (influencer, account, tier, category); tanpa user/role
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.role_name = 'admin' AND p.resource IN ('influencer','account','tier','category')
ON DUPLICATE KEY UPDATE granted_at = granted_at;

-- user: input, update, view data; tanpa delete; tanpa user/role
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.role_name = 'user'
  AND p.resource IN ('influencer','account','tier','category')
  AND p.action IN ('create','read','update')
ON DUPLICATE KEY UPDATE granted_at = granted_at;

-- User awal super_admin. GANTI password_hash sebelum produksi.
INSERT INTO users (role_id, username, email, password_hash, nama_lengkap)
SELECT id, 'superadmin', 'admin@dbgv.local', 'GANTI_DENGAN_HASH_ASLI', 'Super Admin'
FROM roles WHERE role_name = 'super_admin'
ON DUPLICATE KEY UPDATE nama_lengkap = VALUES(nama_lengkap);

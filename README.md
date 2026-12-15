# DBGV API — Laravel 13 + MySQL

Backend REST untuk database influencer/KOL. Skema mengikuti `database/sql/script_database_clean.sql`
(13 tabel), dengan RBAC, soft delete, dan aturan hierarki kategori 2 tingkat.

## Kebutuhan
- PHP 8.3+ (ekstensi: pdo_mysql, mbstring, openssl, tokenizer, xml, ctype, bcmath, fileinfo)
- Composer 2.x
- MySQL 8.0.16+ (wajib: `CHECK` constraint & generated column `STORED`)

## Setup
```bash
composer install
cp .env.example .env
php artisan key:generate

# Sesuaikan kredensial MySQL di .env (DB_DATABASE=dbgv), lalu:
php artisan migrate --seed     # buat tabel + seed RBAC + 38 provinsi/514 kab-kota + 138 kategori + data contoh
# Untuk produksi (tanpa DemoSeeder):
# php artisan db:seed --class=RbacSeeder --force
# php artisan db:seed --class=RegionSeeder --force
# php artisan db:seed --class=MasterCategorySeeder --force
php artisan serve              # http://localhost:8000
```

Akun awal (setelah `RbacSeeder`): **superadmin / Admin12345!** (super_admin). Ganti segera di produksi.

## Struktur
```
app/
├─ Http/
│  ├─ Controllers/Api/     AuthController, InfluencerController, CategoryController,
│  │                       RegionController, PlatformAccountController
│  └─ Middleware/          EnsurePermission.php   (RBAC: perm:resource,action)
├─ Models/                 User, Role, Permission, Region, Influencer, MasterCategory,
│                          PlatformAccount (abstract) + 5 model platform
├─ Services/               CategoryService (aturan 2 tingkat), InfluencerService
└─ Support/                PlatformRegistry (1 titik konfigurasi 5 platform), Metrics (tier)

database/
├─ migrations/             0001_01_01_000000_create_dbgv_schema.php  ← jalankan SQL DBGV
├─ seeders/                RbacSeeder, RegionSeeder, MasterCategorySeeder, DemoSeeder
└─ sql/                    script_database_clean.sql, seed_rbac.sql,
                           seed_region.sql, seed_region_kota.sql, seed_master_categories.sql
```

## Keputusan desain
- **Skema SQL tetap jadi sumber kebenaran tunggal.** Migrasi membaca `database/sql/script_database_clean.sql`
  langsung (pernyataan `CREATE DATABASE`/`USE` dibuang otomatis), bukan diduplikasi jadi kode PHP.
- **Satu controller untuk 5 platform.** `PlatformAccountController` memvalidasi kolom rate secara
  dinamis dari `PlatformRegistry`. Menambah platform = 1 entri registry + 1 model + 1 tabel.
- **`tier` dan `er` dihitung server.** `tier` selalu diturunkan dari `followers` (`Metrics::tierFromFollowers`),
  tidak pernah diterima dari input user.
- **Aturan kategori ditegakkan di `CategoryService`**, karena skema tidak bisa: maks 2 tingkat,
  induk harus main category, cegah siklus, main-beranak tidak bisa jadi sub.

## Endpoint
Semua endpoint (kecuali login) butuh header `Authorization: Bearer <token>`.

| Method | Path | Permission |
|---|---|---|
| POST | `/api/auth/login` | – |
| GET | `/api/auth/me` | login |
| POST | `/api/auth/logout` | login |
| GET | `/api/regions` | login |
| POST/PUT/DELETE | `/api/regions[/{id}]` | `region.create/update/delete` |
| GET | `/api/categories?tree=1` | login |
| POST/PUT/DELETE | `/api/categories[/{id}]` | `category.create/update/delete` |
| GET | `/api/influencers` | login |
| GET | `/api/influencers/{id}` | login |
| POST/PUT/DELETE | `/api/influencers[/{id}]` | `influencer.create/update/delete` |
| GET | `/api/tiers` | login |
| GET | `/api/influencers/{id}/{platform}` | login |
| POST/PUT/DELETE | `/api/influencers/{id}/{platform}[/{accId}]` | `account.create/update/delete` |

`{platform}` = `instagram` | `tiktok` | `x` (`twitter` alias) | `thread` | `youtube`

Filter list influencer: `q`, `gender` (L/P/Other), `region_id`, `category_id`, `platform`, `tier`, `limit`.

## Contoh
```bash
TOKEN=$(curl -s -X POST localhost:8000/api/auth/login \
  -H 'Content-Type: application/json' \
  -d '{"username":"superadmin","password":"Admin12345!"}' | jq -r .token)

# Influencer Instagram tier Macro
curl -s "localhost:8000/api/influencers?platform=instagram&tier=Macro" \
  -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json'

# Tambah akun TikTok (tier_id otomatis dari trigger MySQL berdasarkan followers)
curl -s -X POST localhost:8000/api/influencers/1/tiktok \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"username":"alyaputri_tk","followers":560000,"er":4.2}'
```

## Test
```bash
php artisan test
```
Test berjalan di MySQL (`DBGV_test`) karena skema memakai `CHECK`/`ENUM`/generated column
yang tidak didukung SQLite. Buat DB test sekali:
```sql
CREATE DATABASE DBGV_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```
Kredensial DB test diatur di `phpunit.xml`.

## RBAC
3 role bawaan (seed): `super_admin` (24 permission), `admin` (16), `user` (12).
Middleware `perm:resource,action` memeriksa permission; `super_admin` otomatis lolos.

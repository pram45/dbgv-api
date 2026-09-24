# Panduan Deploy DBGV (API + Web)

Dokumen ini berisi langkah deploy dari nol sampai produksi.
Dua aplikasi yang di-deploy:

| Aplikasi | Lokasi | Stack |
|---|---|---|
| `dbgv-api` | `C:\Users\Pras\dbgv-api` | Laravel 13 + MySQL 8 (API REST) |
| `dbgv-web` | `C:\Users\Pras\dbgv-web` | React 18 + Vite + Tailwind v4 (SPA) |

Autentikasi memakai **Bearer token Sanctum** (disimpan di `localStorage`), bukan cookie/SPA stateful.
Artinya: tidak perlu setup CSRF/Sanctum stateful, cukup header `Authorization: Bearer <token>`.
Frontend memanggil path relatif `/api`, jadi di produksi **nginx harus mem-proxy `/api` ke backend**.

---

## 0. Ringkasan arsitektur produksi

```
Browser
  │
  ├── https://app.domain.com/            → nginx: serve dist/ (SPA React)
  └── https://app.domain.com/api/...     → nginx: proxy_pass ke PHP-FPM Laravel
                                                    │
                                                    └── MySQL 8 (localhost)
```

Satu domain, satu sertifikat TLS. Paling sederhana dan bebas masalah CORS.
Alternatif (dua domain: `api.` + `app.`) butuh `CORS_ALLOWED_ORIGINS` di-set eksplisit — lihat langkah 2.

---

## 1. WAJIB dibereskan sebelum deploy

Ini blocker, bukan saran. Nomor 1–4 bisa membuat data produksi rusak atau akun dibobol.

1. **Jangan jalankan `--seed` di produksi.**
   `DatabaseSeeder` memanggil `RbacSeeder` + `DemoSeeder`. `DemoSeeder` menyuntik 4 influencer,
   5 wilayah, dan kategori contoh. Di produksi cukup RBAC saja:
   ```bash
   php artisan db:seed --class=RbacSeeder --force
   ```

2. **Ganti password admin default.** `RbacSeeder` membuat user `admin` dengan password
   `Admin12345!` yang tertulis di README. Ganti segera setelah deploy (lihat langkah 7).

3. **Rate limit login — SUDAH SELESAI.** `routes/api.php` memakai `->middleware('throttle:login')`
   dan `AppServiceProvider::configureRateLimiting()` mendefinisikan limiter `login`:
   5 percobaan per menit per kombinasi **username + IP** (bukan IP saja, supaya satu kantor
   dengan satu IP publik tidak saling mengunci). Endpoint `export` dibatasi 10/menit.
   Diverifikasi: percobaan ke-6 dan ke-7 membalas `429`.

4. **`APP_DEBUG=false`.** Dengan `true`, stack trace + kredensial DB bisa tampil ke publik.

5. **`composer.json` — SUDAH SELESAI.** Sudah `"name": "dbgv/api"` + deskripsi proyek.

6. **CORS.** Default framework `allowed_origins => ['*']`. Kalau pakai satu domain (rekomendasi),
   ini tidak terpakai sama sekali karena request same-origin. Kalau dua domain, wajib dibatasi.

7. **Hapus `public/autologin.html`** di frontend — helper uji yang menyuntik token dari query
   string. Bahaya kalau ikut ter-deploy. Hapus dari `dbgv-web/public/` sebelum build.
   Sudah dihapus; diverifikasi `dist/` bersih dari file itu.

8. **Ganti `DB_PASSWORD` root MySQL.** Jangan pakai user `root` untuk aplikasi. Buat user khusus
   dengan hak terbatas ke satu database saja (langkah 4).

9. **`APP_NAME` masih `Laravel` di `.env.example` — sudah diganti jadi `DBGV`.** Di server
   tetap set `APP_NAME="DBGV"` saat menyalin `.env.example` (lihat §5.3).

10. **Kredensial demo di frontend — sudah ditutup.** `Login.jsx` mengisi otomatis
    `admin / Admin12345!` saat development dan menampilkan hint-nya. Keduanya kini dibungkus
    `import.meta.env.DEV`, jadi tidak ikut ke bundle produksi. Diverifikasi: string
    `Admin12345` **0 kemunculan** di `dist/assets/*.js`.

---

## 1b. Temuan dari uji coba deploy lokal (nginx 1.28 + php-cgi, sudah diverifikasi)

Konfigurasi nginx di bagian 5.7 **dijalankan sungguhan** di mesin ini (nginx 1.28.2 Laragon +
`php-cgi` sebagai pengganti PHP-FPM, `dist/` hasil build sebagai SPA). Dua bug nyata ketemu:

| Gejala | Penyebab | Status |
|---|---|---|
| `GET /api/influencers` membalas **200 berisi `index.html` SPA** (harusnya `401` JSON) | `try_files $uri /index.php?$query_string` di dalam `location /api/` — setelah `alias`, fallback `/index.php` tidak ada di root alias, dan hasilnya di-resolve ulang ke `location /`, jadi nginx menyajikan `index.html` | **diperbaiki** di §5.7 (named location `@laravel`) |
| `GET /up` membalas **source code `index.php`** sebagai teks | `alias .../public/index.php` menyajikan file PHP statis | **diperbaiki** di §5.7 (dijalankan lewat PHP) |

Keduanya bukan teori: sebelum perbaikan, `/api/influencers` balas `200 text/html` 450 byte
berisi `<div id="root"></div>`; sesudah perbaikan balas `401 {"message":"Unauthenticated."}`.

Verifikasi sesudah perbaikan (semua lewat nginx, bukan `artisan serve`):
`/up` 200 · `/api/influencers` tanpa token 401 · login dapat token · `/api/stats/summary`
dengan token 200 berisi data · SPA `/` dan `/database` 200 `text/html` · rate limit login
`422 422 422 422 422 429 429`.

---

## 2. Persiapan di lokal

Sudah beres dan terverifikasi:

- [x] 21/21 test hijau di MySQL (`php artisan test`, 61 assertion)
- [x] `git init` + push commit pertama ke https://github.com/pram45/dbgv-api
- [x] `npm run build` frontend sukses (dist 182 kB JS / 26 kB CSS, gzip 55 kB / 5 kB)
- [x] `config:cache`, `route:cache`, `view:cache` jalan tanpa error
- [x] Konfigurasi nginx produksi diuji nyata (nginx 1.28 + php-cgi) dan diperbaiki — lihat §1b

Yang masih perlu:

- [x] Repo git untuk `dbgv-web` sudah di-`git init` + commit (`a3b3e6e`, 23 file).
  Tinggal buat repo `dbgv-web` di GitHub dan push — butuh PAT baru:
  ```bash
  cd /c/Users/Pras/dbgv-web
  git remote add origin https://github.com/pram45/dbgv-web.git
  git push -u origin main
  ```
- [x] Helper uji `autologin.html` dihapus dari `public/` dan `dist/` (diverifikasi hilang).
- [x] `Login.jsx`: kredensial demo dibatasi `import.meta.env.DEV` — diverifikasi
  `Admin12345` **0 kemunculan** di bundle produksi (sebelumnya ikut ter-bundle).
- [x] Kedua repo ter-push: `dbgv-api` (commit `65c24f4`) & `dbgv-web` (commit `a3b3e6e`),
  keduanya private di bawah akun `pram45`.

---

## 3. Pilih hosting

Rekomendasi berdasarkan harga pasar ID 2026:

| Opsi | Spesifikasi | Harga/bln | Cocok untuk |
|---|---|---|---|
| VPS lokal (Biznet Gio, Rumahweb, Nevacloud) | 2 vCPU / 4 GB / 40 GB NVMe | Rp 50–100rb | Rekomendasi. Semua service di satu box, latensi Jakarta |
| Hostinger VPS Jakarta | 1 vCPU / 4 GB / 50 GB NVMe | ~USD 6.5–12 | Alternatif kalau mau panel mudah |
| Managed PaaS | 2 vCPU / 2 GB | ~Rp 250rb | Kalau tidak mau urus server sendiri |

Minimal yang dibutuhkan: **2 vCPU, 4 GB RAM, 40 GB disk, Ubuntu 24.04, region Jakarta**.
MySQL 8 butuh ~500 MB, PHP-FPM ~200 MB, sisanya untuk OS + cache.

Kalau mau lebih murah dan tidak masalah latensi ke Singapura, VPS Singapore (Kamatera ~USD 4)
juga jalan. Yang penting **KVM**, bukan OpenVZ.

---

## 4. Setup server (Ubuntu 24.04)

Jalankan sebagai root, lalu buat user non-root.

### 4.1 Paket dasar

```bash
apt update && apt upgrade -y
apt install -y nginx mysql-server php8.3-fpm php8.3-mysql php8.3-mbstring \
  php8.3-xml php8.3-curl php8.3-zip php8.3-bcmath php8.3-gd unzip git ufw
```

### 4.2 Firewall

```bash
ufw allow OpenSSH
ufw allow 'Nginx Full'
ufw --force enable
```

### 4.3 Composer

```bash
curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
```

### 4.4 Database

```bash
mysql -u root
```
```sql
CREATE DATABASE dbgv CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'dbgv'@'localhost' IDENTIFIED BY 'GANTI_PASSWORD_KUAT';
GRANT ALL PRIVILEGES ON dbgv.* TO 'dbgv'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

Catatan: skema butuh MySQL 8.0.16+ (pakai `CHECK` constraint + generated column `STORED`).
MySQL 8.4 di Ubuntu 24.04 sudah aman.

---

## 5. Deploy backend

### 5.1 Ambil kode

```bash
mkdir -p /var/www && cd /var/www
git clone https://github.com/pram45/dbgv-api.git
cd dbgv-api
```

### 5.2 Dependency produksi

```bash
composer install --no-dev --optimize-autoloader
```

### 5.3 Konfigurasi `.env`

```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env`, nilai yang **wajib** diubah:

```env
APP_NAME="DBGV"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://app.domain.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=dbgv
DB_USERNAME=dbgv
DB_PASSWORD=GANTI_PASSWORD_KUAT

LOG_CHANNEL=daily
LOG_LEVEL=warning
```

### 5.4 Migrasi + seed RBAC saja

```bash
php artisan migrate --force
php artisan db:seed --class=RbacSeeder --force
```

**Jangan** `--seed` tanpa `--class` (lihat bagian 1 poin 1).

### 5.5 Cache produksi

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Ulangi tiga perintah ini **setiap kali** `.env` atau route berubah.

### 5.6 Permission file

```bash
chown -R www-data:www-data /var/www/dbgv-api
chmod -R 775 /var/www/dbgv-api/storage /var/www/dbgv-api/bootstrap/cache
```

### 5.7 nginx

Buat `/etc/nginx/sites-available/dbgv`.
Versi lengkap + komentar lengkap juga ada di repo: `deploy/nginx-dbgv.conf`.

```nginx
server {
    listen 80;
    server_name app.domain.com;
    root /var/www/dbgv-web/dist;
    index index.html;

    # --- API Laravel ---
    # PERHATIAN: blok ini sudah diperbaiki. Versi sebelumnya memakai
    # `alias .../public/` + `try_files $uri /index.php?$query_string`, dan
    # fallback-nya bocor ke `location /` sehingga GET /api/... dibalas
    # index.html SPA dengan status 200 (frontend tampak "login gagal",
    # bukan error 401 yang jelas). Diuji nyata dengan nginx 1.28 + php-cgi:
    # `alias` tanpa trailing slash + named location @laravel.
    location /api {
        alias /var/www/dbgv-api/public;
        try_files $uri @laravel;

        location ~ \.php$ {
            include snippets/fastcgi-php.conf;
            fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        }
    }

    # Named location tidak ikut pencarian ulang prefix, jadi tidak kabur ke `location /`.
    location @laravel {
        include snippets/fastcgi-php.conf;
        fastcgi_param SCRIPT_FILENAME /var/www/dbgv-api/public/index.php;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }

    # --- Health check ---
    # JANGAN pakai `alias .../index.php` di sini: nginx mengirim file PHP itu
    # sebagai teks statis, jadi source code (termasuk kredensial di .env lewat
    # require) bisa terbaca siapa saja. Jalankan lewat PHP.
    location = /up {
        access_log off;
        include snippets/fastcgi-php.conf;
        fastcgi_param SCRIPT_FILENAME /var/www/dbgv-api/public/index.php;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }

    # --- SPA: semua route non-file diarahkan ke index.html ---
    location / {
        try_files $uri $uri/ /index.html;
    }

    client_max_body_size 10M;
    gzip on;
    gzip_types text/css application/javascript application/json;
}
```

> `snippets/fastcgi-php.conf` bawaan Ubuntu sudah menyetel
> `fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;`, sehingga
> di blok `/api` nilainya benar otomatis. Di `location @laravel` dan `/up`,
> `$document_root` bukan root Laravel — karena itu `SCRIPT_FILENAME` di-set
> eksplisit.

Aktifkan dan tes:

```bash
ln -s /etc/nginx/sites-available/dbgv /etc/nginx/sites-enabled/
nginx -t && systemctl reload nginx
```

### 5.8 TLS (Let's Encrypt)

```bash
apt install -y certbot python3-certbot-nginx
certbot --nginx -d app.domain.com
```

Certbot otomatis memperbarui sertifikat lewat systemd timer.

---

## 6. Deploy frontend

### 6.1 Build

Di server (butuh Node 20+, bisa pakai `nvm`), atau build di lokal lalu upload `dist/`:

```bash
cd /var/www
git clone https://github.com/pram45/dbgv-web.git
cd dbgv-web
npm ci
npm run build          # hasil di dist/
```

Kredensial demo (`admin / Admin12345!`) **tidak ikut ke bundle produksi** karena
dibungkus `import.meta.env.DEV`. Sudah diverifikasi: string `Admin12345` 0 kemunculan
di `dist/assets/*.js`.

### 6.2 Hapus helper uji

```bash
rm -f public/autologin.html
npm run build          # build ulang setelah dihapus
```

**Sudah dikerjakan** — `autologin.html` sudah dihapus dari `public/` dan tidak ada lagi di
`dist/`. Langkah ini disimpan sebagai pengingat kalau file itu muncul lagi (helper ini
menyuntik token dari query string, jadi siapa pun bisa login dengan mengunjungi
`/autologin.html?token=...`).

Kalau build di lokal, cukup unggah isi `dist/` ke `/var/www/dbgv-web/dist` di server
(`scp -r dist/* user@app.domain.com:/var/www/dbgv-web/dist/`).

Frontend tidak butuh `.env`: `src/api.js` memakai `BASE = '/api'` (path relatif),
dan nginx yang mem-proxy ke Laravel. Tidak ada CORS karena same-origin.

---

## 7. Verifikasi setelah deploy

Jalankan berurutan. Ganti `app.domain.com` sesuai domain Anda.

```bash
# 1. Health check Laravel
curl -s -o /dev/null -w "%{http_code}\n" https://app.domain.com/up      # harus 200

# 2. Login dapat token
TOKEN=$(curl -s -X POST https://app.domain.com/api/auth/login \
  -H 'Content-Type: application/json' \
  -d '{"username":"admin","password":"Admin12345!"}' | grep -o '"token":"[^"]*' | cut -d'"' -f4)
echo "token: ${TOKEN:0:20}..."

# 3. Endpoint terproteksi
curl -s https://app.domain.com/api/stats/summary -H "Authorization: Bearer $TOKEN" | head -c 300

# 4. Tanpa token harus 401
curl -s -o /dev/null -w "%{http_code}\n" https://app.domain.com/api/influencers   # harus 401

# 5. Rate limit login aktif
for i in $(seq 1 7); do
  curl -s -o /dev/null -w "%{http_code} " -X POST https://app.domain.com/api/auth/login \
    -H 'Content-Type: application/json' -d '{"username":"x","password":"x"}'
done; echo                                                            # harus muncul 429
```

**Ganti password admin** lewat API (setelah login):

```bash
curl -s -X PUT https://app.domain.com/api/users/1 \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"password":"PasswordBaruYangKuat!"}'
```

Lalu buka `https://app.domain.com` di browser: login, buka Dashboard, Database,
tambah satu influencer + akun platform, pastikan tier terhitung otomatis.

---

## 8. Operasional

### Backup harian

```bash
# /etc/cron.daily/dbgv-backup
#!/bin/bash
D=/var/backups/dbgv
mkdir -p $D
mysqldump -u dbgv -p'PASSWORD' dbgv | gzip > $D/dbgv-$(date +%F).sql.gz
find $D -name '*.sql.gz' -mtime +14 -delete
```
```bash
chmod +x /etc/cron.daily/dbgv-backup
```

### Log

```bash
tail -f /var/www/dbgv-api/storage/logs/laravel-$(date +%F).log
tail -f /var/log/nginx/error.log
```

### Update aplikasi

```bash
cd /var/www/dbgv-api
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
systemctl reload php8.3-fpm
```

### CI otomatis (opsional)

Test sudah hijau dan berjalan di MySQL. GitHub Actions perlu service container MySQL:

```yaml
# .github/workflows/test.yml
name: test
on: [push, pull_request]
jobs:
  phpunit:
    runs-on: ubuntu-latest
    services:
      mysql:
        image: mysql:8.4
        env:
          MYSQL_ROOT_PASSWORD: root
          MYSQL_DATABASE: DBGV_test
        ports: ['3306:3306']
        options: >-
          --health-cmd="mysqladmin ping" --health-interval=5s
          --health-timeout=5s --health-retries=10
    steps:
      - uses: actions/checkout@v4
      - uses: shivammathur/setup-php@v2
        with: { php-version: '8.3', extensions: 'pdo_mysql,mbstring,bcmath' }
      - run: composer install --no-interaction --prefer-dist
      - run: php artisan test
```

---

## 9. Checklist ringkas

Sebelum deploy:
- [x] Rate limit login ditambahkan (5/menit per username+IP, `429` terverifikasi)
- [x] `composer.json` name/description diperbaiki
- [x] `public/autologin.html` dihapus (dari `public/` dan `dist/`)
- [x] Konfigurasi nginx §5.7 diuji nyata dan diperbaiki (2 bug)
- [x] Repo `dbgv-web` dibuat + di-push
- [x] Kedua repo private dan bebas `.env`/`vendor`/`node_modules` (diverifikasi lewat GitHub API)
- [ ] `APP_NAME="DBGV"` di `.env` produksi (sudah di `.env.example`)

Saat deploy:
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` https
- [ ] User MySQL khusus (bukan root) dengan password kuat
- [ ] `migrate --force` + `db:seed --class=RbacSeeder --force`
- [ ] `config:cache`, `route:cache`, `view:cache`
- [ ] `chown www-data` + permission storage/bootstrap-cache
- [ ] nginx: proxy `/api/` ke Laravel, `try_files` SPA untuk sisanya
- [ ] TLS aktif

Setelah deploy:
- [ ] Smoke test langkah 7 lulus (termasuk 401 & 429)
- [ ] Password admin default diganti
- [ ] Backup harian terjadwal
- [ ] Login lewat browser berhasil dan CRUD jalan
- [ ] `curl https://app.domain.com/up` tidak mengembalikan source code PHP

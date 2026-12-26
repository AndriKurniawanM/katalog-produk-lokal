# Platform Katalog Digital Produk Lokal

Aplikasi web katalog produk UMKM lokal berbasis **Laravel 13** dan **PHP 8.4**. Aplikasi ini
menampilkan katalog publik produk lokal, halaman detail produk dengan tombol pembelian
**WhatsApp** dan **Shopee**, **QR Code** produk, statistik tampilan/klik, manajemen produk
(Draft/Aktif/Arsip, unggulan, preview), pengelolaan operator, kelompok usaha, kategori, serta
backup database bagi Super Admin.

Spesifikasi lengkap kebutuhan sistem: [`Agent_Ready_Specification_v2.0.md`](Agent_Ready_Specification_v2.0.md)
· Laporan hasil pengujian QA: [`HASIL_PENGUJIAN.md`](HASIL_PENGUJIAN.md)

---

## 1. Teknologi

| Komponen | Versi / Keterangan |
|---|---|
| Framework | Laravel 13 (`laravel/framework ^13.17`) |
| Bahasa | PHP `^8.4` |
| Database | MySQL (pengembangan & produksi) / SQLite (pengujian otomatis) |
| Frontend | Blade + Tailwind CSS 3 + Alpine.js + Vite 8 |
| Autentikasi | Laravel Breeze (session guard) |
| Pengujian | PHPUnit 12 lewat `php artisan test`, Laravel Pint |
| Deployment | Docker multi-stage → **Render Web Service** |

---

## 2. Struktur Direktori Penting

```
app/                       Kode aplikasi (Controller, Model, Service, Policy, Request)
bootstrap/app.php          Konfigurasi middleware (trustProxies untuk Render/HTTPS)
config/                    Konfigurasi Laravel
database/migrations/       Skema tabel
database/seeders/          DatabaseSeeder (kategori, kelompok usaha, akun, produk contoh)
docker/entrypoint.sh       Entrypoint container (migrate, storage:link, cache, serve)
docker/php.ini             Konfigurasi PHP produksi (unggah, OPcache, variables_order)
Dockerfile                 Image produksi multi-stage (Node build + PHP 8.4 + MySQL client)
.dockerignore              Daftar berkas yang tidak dikirim ke Docker build context
resources/views/           Tampilan Blade (katalog, admin, auth)
routes/web.php             Rute publik & admin
tests/                     Test suite QA (feature, unit, white-box, non-fungsional)
HASIL_PENGUJIAN.md         Laporan hasil pengujian QA (BAB XVI)
```

---

## 3. Setup Lokal

### Prasyarat

- PHP **8.4+** dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`,
  `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `gd` (JPEG & WebP), `zip`, `intl`
- Composer 2
- Node.js **22.x** dan npm
- MySQL 8 (atau SQLite bila ingin mencoba tanpa server MySQL)

### Langkah

```bash
# 1. Ambil kode & dependensi PHP
git clone <url-repo> katalog-produk-lokal
cd katalog-produk-lokal
composer install

# 2. Salin berkas environment lalu buat APP_KEY
cp .env.example .env
php artisan key:generate

# 3. Atur database pada .env (lihat bagian 5), contoh MySQL:
#    DB_CONNECTION=mysql
#    DB_HOST=127.0.0.1  DB_PORT=3306  DB_DATABASE=katalog_produk_lokal
#    DB_USERNAME=root   DB_PASSWORD=

# 4. Buat tabel + isi data awal (kategori, kelompok usaha, akun, produk contoh)
php artisan migrate --seed

# 5. Tautan penyimpanan publik (foto produk) & aset frontend
php artisan storage:link
npm install
npm run build

# 6. Jalankan server pengembangan
php artisan serve
```

Aplikasi terbuka di <http://localhost:8000>. Pintasan `composer run setup` menjalankan
`composer install`, menyalin `.env` dari `.env.example`, `key:generate`, `migrate --force`,
`npm install --ignore-scripts`, dan `npm run build` (tanpa seeder dan tanpa `storage:link`).

Untuk pengembangan frontend dengan hot reload, jalankan `npm run dev` di terminal terpisah.

---

## 4. Akun Default (hasil `php artisan db:seed`)

| Peran | Email | Password | Kelompok Usaha |
|---|---|---|---|
| Super Admin | `superadmin@kataloglokal.id` | `password` | — (lintas kelompok) |
| Operator | `operator@kataloglokal.id` | `password` | KWT Melati Mandiri |

Seeder juga membuat 5 kategori wajib (Makanan, Minuman, Kerajinan, Pertanian, Lainnya),
2 kelompok usaha, dan 4 produk contoh (3 Aktif, 1 Draft).

> **Penting untuk produksi:** segera ganti password akun default setelah login pertama
> (menu Profil), dan jangan pernah menjalankan seeder dengan password default di lingkungan
> publik tanpa menggantinya.

---

## 5. Konfigurasi `.env`

Berkas `.env` **tidak di-commit** (hanya `.env.example` yang masuk repositori) agar kredensial
tidak bocor ke GitHub. Variabel yang paling relevan:

| Variabel | Lokal | Produksi (Render) |
|---|---|---|
| `APP_NAME` | `Katalog Produk Lokal` | `Katalog Produk Lokal` |
| `APP_ENV` | `local` | `production` |
| `APP_KEY` | hasil `php artisan key:generate` | hasil `php artisan key:generate --show` |
| `APP_DEBUG` | `true` | `false` |
| `APP_URL` | `http://localhost:8000` | `https://<nama-service>.onrender.com` |
| `APP_LOCALE` | `en` (belum ada berkas terjemahan `lang/id`) | `en` |
| `DB_CONNECTION` | `mysql` (atau `sqlite`) | `mysql` |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | kredensial MySQL lokal | kredensial MySQL produksi |
| `MYSQL_ATTR_SSL_CA` | (kosong) | `/var/www/html/docker/ca.pem` (CA ISRG Root X1 untuk TiDB Cloud) bila penyedia mewajibkan TLS |
| `SESSION_DRIVER` | `database` | `database` |
| `CACHE_STORE` | `database` | `database` |
| `QUEUE_CONNECTION` | `database` | `database` |
| `FILESYSTEM_DISK` | `local` | `local` |
| `LOG_CHANNEL` | `stack` (`LOG_STACK=single`) | `stderr` |
| `LOG_LEVEL` | `debug` | `info` |
| `PHP_CLI_SERVER_WORKERS` | (opsional) | `4` (jumlah worker `php artisan serve`) |
| `SEED_DATABASE` | — | `true` sekali saat deploy pertama (opsional) |

Catatan: alamat publik foto produk dibentuk dari `APP_URL` (`config/filesystems.php`, disk
`public`), jadi `APP_URL` pada produksi wajib memakai `https://`.

---

## 6. Pengujian

```bash
# Seluruh test suite (SQLite in-memory, tidak menyentuh database MySQL lokal)
php artisan test

# Ringkas
php artisan test --compact

# Pemeriksaan gaya kode
vendor/bin/pint --test
```

Hasil terakhir: **136 passed, 7 skipped, 0 failed, 705 assertions** (7 test di-skip berasal dari
berkas Breeze di luar cakupan SRS). Rincian per test case (TC-01…TC-70, DP-TC, WB, NFR) ada di
[`HASIL_PENGUJIAN.md`](HASIL_PENGUJIAN.md).

CI GitHub Actions (`.github/workflows/tests.yml`) menjalankan `php artisan test` pada PHP
8.4 dengan ekstensi yang sama seperti Dockerfile, serta `npm ci` + `npm run build` agar aset
frontend (Vite manifest) tersedia sebelum test dijalankan. Workflow berjalan setiap push ke
branch `master` dan setiap pull request.

---

## 7. Deploy ke Render (Web Service — Docker)

Repositori sudah dilengkapi `Dockerfile` multi-stage, `docker/entrypoint.sh`, `docker/php.ini`,
dan `.dockerignore` sehingga Render cukup membangun image dari `Dockerfile` di root.

### 7.1 Arsitektur image

1. **Stage `assets`** (`node:22-alpine`): `npm ci` + `npm run build` → menghasilkan `public/build`.
2. **Stage `runtime`** (`php:8.4-cli-bookworm`): memasang MySQL client (`default-mysql-client`),
   ekstensi PHP `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`,
   `bcmath`, `fileinfo`, `gd` (JPEG + WebP + FreeType), `zip`, `intl`, `opcache`, `pcntl`;
   `composer install --no-dev`; menyalin hasil build aset; membuat autoload + manifest paket.
   Build akan **gagal** bila ada ekstensi wajib yang hilang (diverifikasi saat build).
3. **Entrypoint** (`docker/entrypoint.sh`), dijalankan setiap container start:
   - memeriksa `APP_KEY` terisi,
   - `php artisan migrate --force`,
   - `php artisan db:seed --force` **hanya bila** `SEED_DATABASE=true`,
   - `php artisan storage:link`,
   - `php artisan config:cache`, `route:cache`, `view:cache`,
   - `php artisan serve --no-reload --host=0.0.0.0 --port=$PORT` (Render mengirim `PORT`,
     default container `8080`, dengan `PHP_CLI_SERVER_WORKERS=4`).

### 7.2 Prasyarat deployment

1. Repositori sudah di-push ke GitHub (branch `master`).
2. **Database MySQL.** Render tidak menyediakan MySQL terkelola, jadi siapkan MySQL eksternal
   (mis. Aiven for MySQL, TiDB Cloud Serverless, Railway MySQL, atau MySQL di VPS sendiri) dan
   catat `host`, `port`, `database`, `username`, `password`. Pastikan endpoint dapat diakses
   dari internet. Bila penyedia mewajibkan TLS dengan CA kustom, sediakan berkas CA di dalam
   image lalu isi `MYSQL_ATTR_SSL_CA` dengan path-nya di container.
   *Alternatif untuk demo:* SQLite pada Persistent Disk — set `DB_CONNECTION=sqlite` dan
   `DB_DATABASE=/var/www/html/storage/app/database.sqlite` (lihat 7.4; berkas dibuat otomatis
   oleh `migrate`).
3. `APP_KEY` produksi. Buat di mesin lokal lalu salin hasilnya:
   ```bash
   php artisan key:generate --show
   ```

### 7.3 Langkah deploy

1. Buka <https://dashboard.render.com> → **New +** → **Web Service**.
2. Hubungkan repositori GitHub `AndriKurniawanM/katalog-produk-lokal` (branch `master`).
3. Isi konfigurasi service:
   - **Name**: `katalog-produk-lokal`
   - **Region**: pilih terdekat (mis. Singapore)
   - **Runtime / Language**: **Docker** (Render mendeteksi `Dockerfile` di root; biarkan
     *Dockerfile Path* = `./Dockerfile`, *Docker Context* = `.`)
   - **Instance Type**: Free/Starter sesuai kebutuhan
4. Pada bagian **Environment Variables**, tambahkan:

   | Key | Value |
   |---|---|
   | `APP_NAME` | `Katalog Produk Lokal` |
   | `APP_ENV` | `production` |
   | `APP_KEY` | `base64:...` (hasil `php artisan key:generate --show`) |
   | `APP_DEBUG` | `false` |
   | `APP_URL` | `https://<nama-service>.onrender.com` |
   | `LOG_CHANNEL` | `stderr` |
   | `LOG_LEVEL` | `info` |
   | `DB_CONNECTION` | `mysql` |
   | `DB_HOST` | host MySQL eksternal |
   | `DB_PORT` | `3306` (sesuai penyedia) |
   | `DB_DATABASE` | nama database |
   | `DB_USERNAME` | user database |
   | `DB_PASSWORD` | password database |
   | `SESSION_DRIVER` | `database` |
   | `CACHE_STORE` | `database` |
   | `QUEUE_CONNECTION` | `database` |
   | `FILESYSTEM_DISK` | `local` |
   | `PHP_CLI_SERVER_WORKERS` | `4` |
   | `SEED_DATABASE` | `true` (hanya deploy pertama; nonaktifkan setelahnya) |
   | `MYSQL_ATTR_SSL_CA` | *(opsional)* path CA di dalam container; CA ISRG Root X1 untuk TiDB Cloud sudah tersedia di `/var/www/html/docker/ca.pem` |

   > Jangan set `PORT`; Render mengisinya otomatis.
5. **Create Web Service**. Render menjalankan `docker build` lalu start container. Pantau tab
   **Logs** sampai muncul `Server HTTP mendengarkan di 0.0.0.0:<PORT>`.
6. Setelah deploy pertama berhasil dan akun default sudah terbentuk, ubah `SEED_DATABASE`
   menjadi `false` (atau hapus) agar seeder tidak dijalankan ulang setiap restart.
7. Buka `https://<nama-service>.onrender.com`, login dengan akun default (bagian 4), lalu segera
   ganti password.

### 7.4 Persistent Disk (agar foto produk tidak hilang)

Filesystem container Render bersifat sementara: foto produk yang diunggah ke
`storage/app/public` akan hilang saat redeploy/restart kecuali disimpan di disk. Tambahkan
**Persistent Disk** pada service (tab **Disks**):

- **Mount Path**: `/var/www/html/storage/app`
- **Size**: 1 GB (atau sesuai kebutuhan)

`entrypoint.sh` selalu menjalankan `mkdir -p storage/app/public` dan `php artisan storage:link`
setelah disk terpasang, sehingga tautan `public/storage` tetap valid. Tanpa disk, aplikasi tetap
berfungsi untuk demo (data produk ada di MySQL), hanya berkas unggahan yang tidak persisten.

---

### 7.5 HTTPS, reverse proxy, dan URL QR/WhatsApp/Shopee

Render mengakhiri TLS di proxy-nya lalu meneruskan permintaan HTTP internal dengan header
`X-Forwarded-Proto: https`. Aplikasi menanganinya di dua lapis:

- `bootstrap/app.php`: `$middleware->trustProxies(at: '*')` — Laravel mempercayai header
  `X-Forwarded-*` dari proxy Render.
- `app/Providers/AppServiceProvider.php`: bila `APP_ENV=production` dan `APP_URL` diawali
  `https://`, `URL::forceScheme('https')` dipanggil sebagai pengaman tambahan.

Hasilnya `route()`/`asset()` selalu menghasilkan URL `https://`, sehingga:
- QR Code produk mengarah ke `https://<domain>/produk/<slug>`,
- tombol WhatsApp pada halaman detail memakai `https://wa.me/...`,
- tautan Shopee tetap `https://` (allowlist hanya menerima `https`).

### 7.6 Uji cepat setelah deploy

- `GET https://<domain>/up` → HTTP 200 (health route Laravel, cocok untuk *Health Check Path*).
- Buka `/`, buka detail produk, klik WhatsApp/Shopee → redirect ke kanal yang benar.
- Login Super Admin → Produk → ikon QR → QR tampil dan dapat diunduh PNG.
- Cek Logs Render: tidak ada error `APP_KEY`, `SQLSTATE`, atau permission.

### 7.7 Deploy & uji image secara lokal (opsional, butuh Docker Desktop)

```bash
docker build -t katalog-produk-lokal .

docker run --rm -p 8080:8080 \
  -e PORT=8080 \
  -e APP_KEY="base64:..." \
  -e APP_ENV=production \
  -e APP_DEBUG=false \
  -e APP_URL=http://localhost:8080 \
  -e DB_CONNECTION=sqlite \
  -e DB_DATABASE=/var/www/html/storage/app/database.sqlite \
  -e SEED_DATABASE=true \
  katalog-produk-lokal
```

Buka <http://localhost:8080>. Pada mode lokal ini `APP_URL` bukan `https://`, sehingga
`forceScheme('https')` tidak aktif dan semua URL tetap `http://`.

### 7.8 Pemecahan masalah umum

| Gejala | Penyebab & solusi |
|---|---|
| Container berhenti, log `APP_KEY belum diatur` | Isi Environment Variable `APP_KEY` di Render. |
| Log `SQLSTATE[HY000] [2002]` saat `migrate --force` | `DB_HOST`/`DB_PORT` salah atau MySQL menolak koneksi publik; periksa kredensial & izin akses jaringan penyedia. |
| Log `SQLSTATE[HY000] [1045]` | `DB_USERNAME`/`DB_PASSWORD` salah. |
| Error TLS/SSL ke MySQL | Set `MYSQL_ATTR_SSL_CA` ke path sertifikat CA di dalam container (TiDB Cloud: `/var/www/html/docker/ca.pem`). |
| Halaman 500 setelah deploy | Cek **Logs** Render (`LOG_CHANNEL=stderr`); pastikan `APP_KEY`, `APP_URL` (`https://`), dan koneksi DB benar. |
| Foto produk hilang setelah redeploy | Container bersifat sementara; tambahkan Persistent Disk di `/var/www/html/storage/app` (7.4). |
| URL QR/aset tertulis `http://` | Pastikan `APP_ENV=production` dan `APP_URL=https://<domain>`; cache konfigurasi dibuat ulang otomatis saat container start. |
| Tidak bisa login setelah deploy pertama | Akun default belum dibuat; set `SEED_DATABASE=true` lalu restart, atau jalankan `php artisan db:seed --force`. |
| Perubahan Environment Variables tidak terbaca | Entrypoint selalu menjalankan `config:cache` saat start; pastikan container benar-benar restart (Manual Deploy → *Clear build cache & deploy*). |
| Halaman **413 Content Too Large** saat menyimpan produk | Foto melebihi batas server. `docker/php.ini` menyetel `upload_max_filesize=10M` / `post_max_size=12M`, sedangkan aplikasi membatasi foto 5 MB. Perkecil foto (maks. 5 MB) lalu simpan ulang — form kini menolak berkas > 5 MB di browser, dan pengiriman paksa dijawab halaman 413 berbahasa Indonesia (`resources/views/errors/413.blade.php`). |
| Pesan "Foto gagal diunggah karena melebihi batas ukuran server" | `upload_max_filesize` PHP lokal lebih kecil dari 5 MB (Herd Lite default `2M`). Naikkan `upload_max_filesize`/`post_max_size` di `php.ini` lokal (mis. `10M`/`12M` seperti `docker/php.ini`) atau perkecil foto. |

---

## 8. Lisensi

Proyek akademik — kode aplikasi dibangun di atas Laravel yang berlisensi MIT.



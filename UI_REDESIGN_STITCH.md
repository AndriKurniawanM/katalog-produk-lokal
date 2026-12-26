# Catatan Perubahan UI — Penyesuaian dengan Desain Stitch

Dokumen ini mencatat seluruh perubahan tampilan (view) aplikasi **Katalog Digital Produk Lokal**
agar sesuai dengan desain pada folder `stitch_katalog_digital_produk_lokal/`.

- **Tanggal:** 27 Desember 2026
- **Acuan desain:** `stitch_katalog_digital_produk_lokal/` (8 layar `code.html` + `katalog_digital_produk_lokal_design_system.md`)
- **Cakupan:** layout publik, katalog, detail produk, login admin, layout admin, dashboard,
  daftar produk, form produk, pratinjau produk, manajemen operator, kelompok usaha, kategori
- **Hasil verifikasi:** seluruh test suite lulus (143 test: 136 passed, 7 skipped, 0 failed,
  705 assertion), `pint --test` lulus untuk controller yang diubah, `php artisan view:cache`
  sukses, dan 16 halaman berhasil dirender tanpa error (HTTP 200).

---

## 1. Ringkasan

Tampilan lama memakai palet marun (`#7B1F2B`) dengan gaya Tailwind CDN sederhana. Tampilan baru
mengikuti design system Stitch:

| Unsur | Nilai (dari design system) |
|---|---|
| Warna primer | `light-primary #1E5631` (hijau hutan), `light-primary-container #EBF3E8` |
| Aksen sekunder | `light-secondary #9D4223`, `accent #C25E3C`, `accent-container #FFEDE8` |
| Latar & kartu | `#FFFFFF` (background/surface), `#F8FAF4` (surface-container-low), `#F2F4EE` (surface-container) |
| Semantik | `success #166534` (`success-container #DCFCE7`), `warning #A16207` (`warning-container #FEF3C7`), `light-error #BA1A1A` (`light-error-container #FFDAD6`) |
| Font | **Mulish** (headline), **Instrument Sans** (body/label), **Source Code Pro** (angka/harga) |
| Ikon | Material Symbols Outlined (Google Fonts) |
| Radius | `sm 6px`, `DEFAULT 8px`, `md 12px`, `lg 16px`, `xl 20px`, `full 9999px` |
| Motion | `state-change 150ms ease-out`, `surface-enter 250ms cubic-bezier(0.2, 0, 0, 1)` |

Semua token tersebut didefinisikan **satu kali** di
`resources/views/layouts/partials/design-head.blade.php` (Tailwind Play CDN + `tailwind.config`,
Google Fonts, Material Symbols, style ikon & `[hidden]`), lalu di-`@include` oleh
`layouts/app.blade.php`, `layouts/admin.blade.php`, dan `auth/login.blade.php`.

---

## 2. Pemetaan layar desain → file aplikasi

| Layar desain (`stitch_katalog_digital_produk_lokal/`) | File Blade yang disesuaikan |
|---|---|
| `beranda_katalog_desktop` + `beranda_katalog_mobile` | `resources/views/layouts/app.blade.php`, `resources/views/catalog/index.blade.php`, `resources/views/catalog/partials/product-card.blade.php` |
| `detail_produk_desktop` + `detail_produk_mobile` | `resources/views/catalog/show.blade.php` |
| `login_admin` | `resources/views/auth/login.blade.php` |
| `dashboard_admin` + sidebar admin (dipakai bersama) | `resources/views/layouts/admin.blade.php`, `resources/views/admin/dashboard.blade.php` |
| `daftar_produk_admin` | `resources/views/admin/products/index.blade.php` |
| `form_tambah_ubah_produk` | `resources/views/admin/products/form.blade.php` |
| `manajemen_operator` | `resources/views/admin/operators/index.blade.php` |
| (konsistensi, tanpa layar khusus) | `admin/operators/form.blade.php`, `admin/business_groups/index.blade.php`, `admin/business_groups/form.blade.php`, `admin/categories/index.blade.php`, `admin/products/preview.blade.php`, `about.blade.php` |

---

## 3. Perubahan per file

### 3.1 File baru

1. **`resources/views/layouts/partials/design-head.blade.php`**
   - Meta charset + viewport, Tailwind Play CDN (`?plugins=forms`), blok `tailwind.config`
     (warna `light-*`, `accent*`, `success*`, `warning*`, radius, spacing, fontFamily, fontSize,
     transition) yang dibungkus `@verbatim` agar tidak diproses Blade.
   - Google Fonts: Mulish, Instrument Sans, Source Code Pro, Material Symbols Outlined.
   - Style bantu `.material-symbols-outlined` dan `[hidden] { display: none !important; }`.

2. **`resources/views/catalog/partials/product-card.blade.php`**
   - Kartu produk publik mengikuti komponen `card-interactive`: gambar `aspect-[4/3]`,
     pill kategori, judul (`font-headline text-title-lg`), nama kelompok usaha, harga
     `font-body text-title-md text-light-primary tabular-nums`.
   - Harga `0` dirender sebagai pill **`Gratis`** (`bg-accent-container text-on-accent-container`),
     bukan `Rp0`. Badge `Unggulan` opsional (variabel `$showFeaturedBadge`).

### 3.2 Layout publik & halaman publik

3. **`resources/views/layouts/app.blade.php`** (ditulis ulang)
   - Header sticky putih (`bg-light-surface border-b border-light-outline-variant`) berisi logo
     `storefront` hijau, teks "Katalog Digital Produk Lokal", navigasi `Katalog`, `Tentang Desa`,
     dan `Login Admin`/`Panel Admin` (ikon `admin_panel_settings`).
   - Flash message memakai `success-container` / `light-error-container`.
   - Footer `bg-light-surface-container-low` dengan tautan `Login Admin`/`Panel Admin`.

4. **`resources/views/catalog/index.blade.php`** (ditulis ulang)
   - Section hero putih kehijauan (`bg-light-surface-container-low rounded-lg border`) dengan
     judul `display-lg` (mobile `display-lg-mobile`), deskripsi, dan **form pencarian** nyata
     (`GET` ke `catalog.index`; parameter `q`, `sort`, `category` dipertahankan) bergaya input
     berikon `search`.
   - **Filter kategori** berbentuk pill (link server-side): `Semua` + seluruh kategori aktif;
     chip aktif `bg-light-primary text-light-on-primary`.
   - Section **Produk Unggulan** (bila ada) dan **Semua Produk** memakai grid
     `grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4` + kartu partial di atas.
   - Teks jumlah: "Menampilkan X dari Y produk".
   - **Empty state** sesuai desain: ikon `search_off`, judul "Produk tidak ditemukan",
     paragraf "Tidak ada produk yang sesuai dengan kriteria pencarian Anda. …", tombol
     "Tampilkan Semua Produk".
   - Catatan "Produk Draft/Arsip tidak ditampilkan di katalog publik." dipertahankan.

5. **`resources/views/catalog/show.blade.php`** (ditulis ulang)
   - Header mobile (`lg:hidden`) dengan tombol `Kembali` + judul "Detail Produk"; breadcrumb
     desktop `Beranda › Kategori › Nama Produk` (tautan kategori memakai `?category=`).
   - Grid dua kolom (`lg:grid-cols-12`): foto `aspect-[4/3]` dan kartu detail
     (`bg-light-surface-container-low rounded-lg p-6 sm:p-8`) berisi pill kategori, pill
     `Kelompok Usaha: …` (ikon `groups`), judul, harga (`Gratis` bila 0), deskripsi,
     tombol `Hubungi via WhatsApp` (hijau, ikon `chat`) dan `Beli di Shopee` (terakota, ikon
     `shopping_bag`), serta blok "Informasi Kelompok Usaha" (kontak & alamat) bila datanya ada.
   - Tombol kanal tetap hanya muncul saat nomor WhatsApp / URL Shopee terisi (FR-09).

6. **`resources/views/about.blade.php`** (ditulis ulang)
   - Kartu `bg-light-surface-container-low` + daftar prinsip berikon `check_circle` dan
     tombol "Lihat Katalog Produk".

### 3.3 Login

7. **`resources/views/auth/login.blade.php`** (ditulis ulang, tetap halaman mandiri)
   - Latar `bg-light-surface-container-low`, blok brand (ikon `storefront`, label
     "Katalog Digital Produk Lokal", judul "Login Pengelola", subjudul "Masuk untuk mengelola
     katalog produk").
   - Kartu login: alert `Gagal Masuk` (`role="alert"`) memakai `light-error-container`,
     input Email berikon `mail`, input Kata Sandi berikon `lock` + tautan "Lupa password?",
     checkbox "Ingat saya", tombol `Masuk ke Panel Admin` (ikon `login`).
   - Tautan "Kembali ke Katalog Publik".

### 3.4 Area admin

8. **`resources/views/layouts/admin.blade.php`** (ditulis ulang)
   - Sidebar putih 256px yang **dapat diciutkan** (`#admin-sidebar`, tombol `#sidebar-toggle`,
     kelas `.sidebar-label`), menu: Dashboard, Kelola Produk, Tambah Produk, Kelola Operator*,
     Kelompok Usaha*, Kategori*, Backup Data* (*hanya Super Admin), serta footer
     `Lihat Katalog Publik` dan tombol `Keluar` (POST `logout`).
   - Topbar: judul halaman (`@yield('title')`) + `@yield('back')` untuk tautan kembali,
     pill peran (`Super Admin`/`Operator Desa`), nama pengguna.
   - Navigasi pill ringkas `lg:hidden` untuk layar kecil; flash message bergaya token desain.
   - `<main class="p-4 sm:p-8 … max-w-6xl">` seperti layar admin Stitch.

9. **`resources/views/admin/dashboard.blade.php`** (ditulis ulang)
   - Judul halaman `Monitoring Program` (Super Admin) / `Ringkasan Kelompok Saya` (operator)
     beserta keterangan periode "seluruh waktu" / "Statistik produk hanya untuk kelompok usaha operator.".
   - Kartu metrik: **Total Produk** (dengan rincian "X aktif · Y Draft · Z Arsip"),
     **Total Dilihat (Views)**, **Total Klik Pembelian** (rincian WhatsApp & Shopee), plus
     **Kelompok Usaha** dan **Operator** untuk Super Admin.
   - Kartu **Komposisi Interaksi**: diagram batang vertikal (Tampilan/Klik WhatsApp/Klik Shopee)
     dengan legenda dan label nilai + persentase (`66.7%`, `20%`, `13.3%`), memakai warna
     `light-primary`, `light-secondary`, `accent`.
   - Kartu **Produk Interaksi Tertinggi**: daftar berperingkat (lingkaran nomor, nama produk,
     jumlah dilihat/klik, total `event`).

10. **`resources/views/admin/products/index.blade.php`** (ditulis ulang)
    - Toolbar kartu: input cari (`name="q"`, fitur baru — lihat §5), dropdown status
      (`Semua Status/Aktif/Draft/Arsip` beserta jumlah) yang otomatis submit, tombol `Cari`,
      dan tombol `Tambah Produk` (ikon `add`).
    - Tabel `overflow-x-auto` dengan kolom Produk (thumbnail 44px + nama + badge `Unggulan`),
      Kategori, Kelompok Usaha, Harga (`Gratis` bila 0), Status, Aksi.
    - Status berbentuk pill: `Aktif · Tampil di katalog` (hijau), `Draft · Belum terbit`
      (kuning), `Arsip · Ditarik` (netral).
    - Aksi: `Ubah`, `Pratinjau` (tautan ke halaman publik untuk produk Aktif; non-aktif
      ditampilkan redup), `QR Code` (hanya produk Aktif, membuka modal QR + unduh PNG),
      `Arsipkan` atau `Pulihkan ke Draft` untuk produk arsip.
    - Modal QR Code tetap berfungsi (trigger `.qr-trigger`, tutup via tombol/klik latar/Escape).

11. **`resources/views/admin/products/form.blade.php`** (ditulis ulang)
    - Kartu form `p-6 sm:p-8` dua kolom berisi: Nama Produk (lebar penuh), Kategori,
      Kelompok Usaha (Super Admin: dropdown; operator: input terkunci + hidden),
      Harga + petunjuk "Isi 0 untuk Gratis", Nomor WhatsApp, Tautan Shopee, Deskripsi.
    - **Kartu status** Draft/Aktif/Arsip dengan deskripsi masing-masing
      ("Belum dipublikasikan…", "Tampil di katalog publik…", "Disembunyikan dari publik…"),
      tetap tersinkron dengan radio lewat JS (`data-status-option`).
    - **Dropzone foto** (`#image-dropzone`) bergaya dashed + ikon `cloud_upload`, teks
      "Seret foto ke sini atau klik untuk memilih file", "Maksimal 5 MB, format JPG/PNG/WEBP".
      Input `#image` (`accept`, `data-max-size="5242880"`) tetap ada; ditambah dukungan
      seret & lepas serta nama/ukuran berkas terpilih (`#image-filename`).
    - **Kotak error ukuran berkas** (`#image-size-error`, `role="alert"`, tersembunyi):
      judul "Ukuran file terlalu besar (Error 413)" + pesan "Ukuran foto melebihi 5 MB. …".
    - Checkbox produk unggulan, tombol `Batal`, `Preview` (atribut `formaction`, `formmethod`,
      `formtarget="pratinjauProduk"`, `formnovalidate`) dan `Simpan Produk`.
    - JS lama dipertahankan: sinkron kartu status, guard ukuran 5 MB sebelum submit,
      `preventDefault` bila terlalu besar, serta penonaktifan `_method` + input file saat
      Preview agar tidak terjadi method spoofing (404).

12. **`resources/views/admin/products/preview.blade.php`** (ditulis ulang)
    - Banner `Mode Pratinjau` (`warning-container`), judul "Pratinjau Produk", tombol
      "Tutup Pratinjau", tata letak dua kolom ala halaman detail, pill kategori/kelompok/status/
      unggulan, harga `Rp…`/`Gratis`, deskripsi, tombol kanal non-aktif (span), catatan pratinjau.

13. **`resources/views/admin/operators/index.blade.php`** (ditulis ulang)
    - Badge "Khusus Super Admin", toolbar deskripsi + tombol `Tambah Operator` (ikon `person_add`),
      tabel: Nama Operator (+ nama kelompok usaha), Email, Peran (`Super Admin`/`Operator Desa`),
      Status Akun (`Aktif`/`Nonaktif`), Aksi (`Ubah`, `Nonaktifkan`/`Aktifkan`).

14. **`resources/views/admin/operators/form.blade.php`**, **`admin/business_groups/index.blade.php`**,
    **`admin/business_groups/form.blade.php`**, **`admin/categories/index.blade.php`**
    (ditulis ulang dengan token desain yang sama; seluruh field, nama input, rute, dan teks
    penting dipertahankan; tombol aksi memakai label desain `Ubah`/`Batal`/`Simpan …`).

### 3.5 Controller

15. **`app/Http/Controllers/PublicCatalogController.php`**
    - `featuredProducts` kini memuat relasi `businessGroup` (eager load) agar kartu unggulan
      dapat menampilkan nama kelompok usaha tanpa query tambahan (N+1).
    - Variabel baru `totalActive` (jumlah seluruh produk Aktif) untuk teks
      "Menampilkan X dari Y produk".
    - Perapian format oleh `pint` (`'%'.$request->q.'%'`).

16. **`app/Http/Controllers/ProductController.php`**
    - `index()` menerima parameter pencarian `q` (filter `name LIKE %q%`) dan mengirim `$search`
      ke view — dipakai kotak pencarian pada toolbar daftar produk (desain `daftar_produk_admin`).

---

## 4. Penyesuaian dengan pengujian yang sudah ada

Agar tidak ada regresi, beberapa teks/kelas dari desain diselaraskan dengan ekspektasi test:

| Test | Ekspektasi yang dipertahankan | Penyesuaian |
|---|---|---|
| `UsabilityPerformanceSmokeTest` | `grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4` pada `/` | Grid katalog memakai 4 kolom di desktop (design system juga menyebut "3 atau 4 kolom di desktop") |
| `UsabilityPerformanceSmokeTest` | `overflow-x-auto` di `/admin/products` | Tabel & baris chip memakai `overflow-x-auto` |
| `UsabilityPerformanceSmokeTest` | `Login Pengelola`, `Masuk untuk mengelola katalog produk`, `name="email"`, `name="password"`, `name="viewport"` | Dipertahankan pada halaman login baru |
| `UsabilityPerformanceSmokeTest` | `Monitoring Program`, `Kelola Produk`, `Kelola Operator`, `Backup Data`, `Keluar`, `Tambah Produk`, `Simpan Produk`, `Kembali ke Daftar Produk` | Label menu sidebar & tombol memakai teks tersebut (desain memakai "Daftar Produk"/"Manajemen Operator", diganti agar sesuai test) |
| `UsabilityPerformanceSmokeTest` | `border-red-500` saat validasi gagal | Input error tetap memakai kelas `border-red-500` |
| `PublicCatalogTest` | `Rp15.000` (tanpa spasi), `Gratis`, tidak ada `Rp0` | Format harga tetap `Rp` + `number_format` (tanpa spasi) — desain menulis `Rp 25.000` |
| `PublicCatalogTest` | `Tidak ada produk yang sesuai dengan kriteria pencarian Anda.` | Dipakai sebagai paragraf empty state (judul tetap "Produk tidak ditemukan" seperti desain) |
| `PublicCatalogTest` | `Detail Produk`, `Kelompok Detail QA`, `Kategori Detail QA`, `Tidak ada deskripsi tambahan untuk produk ini.` | Judul "Detail Produk" ada di header mobile; badge & fallback deskripsi dipertahankan |
| `PublicPurchaseTest` | `Hubungi via WhatsApp` pada halaman detail | Label tombol WhatsApp memakai "Hubungi via WhatsApp" (desain menulis "Pesan via WhatsApp") |
| `ProductStatusTest` | `Arsip`, `Draft`, `Belum dipublikasikan`, `Tampil di katalog publik`, `Disembunyikan dari publik` | Rincian status pada kartu metrik dashboard & kartu status form memakai teks tersebut |
| `ProductStatusTest` | `Semua`, `Pulihkan ke Draft`, rute `archive`/`draft` | Dropdown status & tombol aksi dipertahankan |
| `ProductAccessTest`/`AdminFeatureTest` | URL QR hanya ada untuk produk Aktif | Aturan sama dipertahankan |
| `UploadLimitTest` | `data-max-size="5242880"`, `id="image-size-error"`, `Ukuran foto melebihi 5 MB` | Dropzone baru mempertahankan ketiganya |
| `AdminFeatureTest` | `Mode Pratinjau`, `formaction="…/admin/products/preview"`, `formmethod="POST"`, `Pratinjau untuk produk #ID` | Halaman & tombol pratinjau dipertahankan |
| `BusinessGroupManagementTest`/`CategoryManagementTest` | `Tambah Kelompok Usaha`, `Kelola Kategori`, nama kategori aktif tampil di `/` | Dipertahankan (chip kategori = daftar kategori aktif) |

---

## 5. Perbedaan yang disengaja terhadap gambar desain

1. **Format harga** `Rp65.000` (tanpa spasi) — mengikuti test yang sudah ada; desain menulis `Rp 65.000`.
2. **Label tombol WhatsApp** "Hubungi via WhatsApp" — dipertahankan karena diuji; desain "Pesan via WhatsApp".
3. **Label menu admin** "Kelola Produk"/"Kelola Operator" — dipertahankan karena diuji; desain
   "Daftar Produk"/"Manajemen Operator". Judul halaman operator memakai "Manajemen Operator" +
   badge "Khusus Super Admin".
4. **Grid katalog 4 kolom pada `lg`** (desain 3 kolom) — mengikuti test & design system.
5. **Tidak ada pagination palsu** — katalog menampilkan seluruh produk aktif; teks jumlah
   "Menampilkan X dari Y produk" tetap ada, tetapi bar "Sebelumnya/Berikutnya" dari desain tidak
   dirender karena belum ada fitur paginasi.
6. **Kontrol urutan (`sort`)** ditambahkan di sebelah kotak pencarian (tidak ada di gambar desain)
   agar fitur urut yang sudah ada tetap dapat dipakai.
7. **Info kontak & alamat kelompok usaha** ditambahkan di halaman detail (blok "Informasi
   Kelompok Usaha") agar data FR-04 tetap tampil.
8. **Kotak pencarian + tombol "Uji Pencarian Kosong"** pada desain beranda diganti form pencarian
   nyata + tombol `Cari`; pencarian berjalan di server (parameter `q`), bukan filter JavaScript.
9. **Font & ikon** dimuat dari Google Fonts (sama seperti file desain). Tanpa koneksi internet,
   ikon Material Symbols tampil sebagai teks ligatur dan font jatuh ke sans-serif bawaan.
10. **Beberapa tambahan kecil**: pencarian nama produk di daftar produk admin (`?q=`),
    nama/ukuran berkas terpilih di form produk, dukungan seret & lepas foto, dan tombol
    `Pratinjau` pada tabel produk untuk produk Aktif.
11. **Halaman auth Breeze lain** (`register`, `forgot-password`, `reset-password`,
    `confirm-password`, `verify-email`) dan `layouts/guest.blade.php` **tidak diubah** karena tidak
    termasuk 8 layar desain Stitch dan masih memakai `@vite`/Figtree.
12. **`errors/413.blade.php`** (halaman error 413 mandiri) tidak diubah — sudah berupa halaman
    mandiri tanpa layout/CDN dan tetap dipakai saat `ValidatePostSize` memicu 413.

---

## 6. Verifikasi

| Pemeriksaan | Perintah | Hasil |
|---|---|---|
| Test suite lengkap | `php artisan test` | 143 test — 136 passed, 7 skipped, 0 failed, 705 assertion |
| Gaya kode PHP | `vendor\bin\pint --test app\Http\Controllers\ProductController.php app\Http\Controllers\PublicCatalogController.php` | `passed` |
| Kompilasi Blade | `php artisan view:cache` lalu `php artisan view:clear` | sukses |
| Render 16 halaman | test sementara (dihapus setelah verifikasi) | semua `200 OK`: beranda, beranda kosong, detail produk, login, tentang, dashboard admin, dashboard operator, daftar produk, form tambah, form edit, daftar operator, form operator, daftar kelompok usaha, form kelompok usaha, kategori, pratinjau produk |

### Cara cek manual

1. `php artisan serve` lalu buka `http://localhost:8000` — pastikan header hijau, hero, chip
   kategori, kartu produk, dan pill `Gratis` untuk produk berharga 0.
2. Buka detail produk (`/produk/{slug}`) — tombol `Hubungi via WhatsApp` dan `Beli di Shopee`.
3. Buka `/login` — kartu login sesuai desain; coba login salah untuk melihat alert `Gagal Masuk`.
4. Login Super Admin → `/admin/dashboard` (kartu metrik, diagram komposisi, daftar interaksi),
   `/admin/products` (toolbar, tabel, status pill, QR Code, arsipkan/pulihkan),
   `/admin/products/create` (form, kartu status, dropzone foto, guard 5 MB),
   `/admin/operators`, `/admin/business-groups`, `/admin/categories`.
5. Ciutkan sidebar dengan tombol `menu_open` di kiri atas.

---

## 7. Catatan lanjutan

- Folder `stitch_katalog_digital_produk_lokal/` (berisi `code.html` + tangkapan layar PNG ± 12 MB)
  **tidak** di-commit — silakan putuskan apakah ingin disimpan di repo (mis. `docs/desain/`).
- `.env.example` masih berstatus *modified* di working tree dan berisi kredensial produksi;
  berkas itu **tidak** di-stage/commit. Jalankan `git checkout -- .env.example` dan simpan
  rahasia hanya di `.env`/variabel hosting.
- `resources/views/welcome.blade.php`, `layouts/navigation.blade.php`, `dashboard.blade.php`, dan
  `profile/*` adalah sisa bawaan Laravel/Breeze yang tidak dipakai rute aplikasi dan tidak disentuh.
- Karena seluruh layout memuat Tailwind CDN + Google Fonts, halaman tetap memerlukan koneksi
  internet pada browser pengguna (sama seperti sebelum perubahan).






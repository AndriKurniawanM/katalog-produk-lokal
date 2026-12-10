# Agent-Ready Product and Engineering Specification

**Platform Katalog Digital Produk Lokal Terintegrasi**  
**Versi 2.0 - 9 November 2026**

Dokumen gabungan ini dibuat agar dapat dibaca manusia dan agen AI. Untuk penggunaan dalam repository, pertahankan juga file terpisah karena masing-masing memiliki tanggung jawab berbeda.



---

<!-- Source file: AGENTS.md -->

# Instruksi Agen AI - Platform Katalog Digital Produk Lokal Terintegrasi

Berlaku untuk seluruh agen AI yang membaca atau mengubah repository proyek ini.

## 1. Misi

Bangun dan rawat aplikasi katalog digital lokal sesuai dokumen dalam folder `docs/`. Website adalah katalog dan penghubung ke kanal transaksi eksternal, bukan aplikasi e-commerce.

## 2. Wajib dibaca

Sebelum menulis kode, baca:

- `docs/PRD.md`
- `docs/SRS.md`
- `docs/TECHNICAL_SPEC.md`
- `docs/IMPLEMENTATION_PLAN.md`
- `docs/TEST_PLAN.md`
- `docs/DECISION_LOG.md`

Jangan hanya membaca prompt terakhir. Dokumen-dokumen tersebut adalah konteks proyek.

## 3. Audit repository sebelum perubahan

Langkah pertama pada setiap sesi implementasi:

1. Periksa struktur folder dan file yang sudah ada.
2. Baca `composer.json`, `composer.lock`, `package.json`, dan lockfile frontend untuk mengetahui versi Laravel, PHP, paket, serta framework UI yang benar-benar digunakan.
3. Periksa `php artisan --version`, versi PHP, ekstensi PHP penting, konfigurasi database dari `.env.example`, dan status migrasi. Jangan menampilkan atau menyalin nilai rahasia dari `.env`.
4. Periksa model, migration, factory, seeder, middleware, policy, Form Request, controller, route, Blade/component, dan test yang sudah ada.
5. Buat daftar: sudah ada, sebagian ada, belum ada, dan bertentangan dengan spesifikasi.
6. Sampaikan rencana perubahan kecil sebelum melakukan perubahan yang berisiko.

Pengguna mungkin sudah memiliki model dan migration. **Jangan membuat duplikat hanya karena tidak melihat implementasi pada dokumen.**

## 4. Perlindungan pekerjaan yang sudah ada

- Jangan menulis ulang file yang sudah benar hanya untuk menyesuaikan gaya pribadi.
- Jangan menghapus model, migration, route, data, atau fitur yang sudah berjalan tanpa alasan yang dapat dibuktikan.
- Jangan mengedit migration yang sudah pernah dijalankan pada lingkungan bersama/produksi. Buat migration baru untuk perubahan skema.
- Sebelum perubahan migration, periksa `migrate:status` dan struktur database. Jika belum ada data dan migration belum dijalankan, perubahan awal boleh dilakukan setelah dipastikan aman.
- Jangan menjalankan `migrate:fresh`, `db:wipe`, seeder destruktif, atau reset database tanpa persetujuan eksplisit.
- Jangan mengubah versi Laravel/PHP atau mengganti frontend stack tanpa bukti bahwa itu diperlukan.

## 5. Aturan arsitektur

- Ikuti versi Laravel dan paket yang sudah terpasang. Jangan mengasumsikan versi framework dari ingatan atau prompt lain.
- Gunakan satu model Eloquent `User` dengan atribut `role`; jangan membuat subclass `Operator` dan `SuperAdmin` sebagai model autentikasi terpisah.
- Gunakan middleware untuk autentikasi/status akun dan Policy/Gate untuk otorisasi resource.
- Gunakan Form Request untuk validasi input yang kompleks.
- Pisahkan logika kanal pembelian melalui `PurchaseChannelStrategy` dan `PurchaseChannelService` atau struktur setara yang sudah ada.
- Jangan membuat API REST, SPA, repository pattern, service layer berlebihan, atau microservice kecuali repository/spesifikasi nyata membutuhkannya.
- Pertahankan framework UI yang sudah terpasang. Bila proyek baru dan belum ada framework UI, gunakan satu pilihan saja; jangan memuat Tailwind dan Bootstrap bersamaan.
- Terapkan penamaan konsisten sesuai `docs/TECHNICAL_SPEC.md`.

## 6. Aturan keamanan dan otorisasi

- Semua route administrasi wajib dilindungi autentikasi dan pemeriksaan `is_active` pada setiap request.
- Semua aksi resource wajib melalui Policy atau pemeriksaan otorisasi ekuivalen.
- Operator hanya boleh mengakses produk dengan `business_group_id` yang sama dengan akun login.
- `business_group_id` Operator harus ditentukan dari akun di server, bukan dipercaya dari form/request.
- `created_by` harus diisi server saat create dan tidak boleh berubah saat update.
- Super Admin dapat mengelola lintas kelompok, tetapi tidak berarti endpoint publik boleh mengekspos data Draft/Arsip.
- Simpan password menggunakan hashing Laravel; jangan menyimpan plaintext atau mengembalikan hash ke UI.
- Validasi tipe file berdasarkan MIME/konten serta ukuran; jangan percaya nama file atau ekstensi saja.
- Validasi ulang status produk dan URL kanal pada endpoint redirect, bukan hanya saat menyimpan form.
- URL redirect Shopee wajib HTTPS dan host exact-match allowlist.
- Jangan meletakkan file backup SQL di direktori publik.
- Jangan memasukkan `.env`, password, token, atau kredensial ke log, output, commit, atau artefak.

## 7. Aturan perilaku produk

- Hanya status `active` yang dapat diakses publik.
- `draft` dan `archived` harus menghasilkan 404 pada URL detail dan endpoint redirect publik.
- Produk `active` wajib memiliki nama, harga >= 0, kategori aktif, foto valid, dan minimal satu kanal valid.
- Produk `draft`/`archived` tetap wajib memiliki nama, harga >= 0, dan kategori; foto serta kanal boleh kosong.
- `featured=true` tidak boleh membuat produk Draft/Arsip tampil.
- Rp0 adalah harga yang sah dan label tampilnya `Gratis`.
- Setiap pemuatan detail publik produk Aktif menghasilkan satu event view, termasuk refresh. Preview tidak menghasilkan event publik.
- Klik kanal dicatat hanya setelah produk dan kanal tervalidasi, sebelum redirect.
- Semua statistik v1.4 adalah total sepanjang waktu; jangan menambahkan filter tanggal.
- Arsip adalah pengganti penghapusan permanen.
- Slug dibuat sekali dan tidak berubah ketika nama produk diedit.

## 8. Cara bekerja

- Kerjakan satu fase dari `docs/IMPLEMENTATION_PLAN.md` pada satu waktu.
- Buat perubahan sekecil mungkin dan kelompokkan berdasarkan domain.
- Setelah perubahan: jalankan test relevan, `php artisan test` bila memungkinkan, pemeriksaan static/lint yang tersedia, dan build frontend bila file frontend berubah.
- Jangan mengklaim test sukses jika belum dijalankan. Tuliskan command dan ringkasan hasil aktual.
- Jika test gagal sebelum perubahan, bandingkan baseline dan laporkan dengan jelas.
- Tambahkan atau perbarui test saat memperbaiki bug.
- Jangan menambahkan dependency baru sebelum memeriksa package yang sudah tersedia dan kompatibilitasnya.
- Update dokumentasi dan `docs/DECISION_LOG.md` ketika keputusan baru mengubah perilaku atau kontrak teknis.

## 9. Format laporan setiap fase

Akhiri pekerjaan dengan:

1. **Audit singkat:** file/fitur yang ditemukan sudah ada.
2. **Perubahan:** file dan perilaku yang diubah.
3. **Validasi:** command test/lint/build yang dijalankan dan hasil aktual.
4. **Risiko/sisa pekerjaan:** masalah yang belum selesai atau keputusan yang masih dibutuhkan.
5. **Migration/data impact:** apakah ada migration baru, perubahan data, atau langkah deployment.

Jangan menulis laporan seolah-olah aplikasi sudah lengkap bila baru sebagian.


---

<!-- Source file: docs/PRD.md -->

# Product Requirements Document (PRD)
## Platform Katalog Digital Produk Lokal Terintegrasi

**Versi:** 2.0 (agent-oriented)  
**Basis:** SRS v1.4, 24 Oktober 2026  
**Tanggal penyusunan:** 9 November 2026

## 1. Ringkasan produk

Platform Katalog Digital Produk Lokal Terintegrasi adalah aplikasi web responsif/mobile-first yang menjadi pusat informasi dan promosi produk lokal. Masyarakat dapat menemukan produk tanpa membuat akun. Dari detail produk, pengunjung melanjutkan komunikasi atau pembelian melalui WhatsApp dan/atau Shopee.

Operator Lokal mengelola produk milik kelompok usahanya melalui dashboard sederhana. Super Admin mengelola operator, kategori, kelompok usaha, seluruh produk, backup, dan monitoring aktivitas.

**Prinsip produk:** katalog dan penghubung pemasaran, bukan tempat transaksi.

## 2. Masalah yang diselesaikan

- Informasi produk lokal tersebar di berbagai kanal promosi.
- Calon pembeli sulit menemukan katalog dan informasi produk yang konsisten.
- Pengelola usaha membutuhkan cara sederhana untuk memperbarui informasi produk.
- Pengelola program membutuhkan ringkasan jumlah produk dan event interaksi.
- Materi promosi fisik membutuhkan jalur menuju detail produk digital melalui QR Code.

## 3. Tujuan produk

1. Menyediakan katalog digital terpusat untuk produk lokal.
2. Memudahkan masyarakat mencari dan memahami informasi produk.
3. Mengarahkan calon pembeli ke kanal WhatsApp atau Shopee milik penjual.
4. Memudahkan Operator Lokal mengelola produk kelompok usahanya.
5. Memungkinkan Super Admin mengelola sistem lintas kelompok.
6. Menyediakan statistik event tampilan dan klik sebagai indikator interaksi.
7. Menghubungkan materi promosi fisik ke halaman produk melalui QR Code.

## 4. Bukan tujuan produk

Sistem tidak menyediakan:

- Keranjang belanja atau checkout.
- Pembayaran online, payment gateway, atau pencatatan pembayaran.
- Pengelolaan pengiriman, pelacakan pesanan, atau stok marketplace.
- Chat internal, loyalty point, atau review/ratings kompleks.
- Integrasi API WhatsApp atau Shopee.
- Pemrosesan pesanan atau bukti bahwa transaksi benar-benar terjadi.

Klik WhatsApp/Shopee hanya menunjukkan minat/interaksi, bukan penjualan.

## 5. Pengguna dan kebutuhan

### 5.1 Pengunjung

Masyarakat umum yang mengakses situs melalui smartphone, laptop, atau desktop.

Kebutuhan:
- Membuka katalog tanpa login.
- Melihat produk Aktif.
- Mencari berdasarkan nama, memfilter kategori, dan mengurutkan hasil.
- Melihat detail, harga, kategori, serta informasi produsen yang tersedia.
- Menghubungi penjual lewat WhatsApp atau membuka listing Shopee bila kanal valid.
- Membuka detail produk melalui QR Code.

### 5.2 Operator Lokal

Pengelola dari satu kelompok usaha dan memiliki akun.

Kebutuhan:
- Login ke dashboard.
- Menambah, mengubah, menyimpan Draft, mengaktifkan, atau mengarsipkan produk kelompoknya.
- Mengunggah foto, memilih kategori, mengisi harga dan kanal pembelian.
- Melihat preview sebelum menyimpan.
- Menghasilkan QR untuk produk Aktif milik kelompoknya.
- Melihat statistik hanya untuk kelompoknya.

### 5.3 Super Admin

Pengelola sistem dengan hak lintas kelompok.

Kebutuhan:
- Login dan melihat monitoring keseluruhan.
- Mengelola operator, kategori, dan kelompok usaha.
- Melihat, menambah, mengubah, serta mengarsipkan produk dari seluruh kelompok.
- Melihat statistik gabungan.
- Melakukan backup SQL.
- Melakukan preview dan generate QR sesuai ketentuan.

## 6. Ruang lingkup versi ini

### 6.1 Fitur publik

- Halaman katalog produk.
- Pencarian nama produk.
- Filter kategori aktif.
- Urutan: terbaru, harga terendah, harga tertinggi.
- Detail produk.
- Tombol WhatsApp dengan pesan otomatis.
- Tombol Shopee melalui allowlist URL.
- QR Code menuju URL detail berbasis slug.

### 6.2 Fitur administrasi

- Login dan logout.
- Dashboard Operator dan Super Admin.
- CRUD produk sesuai hak akses, dengan arsip sebagai pengganti delete.
- Status Draft/Aktif/Arsip.
- Validasi data dan foto.
- Preview produk.
- Produk unggulan.
- Pengelolaan kategori.
- Pengelolaan operator.
- Pengelolaan kelompok usaha.
- Statistik event.
- Monitoring lintas kelompok.
- Backup database SQL.

## 7. Alur utama produk

1. Operator masuk ke dashboard.
2. Operator membuat produk dengan nama, harga, kategori, deskripsi opsional, foto, dan kanal opsional.
3. Operator memilih status produk.
4. Sistem memvalidasi data umum; bila status Aktif, sistem juga mewajibkan foto valid dan minimal satu kanal pembelian valid.
5. Produk yang Aktif tampil di katalog. Draft dan Arsip tidak dapat dibuka melalui URL publik.
6. Pengunjung menemukan produk, membuka detail, lalu memilih WhatsApp atau Shopee.
7. Sistem memvalidasi ulang produk dan kanal, mencatat satu event klik, kemudian melakukan redirect.
8. Dashboard menampilkan hitungan view dan klik sesuai ruang lingkup kelompok atau sistem.

## 8. Prioritas rilis

| Prioritas | Kapabilitas | Catatan |
|---|---|---|
| P1 - inti | Login, katalog, detail, pencarian, kategori, manajemen produk, WhatsApp, Shopee | Membentuk produk minimum yang dapat digunakan |
| P2 - pengelolaan | Draft, Arsip, featured, preview, operator, kelompok usaha | Mengamankan operasi pengelolaan harian |
| P3 - pendukung | QR Code, statistik view/klik, monitoring, backup | Menambah pengukuran dan keberlanjutan |

Semua kebutuhan tetap bagian dari target versi; prioritas mengatur urutan pengerjaan, bukan penghapusan fitur.

## 9. Indikator keberhasilan

### Indikator yang memang ditetapkan sumber

- Jumlah kelompok usaha.
- Jumlah operator.
- Jumlah produk dan produk Aktif.
- Jumlah event view.
- Jumlah klik WhatsApp.
- Jumlah klik Shopee.
- Produk dengan interaksi tertinggi, dihitung sebagai `view + klik WhatsApp + klik Shopee`.
- Waktu muat halaman utama sekitar maksimal 3 detik pada koneksi normal.

### Batas interpretasi

Dokumen sumber tidak menetapkan target angka adopsi, target penjualan, conversion rate, atau jumlah pembeli unik. Jangan mengarang KPI tersebut. Dashboard tidak boleh menampilkan jumlah transaksi atau pengunjung unik seolah-olah tersedia.

## 10. Asumsi dan ketergantungan

- Pengguna memiliki koneksi internet.
- Operator dan Super Admin memiliki akun terdaftar.
- Operator terikat pada satu kelompok usaha valid.
- WhatsApp dan Shopee merupakan layanan eksternal; sistem hanya membuka URL.
- Browser modern dan teknologi web yang digunakan didukung.
- Sistem dibangun menggunakan Laravel dan MySQL; versi tepat mengikuti repository yang ada.

## 11. Risiko produk

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Operator mengubah produk kelompok lain | Integritas dan kepemilikan data rusak | Policy, query scope, dan test lintas kelompok |
| URL Shopee tidak tervalidasi | Open redirect/phishing | Allowlist host exact-match dan validasi ulang pada redirect |
| Produk Draft/Arsip bocor ke publik | Data tidak sesuai status | Semua query publik dan endpoint redirect memfilter status Aktif |
| Statistik disalahartikan sebagai pembelian | Laporan program keliru | Label event interaksi; jangan menyebutnya penjualan |
| Backup SQL tersebar | Kebocoran hash password dan data | Akses Super Admin, direktori privat, unduh aman, cleanup |
| Operator kesulitan menggunakan form | Produk tidak terpelihara | Mobile-first, field jelas, preview, pesan validasi manusiawi |

## 12. Batas dokumen

PRD ini mendefinisikan apa dan mengapa produk dibangun. Kontrak rinci fitur ada di `SRS.md`, keputusan teknis ada di `TECHNICAL_SPEC.md` dan `DECISION_LOG.md`.


---

<!-- Source file: docs/SRS.md -->

# Software Requirements Specification (SRS)
## Platform Katalog Digital Produk Lokal Terintegrasi

**Versi:** 2.0 (agent-oriented)  
**Sumber:** SRS v1.4, 24 Oktober 2026  
**Tanggal:** 9 November 2026  
**Jenis sistem:** Aplikasi web responsif, mobile-first

## 1. Pendahuluan

Dokumen ini menetapkan perilaku sistem yang harus dibangun. Sistem menyediakan katalog publik dan panel administrasi untuk pengelolaan produk lokal. Transaksi berlangsung di luar website melalui WhatsApp atau Shopee.

### 1.1 Aktor

| Aktor | Autentikasi | Batas akses |
|---|---|---|
| Pengunjung | Tidak | Data produk Aktif dan informasi publik produsen |
| Operator Lokal | Wajib | Produk dan statistik dalam satu kelompok usaha yang terhubung ke akunnya |
| Super Admin | Wajib | Pengelolaan sistem dan data seluruh kelompok |

## 2. Aturan status produk

Status internal yang digunakan aplikasi ditetapkan dalam `TECHNICAL_SPEC.md`: `draft`, `active`, dan `archived`. Label UI berbahasa Indonesia: Draft, Aktif, Arsip.

| Aturan | Draft | Aktif | Arsip |
|---|---|---|---|
| Nama wajib | Ya | Ya | Ya |
| Harga >= Rp0 wajib | Ya | Ya | Ya |
| Kategori aktif wajib | Ya | Ya | Ya |
| Foto valid wajib | Tidak | Ya | Tidak |
| Minimal satu kanal valid | Tidak | Ya | Tidak |
| Tampil di katalog publik | Tidak | Ya | Tidak |
| URL detail publik | 404 | Tampil | 404 |
| Redirect pembelian | 404 | Dapat dilakukan setelah validasi ulang | 404 |
| QR dapat dibuat/diunduh | Tidak | Ya, oleh pemilik kelompok atau Super Admin | Tidak |
| Bisa featured | Nilai boleh tersimpan, tetapi tidak tampil | Tampil bila `featured=true` | Nilai boleh tersimpan, tetapi tidak tampil |
| Data tetap disimpan | Ya | Ya | Ya |

Foto dan kanal yang tidak wajib pada Draft/Arsip boleh bernilai null. Namun, bila field opsional diisi, formatnya tetap wajib valid. Deskripsi selalu opsional.

## 3. Kebutuhan fungsional

### FR-01 - Melihat katalog produk

- Aktor: Pengunjung.
- Sistem menampilkan produk berstatus Aktif saja.
- Katalog menampilkan kartu produk yang sekurang-kurangnya memuat foto, nama, harga, kategori, dan akses ke detail.
- Pengunjung tidak perlu login.

### FR-02 - Mencari produk

- Aktor: Pengunjung.
- Pencarian dilakukan berdasarkan nama produk.
- Hasil hanya boleh berasal dari produk Aktif.
- Bila tidak ada hasil, tampilkan pesan `Produk tidak ditemukan`.

### FR-03 - Memfilter dan mengurutkan produk

- Aktor: Pengunjung.
- Filter berdasarkan kategori yang aktif.
- Opsi urutan: terbaru, harga terendah, harga tertinggi.
- Filter dan urutan diterapkan hanya pada produk Aktif.

### FR-04 - Melihat detail produk

- Aktor: Pengunjung.
- Detail produk Aktif menampilkan foto, nama, harga, kategori, dan nama kelompok usaha/produsen.
- Deskripsi, kontak, dan alamat produsen ditampilkan hanya jika datanya tersedia.
- Jika deskripsi kosong/null, bagian deskripsi boleh tidak dirender; jangan membuat isi pengganti.
- Tombol WhatsApp/Shopee hanya tampil apabila kanal terkait valid.
- Harga Rp0 ditampilkan sebagai `Gratis`.

### FR-05 - Menghubungi penjual melalui WhatsApp

- Aktor: Pengunjung.
- Tombol hanya dapat digunakan untuk produk Aktif dengan nomor WhatsApp Indonesia yang valid.
- Nomor dinormalisasi dan disimpan sebagai `628...`.
- Sistem membuat pesan:

```text
Halo, saya tertarik membeli:
Produk: [Nama Produk]
Harga: [Harga Produk]
```

- Harga nol ditulis `Gratis`; harga positif memakai format Rupiah.
- Pesan di-URL-encode satu kali dan diarahkan ke `https://wa.me/{nomor}`.
- Status produk dan nomor divalidasi ulang pada endpoint redirect.
- Satu event klik WhatsApp dicatat setelah validasi berhasil dan sebelum redirect.

### FR-06 - Membuka produk di Shopee

- Aktor: Pengunjung.
- Tombol hanya tersedia untuk produk Aktif dengan URL HTTPS yang host-nya cocok persis dengan allowlist:
  - `shopee.co.id`
  - `www.shopee.co.id`
  - `shope.ee`
  - `s.shopee.co.id`
  - `s.shopee.com`
- URL divalidasi saat disimpan dan divalidasi ulang ketika redirect.
- Satu event klik Shopee dicatat setelah validasi berhasil dan sebelum redirect.
- URL kosong/tidak valid atau produk nonaktif tidak boleh menghasilkan redirect atau event klik.

### FR-07 - Login administrasi

- Aktor: Operator Lokal dan Super Admin.
- Login menggunakan email dan password.
- Kredensial harus benar dan `is_active=true`.
- Login berhasil membuat sesi aman dan mengarahkan pengguna ke dashboard sesuai role.
- Kredensial salah atau akun nonaktif tidak memperoleh akses.

### FR-08 - Mengelola produk oleh Operator Lokal

- Aktor: Operator Lokal.
- Operator dapat menambah, melihat, mengubah, dan mengarsipkan produk milik kelompoknya.
- Operator dapat mengubah nama, harga, deskripsi, kategori, foto, nomor WhatsApp, URL Shopee, status, dan flag unggulan.
- `business_group_id` ditentukan dari akun login; operator tidak dapat memindahkan produk ke kelompok lain.
- `created_by` diisi server saat pertama kali dibuat dan tidak berubah saat update.
- Field inti (nama, harga, kategori, status) wajib valid pada seluruh status.
- Foto dan kanal boleh kosong untuk Draft/Arsip, tetapi Aktif wajib memenuhi BR-11.
- Sistem menolak penyimpanan bila validasi gagal dan mempertahankan data lama.

### FR-09 - Validasi data produk

- Aktor: Sistem, pada operasi create/update dari Operator atau Super Admin.
- Harga harus numerik dan >= 0.
- Nama wajib diisi.
- Kategori harus ada dan aktif.
- Jika WhatsApp diisi, nomor wajib lolos normalisasi/validasi Indonesia.
- Jika URL Shopee diisi, harus HTTPS dan host exact-match allowlist.
- Foto yang diterima hanya JPEG/JPG, PNG, WEBP; maksimum 5 MB sebelum pemrosesan.
- Sistem memeriksa MIME/konten file, bukan hanya ekstensi.
- Bila status Aktif, foto valid dan minimal satu kanal valid wajib tersedia.
- Pesan error menyebut field dan alasan dengan bahasa yang jelas.

### FR-10 - Mengelola status produk

- Aktor: Operator Lokal dan Super Admin.
- Status: Draft, Aktif, Arsip.
- Aktif dapat dilihat publik; Draft dan Arsip tidak.
- Arsip mempertahankan data produk serta event historis.

### FR-11 - Preview produk

- Aktor: Operator pemilik produk dan Super Admin.
- Preview menampilkan tampilan mendekati detail publik berdasarkan data form saat ini, termasuk perubahan yang belum disimpan.
- Preview tidak menyimpan perubahan, tidak mengubah status, tidak memublikasikan produk, dan tidak membuat event view publik.

### FR-12 - Menentukan produk unggulan

- Aktor: Operator Lokal dan Super Admin.
- Form menyediakan flag `featured`.
- Hanya produk yang `status=active` dan `featured=true` yang tampil pada bagian unggulan publik.
- Flag unggulan pada Draft/Arsip tidak membuatnya tampil.

### FR-13 - Membuat QR Code produk

- Aktor: Operator pemilik kelompok atau Super Admin.
- QR hanya tersedia untuk produk tersimpan berstatus Aktif.
- QR mengarah ke URL detail berdasarkan slug stabil.
- QR dapat ditampilkan dan diunduh, minimal PNG.
- Draft/Arsip tidak menyediakan aksi QR.

### FR-14 - Mencatat statistik produk

- Aktor: Sistem.
- Setiap pemuatan berhasil halaman detail publik produk Aktif menghasilkan tepat satu event view, termasuk refresh.
- Preview tidak dihitung sebagai view publik.
- Klik kanal dicatat satu kali setelah status dan kanal tervalidasi, sebelum redirect.
- Event yang dihitung: view, klik WhatsApp, klik Shopee.
- Statistik adalah hitungan event; bukan pengunjung unik, transaksi, atau penjualan.

### FR-15 - Melihat statistik

- Aktor: Operator Lokal dan Super Admin.
- Tampilkan jumlah produk, produk Aktif, produk Draft, view, klik WhatsApp, klik Shopee.
- Operator hanya melihat agregat produk kelompoknya.
- Super Admin melihat agregat semua kelompok.
- Interaksi = view + klik WhatsApp + klik Shopee.

### FR-16 - Mengelola kategori

- Aktor: Super Admin.
- Dapat menambah, melihat, dan mengubah kategori.
- Kategori awal: Makanan, Minuman, Kerajinan, Pertanian, Lainnya.
- Kategori hanya dapat dinonaktifkan bila tidak direferensikan oleh produk apa pun, termasuk Draft dan Arsip.
- Jika masih direferensikan, penonaktifan ditolak sampai produk dipindahkan ke kategori lain.

### FR-17 - Mengelola operator

- Aktor: Super Admin.
- Dapat melihat, menambah, mengubah, dan menonaktifkan akun Operator.
- Akun Operator wajib terhubung ke satu kelompok usaha valid.
- Setelah akun dinonaktifkan, request admin berikutnya harus ditolak dan login baru tidak diperbolehkan.
- Akun Super Admin boleh memiliki `business_group_id=NULL`.

### FR-18 - Mengelola kelompok usaha

- Aktor: Super Admin.
- Dapat menambah dan mengubah nama, deskripsi, kontak, dan alamat kelompok usaha.
- Kelompok usaha terhubung dengan akun Operator dan produk.
- SRS sumber tidak mendefinisikan penghapusan kelompok; jangan menambahkan fitur delete tanpa keputusan terpisah.

### FR-19 - Monitoring program

- Aktor: Super Admin.
- Dashboard menampilkan jumlah kelompok usaha, produk, Operator, produk Aktif, view, klik WhatsApp, klik Shopee.
- Tampilkan produk dengan interaksi tertinggi, dihitung dari total view + klik WhatsApp + klik Shopee.
- Semua angka dan peringkat memakai periode sepanjang waktu (all-time).
- Tidak ada filter periode pada versi ini.

### FR-20 - Mengelola seluruh produk

- Aktor: Super Admin.
- Dapat melihat, menambah, dan mengubah produk dari semua kelompok usaha serta mengarsipkan produk.
- Saat membuat produk, Super Admin memilih kelompok usaha.
- `created_by` diisi ID Super Admin yang sedang login.
- `created_by` tidak berubah ketika produk diedit.
- Penghapusan permanen tidak tersedia.

### FR-21 - Backup data

- Aktor: Super Admin.
- Super Admin dapat meminta dan mengunduh backup database dalam format SQL.
- Backup harus merepresentasikan data terkini saat proses backup.
- File backup mengandung hash password dan harus diperlakukan sebagai data sensitif.
- Akses non-Super Admin ditolak.

### FR-22 - Logout (kebutuhan turunan)

- Aktor: Operator Lokal dan Super Admin.
- Pengguna dapat mengakhiri sesi administrasi.
- Sistem menginvalidasi sesi lama dan memperbarui token CSRF/session sesuai mekanisme Laravel.
- FR-22 ditambahkan untuk melengkapi alur autentikasi sesi; kebutuhan ini tersirat oleh alur login/logout di materi OOP sumber, tetapi tidak ditulis sebagai FR tersendiri.

## 4. Kebutuhan non-fungsional

### NFR-01 - Usability

Menu mudah dipahami, langkah pengelolaan produk ringkas, tombol utama mudah ditemukan, dan pesan error menjelaskan tindakan yang harus dilakukan.

### NFR-02 - Performance efficiency

Target sumber: halaman utama maksimal sekitar 3 detik pada koneksi normal. Pencarian tidak menimbulkan jeda yang mengganggu. Foto di-resize/dikompresi otomatis. Definisi perangkat, bandwidth, dan metode pengukuran belum ditentukan.

### NFR-03 - Compatibility

Mendukung smartphone Android, laptop, desktop, Google Chrome, Microsoft Edge, Mozilla Firefox, serta browser smartphone modern.

### NFR-04 - Reliability

Data tersimpan tetap ada setelah reload; Draft/Arsip tidak tampil publik; rute detail dan redirect untuk Draft/Arsip menghasilkan 404; kegagalan proses memberikan pesan yang sesuai.

### NFR-05 - Security

Password di-hash; admin wajib login; role/resource dibatasi; input divalidasi; sesi aman; backup hanya untuk Super Admin; hash password pada backup dilindungi; status `is_active` diperiksa pada setiap request admin.

### NFR-06 - Maintainability

Struktur Laravel konsisten; pemisahan tanggung jawab frontend/backend/database jelas; penamaan konsisten; perubahan modul dibatasi dampaknya.

### NFR-07 - Mobile responsiveness

Teks terbaca; tombol mudah disentuh; grid produk responsif; form tidak melebar keluar viewport; menu tetap dapat digunakan pada smartphone.

### NFR-08 - Image optimization

Alur upload: validasi -> resize/kompres -> simpan. Batas file mentah 5 MB; file di atas batas ditolak. File yang diterima JPEG/JPG, PNG, WEBP. MIME/konten diperiksa. File <=5 MB diproses otomatis; operator tidak perlu mengecilkan manual.

## 5. Aturan bisnis

- **BR-01:** Hanya produk Aktif tampil di katalog publik.
- **BR-02:** Draft tidak dapat dibuka dari rute publik.
- **BR-03:** Arsip tetap tersimpan, tetapi tidak tampil publik.
- **BR-04:** Operator wajib memiliki kelompok usaha dan hanya dapat melihat/mengelola produk kelompoknya; tidak dapat mengubah kelompok produk.
- **BR-05:** Super Admin memiliki kewenangan pengelolaan lintas kelompok.
- **BR-06:** Tombol Shopee hanya tampil untuk HTTPS + host allowlist; tombol WhatsApp hanya untuk nomor Indonesia valid/ternormalisasi; redirect memvalidasi ulang.
- **BR-07:** Harga tidak boleh negatif.
- **BR-08:** QR hanya untuk produk Aktif dan memakai URL detail stabil.
- **BR-09:** Transaksi terjadi di luar website.
- **BR-10:** Klik kanal hanya event interaksi, bukan transaksi berhasil.
- **BR-11:** Produk Aktif wajib memiliki nama, harga, kategori aktif, foto valid, dan minimal satu kanal valid.
- **BR-12:** Draft tetap wajib memiliki nama, harga, kategori; foto/kanal boleh kosong; Draft/Arsip menghasilkan 404 pada detail publik/redirect.
- **BR-13:** Produk tidak dihapus permanen melalui UI; gunakan Arsip.
- **BR-14:** Slug dibuat sekali, unik, dan tidak berubah saat nama diedit; QR cetak memakai slug tersebut; Draft/Arsip 404; URL yang sama aktif kembali jika produk diaktifkan.
- **BR-15:** Kategori awal adalah Makanan, Minuman, Kerajinan, Pertanian, Lainnya; kategori terpakai tidak dapat dinonaktifkan.
- **BR-16:** Operator harus memiliki kelompok valid; akun nonaktif kehilangan akses pada request admin berikutnya dan login baru.
- **BR-17:** Harga Rp0 valid dan tampil sebagai `Gratis` termasuk pada pesan WhatsApp; harga positif tampil sebagai Rupiah.
- **BR-18:** Setiap pemuatan detail Aktif yang berhasil, termasuk refresh, dicatat satu event view; bukan pengunjung unik.
- **BR-19:** Interaksi = view + klik WhatsApp + klik Shopee; statistik dan ranking memakai all-time; filter periode tidak tersedia.

## 6. Kriteria penerimaan sistem

Sistem tidak dapat dinyatakan siap hanya karena halaman dapat dibuka. Minimal:

1. Semua aturan visibilitas status diuji pada katalog, detail, QR, dan redirect.
2. Policy menghalangi akses lintas kelompok meskipun ID produk dimanipulasi.
3. Validasi aktif/draft/arsip sesuai tabel status.
4. Redirect kanal divalidasi ulang dan tidak mencatat klik jika tidak valid.
5. Statistik mengikuti definisi event dan lingkup akses.
6. Backup hanya bisa diunduh Super Admin dan tidak tersimpan di web root.
7. Test plan dijalankan; status test dilaporkan berdasarkan hasil aktual.


---

<!-- Source file: docs/TECHNICAL_SPEC.md -->

# Technical Specification
## Platform Katalog Digital Produk Lokal Terintegrasi

**Versi:** 2.0 (agent-oriented)  
**Tujuan:** Mengubah kebutuhan produk menjadi kontrak teknis yang dapat dikerjakan agen AI tanpa menebak-nebak arsitektur.

## 1. Prinsip implementasi

1. **Audit sebelum coding.** Repository saat ini lebih penting daripada asumsi versi framework. Periksa `composer.json`, lockfile, migration status, model dan route.
2. **Laravel monolith.** Rekomendasi awal adalah aplikasi Laravel monolitik dengan controller, Eloquent, Form Request, middleware, Policy, service, dan view. Tidak ada kebutuhan eksplisit untuk REST API atau microservice.
3. **Pertahankan implementasi yang sudah ada.** Bila aplikasi sudah menggunakan Blade, Inertia, Vue, React, Livewire, Tailwind, atau Bootstrap, pertahankan yang sudah terpasang kecuali ada alasan kuat.
4. **Satu sumber otorisasi.** Gunakan satu model `User` dengan `role`, bukan kelas/model autentikasi turunan `Operator` dan `SuperAdmin`.
5. **Validasi berlapis.** Form Request menangani format input, Policy menangani hak akses, service menangani aturan bisnis lintas model, dan database menjaga integritas relasi.
6. **Tidak ada transaksi internal.** WhatsApp/Shopee hanya URL eksternal.

## 2. Stack dan kompatibilitas

| Lapisan | Ketentuan |
|---|---|
| Backend | Laravel versi yang sudah terpasang pada repository |
| Bahasa | PHP sesuai constraint `composer.json` |
| Database | MySQL; periksa versi aktual. Sumber menyebut CHECK didukung MySQL 8.0.16+ |
| UI | Framework yang sudah digunakan. Pada proyek baru yang belum memilih, gunakan satu framework UI saja |
| Browser | Chrome, Edge, Firefox, browser Android modern |
| Layout | Mobile-first dan responsive |

Jangan menaikkan versi Laravel/PHP atau mengganti framework UI hanya untuk menyesuaikan contoh dokumen.

## 3. Keputusan model pengguna dan otorisasi

### 3.1 Satu model User

`App\\Models\\User` memuat sekurang-kurangnya:

- `id`
- `name`
- `email`
- `password` (hash)
- `role` (`operator` atau `super_admin`)
- `is_active` (boolean)
- `business_group_id` (nullable hanya untuk Super Admin)
- `created_at`, `updated_at`

Tidak perlu model autentikasi `Operator extends User` dan `SuperAdmin extends User`. Contoh inheritance pada bab OOP SRS v1.4 bersifat konseptual dan bertentangan dengan catatan implementasinya sendiri yang menyarankan satu Eloquent User + middleware/policy. Untuk Laravel gunakan `role` + Policy.

### 3.2 Matriks akses

| Aksi | Pengunjung | Operator | Super Admin |
|---|---:|---:|---:|
| Baca katalog/detail Aktif | Ya | Ya | Ya |
| Kelola produk kelompok sendiri | Tidak | Ya | Ya |
| Kelola produk lintas kelompok | Tidak | Tidak | Ya |
| Ubah `business_group_id` produk | Tidak | Tidak | Ya, saat create/edit lintas kelompok |
| Kelola kategori | Tidak | Tidak | Ya |
| Kelola operator | Tidak | Tidak | Ya |
| Kelola kelompok usaha | Tidak | Tidak | Ya |
| Lihat statistik | Tidak | Hanya kelompok sendiri | Semua kelompok |
| Preview produk | Tidak | Produk kelompok sendiri | Semua kelompok |
| Generate QR Aktif | Tidak | Produk kelompok sendiri | Semua kelompok |
| Backup SQL | Tidak | Tidak | Ya |

Semua akun admin harus `is_active=true` pada login dan setiap request administrasi. Akun nonaktif yang masih memiliki session tidak boleh melanjutkan request admin berikutnya.

### 3.3 Aturan server-side

- Saat Operator create produk, isi `business_group_id` dari `$request->user()->business_group_id`.
- Saat Operator update, Policy harus memastikan `product.business_group_id === user.business_group_id`.
- Abaikan atau tolak field `business_group_id` yang dikirim oleh Operator.
- Saat Super Admin create/update, `business_group_id` harus dipilih dan divalidasi sebagai kelompok yang ada.
- Isi `created_by` dari user yang login pada create.
- Jangan menerima `created_by` dari request.
- Jangan mengubah `created_by` pada update.
- Role `super_admin` tidak perlu dibuat dari form pengelolaan Operator; pembuatan Super Admin dilakukan lewat proses provisioning yang aman.

## 4. Model data relasional

### 4.1 `users`

| Kolom | Tipe/constraint | Catatan |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | Auto increment |
| `name` | VARCHAR(100) NOT NULL | Nama pengguna |
| `email` | VARCHAR(100) UNIQUE NOT NULL | Email login |
| `password` | VARCHAR(255) NOT NULL | Hash Laravel |
| `role` | ENUM('operator','super_admin') NOT NULL | Role akses |
| `is_active` | BOOLEAN DEFAULT TRUE | Status akun |
| `business_group_id` | BIGINT UNSIGNED NULL FK | Wajib jika role operator; null untuk Super Admin |
| `created_at`, `updated_at` | TIMESTAMP nullable | Laravel timestamps |

### 4.2 `categories`

| Kolom | Tipe/constraint | Catatan |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | |
| `name` | VARCHAR(50) UNIQUE NOT NULL | Nama kategori |
| `is_active` | BOOLEAN DEFAULT TRUE | Kategori nonaktif tidak tersedia untuk produk baru |
| `created_at`, `updated_at` | TIMESTAMP nullable | |

Seed kategori awal: Makanan, Minuman, Kerajinan, Pertanian, Lainnya. Seeder harus idempotent (tidak menggandakan kategori bila dijalankan ulang).

### 4.3 `business_groups`

| Kolom | Tipe/constraint | Catatan |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | |
| `name` | VARCHAR(100) NOT NULL | Nama kelompok |
| `description` | TEXT NULL | |
| `contact` | VARCHAR(50) NULL | Kontak publik kelompok |
| `address` | TEXT NULL | Alamat publik kelompok |
| `created_at`, `updated_at` | TIMESTAMP nullable | |

SRS tidak menetapkan `is_active` atau fitur delete kelompok. Jangan menambahkannya tanpa persetujuan. Jangan menghapus kelompok yang masih direferensikan user/produk.

### 4.4 `products`

| Kolom | Tipe/constraint | Catatan |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | |
| `category_id` | BIGINT UNSIGNED NOT NULL FK | Harus mengarah ke kategori aktif untuk penyimpanan/publikasi |
| `business_group_id` | BIGINT UNSIGNED NOT NULL FK | Kelompok pemilik produk |
| `created_by` | BIGINT UNSIGNED NOT NULL FK users.id | Pembuat awal; immutable setelah create |
| `name` | VARCHAR(150) NOT NULL | Nama produk |
| `slug` | VARCHAR(150) UNIQUE NOT NULL | Dibuat sekali; tidak berubah saat nama diedit |
| `description` | TEXT NULL | Opsional |
| `price` | DECIMAL(12,2) NOT NULL, CHECK price >= 0 | Rp0 diperbolehkan |
| `image` | VARCHAR(255) NULL | Path file, bukan binary |
| `whatsapp_number` | VARCHAR(20) NULL | Simpan bentuk `628...` setelah normalisasi |
| `shopee_url` | VARCHAR(255) NULL | URL eksternal tervalidasi |
| `status` | ENUM('draft','active','archived') DEFAULT 'draft' | Nilai internal lower-case; label UI Indonesia |
| `featured` | BOOLEAN DEFAULT FALSE | Tidak mengalahkan filter status |
| `created_at`, `updated_at` | TIMESTAMP nullable | |

**Kompatibilitas skema:** kamus data sumber memakai label status `Draft`, `Aktif`, `Arsip`. Paket ini menstandarkan penyimpanan menjadi lower-case `draft`, `active`, `archived`. Jika migration/database yang sudah berjalan memakai nilai lama, lakukan migration konversi yang aman dan uji data terlebih dahulu; jangan sekadar mengubah enum lama.

### 4.5 `product_views`

| Kolom | Tipe/constraint | Catatan |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | |
| `product_id` | BIGINT UNSIGNED NOT NULL FK products.id | Produk yang dilihat |
| `viewed_at` | TIMESTAMP NOT NULL | Waktu event |

Tidak memakai `created_at`/`updated_at` standar bila hanya `viewed_at` yang digunakan. Model Eloquent terkait harus mengatur `$timestamps = false`.

### 4.6 `purchase_clicks`

| Kolom | Tipe/constraint | Catatan |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | |
| `product_id` | BIGINT UNSIGNED NOT NULL FK products.id | Produk terkait |
| `channel` | ENUM('whatsapp','shopee') NOT NULL | Lower-case |
| `clicked_at` | TIMESTAMP NOT NULL | Waktu event |

Tidak memakai `created_at`/`updated_at` bila hanya `clicked_at` yang digunakan. Model `PurchaseClick` mengatur `$timestamps = false`.

### 4.7 Relasi Eloquent

- `User belongsTo BusinessGroup` melalui `business_group_id`.
- `BusinessGroup hasMany User`.
- `Product belongsTo Category`.
- `Category hasMany Product`.
- `Product belongsTo BusinessGroup`.
- `BusinessGroup hasMany Product`.
- `Product belongsTo User` melalui `created_by` (nama relasi disarankan `creator`).
- `User hasMany Product` melalui `created_by` (nama relasi disarankan `createdProducts`).
- `Product hasMany ProductView`.
- `Product hasMany PurchaseClick`.

### 4.8 Foreign key dan indeks

- Jangan gunakan cascade delete pada tabel event analitik.
- Gunakan perilaku `RESTRICT`/`NO ACTION` untuk relasi yang harus mempertahankan histori.
- Produk tidak dihapus permanen dari UI.
- Tambahkan indeks yang mendukung query:
  - `products(status, created_at)`
  - `products(status, category_id)`
  - `products(business_group_id, status)`
  - `product_views(product_id, viewed_at)`
  - `purchase_clicks(product_id, channel, clicked_at)`
- Unique index untuk `users.email`, `categories.name`, `products.slug`.
- Validasi Laravel tetap wajib walaupun CHECK constraint tersedia di database.

## 5. Kontrak validasi

### 5.1 Validasi umum seluruh status

- `name`: required, string, maksimal 150 karakter.
- `price`: required, numeric, >= 0, sesuai presisi DECIMAL(12,2).
- `category_id`: required, exists, dan kategori aktif.
- `description`: nullable text.
- `status`: salah satu `draft`, `active`, `archived`.
- `featured`: boolean.

### 5.2 Validasi WhatsApp

- Nilai null/kosong diperbolehkan.
- Bila diisi, hanya digit serta pemisah lazim seperti spasi, `(`, `)`, titik, dan tanda hubung yang diterima; `+` hanya di posisi awal.
- Prefix yang diterima: `08`, `62`, `+62`.
- Hapus pemisah, hapus `+` di awal, ubah `08...` menjadi `628...`.
- Hasil akhir wajib cocok dengan `^628[1-9][0-9]{7,10}$` (11-14 digit).
- Simpan hasil normalisasi, bukan teks input mentah.
- Bila field diisi tetapi tidak valid, tolak walaupun produk Draft/Arsip.

### 5.3 Validasi Shopee

- Nilai null/kosong diperbolehkan.
- Bila diisi: parse URL secara terstruktur; scheme harus `https`; host harus exact-match daftar allowlist; tolak userinfo/username/password pada URL; tolak skema atau host lain.
- Validasi harus dilakukan ketika menyimpan dan ketika redirect.
- Jangan menggunakan `str_contains(host, 'shopee')`; gunakan perbandingan exact-match setelah normalisasi huruf kecil.
- Jangan menerima target redirect mentah dari query parameter request.

### 5.4 Validasi foto

- Maksimum 5 MB pada file asli (setara 5120 KB bila validator menggunakan unit KB).
- Terima hanya JPEG/JPG, PNG, WEBP.
- Validasi MIME/konten dan ekstensi.
- Tolak SVG, PDF, file polyglot, dan file yang kontennya tidak cocok dengan MIME yang diharapkan.
- Resize/kompres otomatis menggunakan pustaka/ekstensi yang sudah tersedia; bila perlu dependency baru, cek kompatibilitas sebelum memasang.
- Simpan pada disk publik melalui Laravel Storage dan simpan path relatif di kolom `image`.
- Jangan percaya nama file dari pengguna; buat nama acak.
- Jika penggantian file gagal disimpan, jangan menghapus file lama sebelum transaksi database berhasil.

### 5.5 Aturan status Aktif

Sebelum menyimpan status `active`, server harus memastikan foto valid dan setidaknya salah satu dari `whatsapp_number` atau `shopee_url` telah tervalidasi. Kedua kanal boleh ada sekaligus. Status Draft/Arsip boleh tanpa foto dan kanal.

## 6. Struktur aplikasi yang disarankan

Gunakan struktur yang konsisten dengan repository. Contoh tanggung jawab:

| Komponen | Tanggung jawab |
|---|---|
| `PublicCatalogController` | Daftar publik, pencarian, filter, sort |
| `PublicProductController` | Detail produk Aktif dan event view |
| `PurchaseRedirectController` | Validasi ulang status/kanal, event klik, redirect |
| `Admin\\ProductController` | CRUD/arsip sesuai Policy, termasuk `preview()` data form tanpa publikasi/view |
| `ProductQrController` | Generate/unduh QR untuk produk Aktif yang diotorisasi |
| `Admin\\CategoryController` | CRUD ringan/nonaktif kategori dengan cek referensi |
| `Admin\\OperatorController` | Provisioning dan pengelolaan Operator |
| `Admin\\BusinessGroupController` | Kelola data kelompok usaha |
| `Admin\\DashboardController` | Statistik Operator/Super Admin |
| `Admin\\BackupController` | Backup SQL terbatas Super Admin |
| `StoreProductRequest` / `UpdateProductRequest` | Validasi form produk |
| `ProductPolicy` | Otorisasi produk per kelompok/role |
| `EnsureUserIsActive` | Menolak request admin dari akun nonaktif |
| `PurchaseChannelStrategy` | Kontrak pembentukan URL per kanal |
| `WhatsAppPurchaseStrategy` | Normalisasi nomor dan pesan WhatsApp |
| `ShopeePurchaseStrategy` | Validasi URL Shopee |
| `PurchaseChannelService` | Memilih strategi kanal |

Hindari membuat semua tanggung jawab berada di satu controller. Jangan menambahkan repository pattern jika tidak dibutuhkan oleh pola kode yang sudah ada.

## 7. Rute aplikasi yang disarankan

Rute berikut adalah rancangan implementasi; sesuaikan prefix/nama dengan konvensi repository tanpa mengubah perilakunya.

### Publik

| Method | Path | Perilaku |
|---|---|---|
| GET | `/` | Katalog Aktif |
| GET | `/produk/{slug}` | Detail produk Aktif; selain Aktif 404 |
| GET | `/produk/{slug}/beli/{channel}` | Redirect WhatsApp/Shopee setelah validasi dan pencatatan |

### Administrasi

Semua route admin berada di grup middleware autentikasi + `is_active`.

| Method | Path contoh | Otorisasi |
|---|---|---|
| GET | `/admin/dashboard` | Operator/Super Admin |
| Resource | `/admin/products` | Operator sesuai group; Super Admin semua group |
| POST | `/admin/products/preview` | Preview data yang diotorisasi |
| GET | `/admin/products/{product}/qr` | Owner Operator atau Super Admin; status Aktif |
| Resource | `/admin/categories` | Super Admin |
| Resource | `/admin/operators` | Super Admin |
| Resource | `/admin/business-groups` | Super Admin |
| POST | `/admin/backup` | Super Admin |
| POST | `/logout` | User terautentikasi |

Semua ID resource yang berasal dari browser harus diotorisasi ulang di server. Jangan mengandalkan menu UI untuk keamanan.

## 8. Perilaku redirect kanal pembelian

1. Ambil produk berdasarkan slug dengan status `active`; jika tidak ada, balas 404.
2. Validasi `channel` hanya `whatsapp` atau `shopee`.
3. Minta `PurchaseChannelService` memilih strategi yang sesuai.
4. Strategi WhatsApp menghasilkan URL `wa.me` dari nomor yang dinormalisasi dan pesan yang di-encode satu kali.
5. Strategi Shopee mengembalikan URL tersimpan hanya jika HTTPS dan host exact-match allowlist.
6. Jika strategi gagal, jangan mencatat klik dan jangan redirect.
7. Setelah semua pemeriksaan lolos, simpan satu `purchase_clicks` lalu redirect ke URL tervalidasi.
8. Jangan catat klik sebagai pembelian.

## 9. Statistik dan query

### 9.1 Definisi event

- **View:** satu event setiap request halaman detail publik produk Aktif yang berhasil. Refresh menghasilkan event tambahan.
- **WhatsApp click:** satu event ketika redirect WhatsApp valid dilakukan.
- **Shopee click:** satu event ketika redirect Shopee valid dilakukan.
- Preview, produk Draft/Arsip, URL kanal invalid, atau redirect yang ditolak tidak membuat event publik.

### 9.2 Agregasi

- `views = COUNT(product_views.id)`.
- `whatsapp_clicks = COUNT(purchase_clicks.id WHERE channel='whatsapp')`.
- `shopee_clicks = COUNT(purchase_clicks.id WHERE channel='shopee')`.
- `interactions = views + whatsapp_clicks + shopee_clicks`.
- Grafik komposisi memakai pembagi jumlah semua event. Jika total event 0, persentase masing-masing 0% (hindari division by zero).
- Top products diurutkan berdasarkan `interactions` pada rentang all-time.
- Operator query wajib dibatasi `business_group_id` akun login pada seluruh metrik dan daftar produk.
- Super Admin tidak diberi filter periode pada versi ini.

## 10. Preview dan QR

### Preview

- Tidak menyimpan produk atau status.
- Tidak mencatat `product_views`.
- Hanya bisa dilihat oleh Operator pemilik kelompok atau Super Admin.
- Gunakan template detail yang sama/sebagian besar sama agar preview mendekati tampilan publik.
- Data kosong harus tetap ditampilkan dengan perilaku opsional yang benar; jangan membuat deskripsi palsu.

### QR

- URL berasal dari konfigurasi base URL aplikasi + `/produk/{slug}`.
- Slug dibuat unik saat create dan immutable.
- QR hanya dikeluarkan untuk status Aktif.
- Format unduh minimal PNG.
- Ketika produk diubah menjadi Draft/Arsip, QR yang sudah dicetak tetap menunjuk URL yang sama tetapi request publik menghasilkan 404. Jika diaktifkan kembali, URL itu dapat berfungsi kembali.

## 11. Backup database

- Endpoint hanya untuk Super Admin terautentikasi dan aktif.
- Buat snapshot SQL menggunakan mekanisme yang aman dan sesuai environment (misalnya binary dump yang tersedia atau library terpelihara).
- Jangan menggabungkan input pengguna ke perintah shell.
- Simpan hasil sementara di storage privat/temp, bukan `public/` atau web root.
- Kirim sebagai attachment download dan hapus file sementara setelah pengiriman bila mekanisme mendukung.
- Jangan memasukkan file backup ke Git atau log.
- Pastikan proses gagal dengan pesan jelas bila tool backup/izin database tidak tersedia.
- Backup mengandung hash password; perlakukan sama sensitifnya dengan data autentikasi.

## 12. Keamanan baseline

- Regenerasi session saat login; invalidasi session saat logout.
- Middleware memeriksa `is_active` pada tiap request admin.
- Rate limit login.
- CSRF protection untuk form/session actions.
- Gunakan Eloquent/query parameter untuk mencegah SQL injection.
- Render data user melalui escaping default Blade; jangan memakai raw HTML tanpa sanitasi.
- Validasi upload dengan MIME/content, ukuran, serta nama file acak.
- Policy untuk seluruh operasi baca/tulis produk lintas kelompok.
- Validasi ulang URL eksternal dan status produk pada endpoint redirect.
- Jangan mengekspos kolom sensitif users atau hash password pada response/view.

## 13. Deployment dan environment

- Gunakan `.env` untuk kredensial dan konfigurasi; jangan commit `.env`.
- Periksa `APP_URL` karena QR Code harus mengandung domain yang benar.
- Pastikan `storage:link` atau mekanisme file publik sudah benar untuk foto produk.
- Pastikan ekstensi/driver gambar (GD/Imagick atau dependency terkait) tersedia.
- Pastikan mekanisme backup kompatibel dengan hosting/server target.
- Jalankan migration/seed sesuai status lingkungan; jangan reset database yang berisi data.

## 14. Hal yang tidak boleh diasumsikan

- Versi Laravel/PHP tertentu.
- Tailwind dan Bootstrap harus dipakai bersamaan.
- Aplikasi membutuhkan REST API atau SPA.
- WhatsApp/Shopee memerlukan API credentials.
- Statistik menggambarkan pengunjung unik atau transaksi.
- Operator boleh mengganti kelompok produk.
- Produk dapat dihapus permanen.
- Deskripsi, kontak, dan alamat produsen wajib tersedia.
- Pengguna dapat mendaftar sendiri atau reset password melalui email.


---

<!-- Source file: docs/IMPLEMENTATION_PLAN.md -->

# Implementation Plan untuk Agen AI
## Platform Katalog Digital Produk Lokal Terintegrasi

Tujuan rencana ini adalah mengerjakan sistem secara bertahap tanpa merusak model, migration, dan kode yang mungkin sudah dibuat.

## Fase 0 - Audit dan baseline repository

**Wajib sebelum coding.**

- Identifikasi versi Laravel/PHP dari file proyek.
- Periksa models, migrations, database schema, routes, controllers, middleware, policies, requests, views, frontend assets, tests.
- Periksa migration status dan apakah sudah ada data.
- Cocokkan implementasi dengan `TECHNICAL_SPEC.md`.
- Buat daftar gap: existing / partial / missing / conflict.

**Output:** laporan audit dan urutan perubahan yang aman. Tidak boleh menjalankan perubahan destruktif pada fase ini.

## Fase 1 - Fondasi data dan autentikasi

Cakupan:
- Pastikan model `User` dengan role dan `business_group_id` tersedia.
- Login/logout sesi.
- Password hashing.
- Middleware status akun aktif.
- Middleware/Policy untuk role.
- Relasi BusinessGroup/User.
- Provisioning Super Admin melalui cara aman, tidak dengan password hardcoded di repository.

**Acceptance gate:** login valid/gagal, akun nonaktif ditolak pada request berikutnya, logout mengakhiri sesi, operator tanpa kelompok ditolak, Super Admin boleh tanpa kelompok, route admin terlindungi.

## Fase 2 - Kategori dan kelompok usaha

Cakupan:
- Model dan relasi Category/BusinessGroup.
- Seed kategori awal secara idempotent.
- CRUD kategori untuk Super Admin.
- Penonaktifan kategori hanya jika tidak direferensikan produk dalam status apa pun.
- Pengelolaan informasi kelompok usaha.

**Acceptance gate:** kategori dapat ditambah/ubah; kategori terpakai ditolak untuk dinonaktifkan; kelompok dapat dihubungkan ke operator dan produk.

## Fase 3 - Manajemen produk dan lifecycle

Cakupan:
- Pastikan skema products dan relasi cocok.
- Operator CRUD hanya pada kelompoknya.
- Super Admin CRUD lintas kelompok.
- Form Request sesuai status.
- Slug unik dan immutable setelah create.
- `created_by` immutable.
- Upload image JPEG/JPG/PNG/WEBP maksimum 5 MB, MIME check, resize/compress.
- Status Draft/Aktif/Arsip dan fitur featured.
- Arsip, bukan hard delete.

**Acceptance gate:** Draft boleh tanpa foto/kanal; Aktif memerlukan foto + satu kanal valid; Arsip tidak tampil; operator tidak dapat mengubah group_id; Super Admin dapat memilih kelompok; produk tidak dapat dihapus permanen.

## Fase 4 - Katalog publik dan detail

Cakupan:
- Halaman katalog tanpa login.
- Pencarian hanya berdasarkan nama.
- Filter kategori dan pengurutan.
- Kartu produk.
- Detail aktif, data produsen opsional, deskripsi opsional.
- Harga nol sebagai Gratis.
- Semua query publik hanya mengambil status Aktif.

**Acceptance gate:** produk Draft/Arsip tidak tampil pada list/detail; pencarian/filter/sort hanya memproses produk Aktif; deskripsi null tidak membuat placeholder palsu.

## Fase 5 - Kanal pembelian dan tracking klik

Cakupan:
- `PurchaseChannelStrategy` untuk WhatsApp dan Shopee.
- Normalisasi nomor Indonesia.
- Validasi URL HTTPS + exact-host allowlist.
- Redirect server-side dengan validasi ulang.
- `purchase_clicks` ditulis hanya setelah semua validasi lulus.

**Acceptance gate:** format pesan benar dan encoded satu kali; Rp0 ditulis Gratis; link Shopee valid diterima; host lain/skema HTTP/kanal tidak dikenal ditolak; produk nonaktif menghasilkan 404; klik invalid tidak tersimpan.

## Fase 6 - Preview dan QR Code

Cakupan:
- Preview form yang tidak menyimpan, menerbitkan, atau menambah view.
- Generate/download QR untuk produk Aktif saja.
- Policy pemilik kelompok/Super Admin.

**Acceptance gate:** preview tidak mengubah status atau statistik; Draft/Arsip tidak punya aksi QR; slug lama tetap berlaku setelah nama diubah.

## Fase 7 - Event view, dashboard, dan monitoring

Cakupan:
- `product_views` pada setiap pemuatan detail publik Aktif yang berhasil.
- Dashboard Operator scope satu group.
- Dashboard Super Admin lintas group.
- Total view, WA clicks, Shopee clicks, total interaksi, komposisi, top products.
- Periode all-time tanpa date filter.

**Acceptance gate:** refresh menambah event; preview/404 tidak; metrik kelompok benar; total interaksi dan persentase sesuai perhitungan; tidak ada filter tanggal.

## Fase 8 - Backup dan hardening

Cakupan:
- Backup SQL on-demand.
- Akses Super Admin saja.
- Temp path privat dan cleanup.
- Uji keamanan role/CSRF/session/upload/redirect.
- Uji mobile dan performance.

**Acceptance gate:** Operator ditolak; file SQL terkini dapat diunduh Super Admin; file tidak dapat diakses publik; hash password tidak tampil di UI/log; halaman utama memenuhi target sekitar 3 detik pada lingkungan uji yang ditentukan.

## Fase 9 - Regression dan handover

- Jalankan seluruh test relevan.
- Periksa migration status dan data compatibility.
- Jalankan build frontend bila relevan.
- Periksa browser dan ukuran layar.
- Periksa `.env.example`, konfigurasi storage, APP_URL, dan instruksi deployment.
- Perbarui dokumentasi implementasi jika perilaku final berbeda dari spesifikasi.
- Laporkan apa yang belum dikerjakan dan apa yang benar-benar sudah diuji.

## Aturan migrasi untuk repository yang sedang berjalan

1. Jangan ubah migration lama yang sudah dijalankan di lingkungan yang menyimpan data.
2. Bila perlu kolom/indeks/relasi baru, buat migration tambahan.
3. Bila perlu mengubah status lama (`Draft`, `Aktif`, `Arsip`) menjadi key lower-case, buat migration dengan mapping eksplisit dan verifikasi jumlah record sebelum/sesudah.
4. Backup database sebelum perubahan skema/data penting.
5. Jangan jalankan `migrate:fresh`/`db:wipe` tanpa instruksi pemilik proyek.
6. Jalankan test pada data uji, bukan database produksi.

## Kriteria penyelesaian proyek

- Semua FR pada `SRS.md` terimplementasi atau status pengecualiannya disetujui.
- Semua aturan BR ditegakkan pada backend, bukan hanya UI.
- Policy dan test mencegah akses lintas kelompok.
- Test plan dieksekusi dan hasil dicatat.
- Tidak ada fitur e-commerce yang termasuk non-goal.
- Dokumentasi setup/deployment dapat diikuti pengelola lain.


---

<!-- Source file: docs/TEST_PLAN.md -->

# Test Plan dan Acceptance Tests
## Platform Katalog Digital Produk Lokal Terintegrasi

**Catatan status:** Tabel pengujian pada SRS v1.4 tidak menunjukkan hasil pass/fail aktual. Semua kasus di bawah harus dianggap **Not Run / Pending** sampai agen menjalankannya dan melaporkan bukti aktual.

## 1. Test case dari SRS v1.4

| ID | Skenario | Hasil yang diharapkan |
|---|---|---|
| TC-01 | Melihat katalog | Produk Aktif tampil; Draft/Arsip tidak tampil |
| TC-02 | Mencari nama produk | Produk yang sesuai kata kunci tampil |
| TC-03 | Filter dan urut produk | Hasil kategori sesuai dan urutan harga benar |
| TC-04 | Melihat detail | Informasi detail produk Aktif tampil |
| TC-05 | Klik WhatsApp | WhatsApp terbuka dengan pesan otomatis yang benar |
| TC-06 | Klik Shopee | URL Shopee valid terbuka dan satu klik tercatat |
| TC-07 | Login berhasil | Dashboard sesuai role tampil |
| TC-08 | Menambah produk valid | Produk tersimpan |
| TC-09 | Harga negatif | Ditolak; data tidak tersimpan/berubah |
| TC-10 | Menyimpan Draft | Draft tidak muncul pada katalog publik |
| TC-11 | Preview produk | Data form tampil; status dan view publik tidak berubah |
| TC-12 | Menandai produk unggulan | Produk Aktif featured tampil di area unggulan |
| TC-13 | Generate QR | QR mengarah ke URL slug tetap; Draft/Arsip tidak punya aksi QR |
| TC-14 | Statistik view | Detail Aktif menambah satu event view |
| TC-15 | Statistik klik kanal | Klik valid menambah satu event dengan channel lowercase |
| TC-16 | Tambah kategori | Kategori tersimpan |
| TC-17 | Nonaktifkan operator | Login baru ditolak dan sesi lama tidak bisa melanjutkan request admin |
| TC-18 | Tambah kelompok usaha | Data kelompok tersimpan |
| TC-19 | Monitoring program | Statistik keseluruhan tampil |
| TC-20 | Pencarian tanpa hasil | Pesan `Produk tidak ditemukan` tampil |
| TC-21 | Shopee kosong/invalid pada publik | Tombol tidak tampil; redirect ditolak tanpa event klik |
| TC-22 | Validasi URL Shopee invalid | HTTP/non-allowlist ditolak dan tidak disimpan/digunakan |
| TC-23a | File foto lebih dari 5 MB | Upload ditolak dan pesan error tampil |
| TC-23b | File foto <= 5 MB | Foto diproses resize/kompres lalu tersimpan |
| TC-24 | Akses admin tanpa login | Dialihkan ke login atau 401/403 sesuai route |
| TC-25 | Login salah | Pesan kesalahan tampil; sesi admin tidak dibuat |
| TC-26 | Produk Arsip | Tidak tampil publik; detail dan redirect 404 |
| TC-27 | Statistik Operator | Angka hanya berasal dari kelompok Operator |
| TC-28 | Tambah Operator | Operator tersimpan dan dapat login |
| TC-29 | Super Admin mengelola produk lintas kelompok | Produk lintas kelompok dapat dibuat/diubah/diarsipkan; histori tetap ada |
| TC-30 | Backup data | File SQL memuat data terbaru |
| TC-31 | Usability | Alur utama ringkas; tombol jelas; pesan error mudah dipahami |
| TC-32 | Performance | Halaman utama sekitar <= 3 detik pada koneksi normal sesuai kondisi uji |
| TC-33 | Compatibility | Fungsi berjalan di Chrome, Edge, Firefox |
| TC-34 | Operator mengakses fungsi Super Admin | Akses ditolak |
| TC-35 | Mobile responsiveness | Teks terbaca, tombol nyaman, form tidak overflow |
| TC-36 | Operator A mengedit produk kelompok B | Akses 403/404; data tidak berubah |
| TC-37 | Menonaktifkan kategori | Kategori tidak dipakai dapat dinonaktifkan; kategori yang masih dipakai ditolak |
| TC-38 | Operator mengakses backup | 403/404; SQL tidak bocor |
| TC-39 | Shopee short-link resmi | Host short-link allowlist lolos validasi |
| TC-40 | Simpan Draft tanpa foto/kanal | Draft tersimpan dan tidak dapat diakses publik |
| TC-41 | Publikasi Aktif tanpa foto atau kanal | Ditolak; field yang perlu diperbaiki ditunjukkan |
| TC-42 | Produk Aktif ditandai unggulan | Produk muncul di bagian unggulan |
| TC-43 | Detail/redirect Draft atau Arsip | 404; tidak ada event view/klik |
| TC-44 | Ganti nama setelah QR dicetak | Slug/URL tidak berubah; QR lama tetap mengarah ke produk yang sama |
| TC-45 | Normalisasi WhatsApp | 08/+62/62 valid menjadi 628...; bentuk tidak valid ditolak |
| TC-46 | Redirect WhatsApp | URL wa.me valid, pesan benar, satu klik tercatat |
| TC-47 | File palsu dengan ekstensi gambar | Ditolak berdasarkan MIME/konten |
| TC-48 | Operator melihat statistik kelompok lain | Endpoint/data kelompok lain ditolak |
| TC-49 | Akun Operator dinonaktifkan saat login | Request berikutnya ditolak dan login ulang gagal |
| TC-50A | Buat Operator tanpa `business_group_id` | Ditolak |
| TC-50B | Akun Super Admin tanpa `business_group_id` | Diperbolehkan |
| TC-51 | Kategori masih direferensikan produk Draft/Aktif/Arsip | Penonaktifan ditolak sampai semua referensi dipindahkan |
| TC-52 | Refresh detail produk Aktif dua kali | Dua event view tercatat; bukan pengunjung unik |
| TC-53 | Produk dengan harga Rp0 | Produk tersimpan dan harga tampil `Gratis` |
| TC-54 | Komposisi interaksi: view=10, WA=3, Shopee=2 | Total=15; proporsi 66,7%, 20%, 13,3% |
| TC-55 | Draft dengan `featured=true` | Draft tidak tampil di katalog/unggulan; tampil hanya setelah Aktif |
| TC-56 | Pesan WhatsApp harga nol | Pesan berisi `Harga: Gratis`, bukan `Rp0` |
| TC-57 | Periode statistik | Semua angka memakai all-time; tidak ada filter periode |
| TC-58 | Detail produk dengan deskripsi null | Nama/harga/kategori/produsen tetap tampil; tidak ada deskripsi palsu |
| TC-59 | Super Admin preview dan QR lintas kelompok | Preview tidak memublikasikan; QR memakai slug tetap; akses sesuai role |

**Perbaikan TC-50:** Sumber v1.4 mencampur validasi operator wajib punya kelompok dan Super Admin boleh tanpa kelompok dalam satu skenario. Kasus tersebut dipisah menjadi TC-50A dan TC-50B.

## 2. Test case Strategy Pattern dari SRS v1.4

| ID | Skenario | Hasil yang diharapkan |
|---|---|---|
| DP-TC-01 | Membentuk URL WhatsApp | URL wa.me valid; pesan memuat nama/harga dan encoding benar |
| DP-TC-02 | Tautan Shopee valid | HTTPS + host allowlist diterima dan diarahkan |
| DP-TC-03 | Tautan Shopee kosong | Service menolak; tidak ada redirect atau event klik |
| DP-TC-04 | Kanal tidak dikenal | Ditolak; tidak ada redirect atau event klik |
| DP-TC-05 | Host tidak diizinkan/skema HTTP | Ditolak |
| DP-TC-06 | Pencatatan klik | Satu row purchase_clicks dengan produk, channel lowercase, clicked_at benar |
| DP-TC-07 | Produk nonaktif | 404; tidak ada redirect dan klik baru |
| DP-TC-08 | Short-link Shopee allowlist | URL diterima dan diarahkan |
| DP-TC-09 | Normalisasi WhatsApp | Nomor valid dinormalisasi; nomor tidak valid ditolak tanpa klik |

## 3. Pengujian tambahan hasil perapian

Kasus berikut ditambahkan untuk menutup celah yang belum diuji secara eksplisit pada SRS v1.4.

| ID | Skenario | Hasil yang diharapkan |
|---|---|---|
| TC-60 | Operator memalsukan `business_group_id` saat create/update | Field diabaikan/ditolak; produk tetap terikat ke kelompok akun |
| TC-61 | URL Shopee mencoba userinfo, domain mirip, port/skema tidak sah | Validasi gagal; tidak ada redirect/klik |
| TC-62 | Memanggil redirect dengan channel tidak dikenal | 404/ditolak; tidak ada event klik |
| TC-63 | Membuka preview produk | Tidak ada `product_views` baru dan status produk tidak berubah |
| TC-64 | Akses request admin dengan akun nonaktif | Ditolak pada request berikutnya walaupun session sebelumnya valid |
| TC-65 | Memeriksa password pada database | Hanya hash yang tersimpan; password tidak muncul di response/log |
| TC-66 | Mencoba mengakses file backup dari web root | File tidak dapat diakses publik |
| TC-67 | Memastikan arsip mempertahankan histori | ProductView/PurchaseClick tetap ada setelah produk diarsipkan |
| TC-68 | Field WhatsApp/Shopee invalid pada Draft | Penyimpanan ditolak bila field diisi tetapi formatnya invalid |
| TC-69 | Logout lalu membuka route admin lama | Session tidak berlaku; pengguna harus login lagi |
| TC-70 | Kegagalan validasi redirect kanal | Tidak ada event klik yang tersimpan |

## 4. Definisi status pengujian

Gunakan salah satu status berikut:

- `Not Run` - belum dijalankan.
- `Pass` - dijalankan dan output sesuai ekspektasi.
- `Fail` - dijalankan dan output berbeda.
- `Blocked` - tidak dapat dijalankan karena dependency/environment.

Untuk setiap test yang dijalankan, catat tanggal, command/alat, data uji, output aktual, dan bukti/log yang aman. Jangan mengubah status menjadi Pass hanya karena kode terlihat benar.


---

<!-- Source file: docs/DECISION_LOG.md -->

# Decision Log, Koreksi, dan Batas Asumsi
## Platform Katalog Digital Produk Lokal Terintegrasi

Dokumen ini membedakan persyaratan yang berasal dari SRS v1.4, koreksi konsistensi, dan keputusan teknis yang direkomendasikan untuk membantu agen AI bekerja.

## 1. Koreksi eksplisit terhadap SRS v1.4

| ID | Temuan pada sumber | Koreksi/keputusan v2.0 | Alasan |
|---|---|---|---|
| D-01 | Bab OOP memberi contoh kelas turunan `Operator` dan `SuperAdmin`, tetapi catatan implementasi menyebut Eloquent User + middleware/Policy. | Implementasi memakai satu model `User` dengan field `role`; otorisasi memakai middleware dan Policy. | Konsisten dengan skema users dan pola Laravel; menghindari dua model autentikasi yang bertentangan. |
| D-02 | Nilai status database ditulis `Draft`, `Aktif`, `Arsip`, sementara contoh kode membandingkan string secara persis. | Nilai internal distandarkan menjadi `draft`, `active`, `archived`; UI tetap menampilkan Draft, Aktif, Arsip. | Menghindari mismatch case dan memisahkan identifier dari label UI. Perlu mapping migration jika nilai lama sudah tersimpan. |
| D-03 | Teknologi UI ditulis `Tailwind CSS/Bootstrap`, sehingga tampak seperti dua opsi sekaligus. | Pertahankan framework yang sudah ada di repository. Pada proyek baru, pilih satu saja. | Mencegah dua design system dimuat tanpa kebutuhan. |
| D-04 | Kategori/status/owner disebut di sejumlah bagian, tetapi perilaku otorisasi berbasis kelompok tidak cukup dijelaskan pada level controller. | Semua pembacaan/perubahan produk dilindungi Policy; `business_group_id` Operator ditetapkan server-side. | UI hiding tidak cukup sebagai keamanan. |
| D-05 | TC-50 menggabungkan dua kondisi berbeda. | Dipisah menjadi TC-50A (Operator tanpa group ditolak) dan TC-50B (Super Admin tanpa group diperbolehkan). | Memastikan test tidak ambigu. |
| D-06 | Tabel status test case di PDF kosong. | Seluruh test dianggap Not Run sampai eksekusi nyata. | Spesifikasi bukan laporan pengujian aktual. |
| D-07 | Teks mengatakan backup SQL dapat diunduh, tetapi tidak mendefinisikan lokasi penyimpanan dan cleanup. | Backup harus dibuat di storage privat/temp, tidak pada web root, dan file sementara dibersihkan setelah pengiriman bila memungkinkan. | File mengandung hash password dan data sensitif. |
| D-08 | Logout muncul sebagai contoh konsep OOP, tetapi tidak menjadi FR tersendiri. | Tambah FR-22 sebagai kebutuhan turunan minimal untuk mengakhiri sesi administrasi. | Alur autentikasi sesi perlu memiliki akhir yang eksplisit. |

## 2. Keputusan implementasi yang direkomendasikan

Keputusan ini melengkapi detail yang belum ditentukan oleh sumber. Agen harus menggunakannya sebagai default teknis kecuali repository yang ada memerlukan adaptasi yang aman.

| ID | Keputusan | Status |
|---|---|---|
| D-09 | Arsitektur default adalah Laravel monolith; gunakan pola MVC/Blade yang sudah ada. Jangan membangun SPA/API tanpa kebutuhan. | Rekomendasi implementasi |
| D-10 | Password menggunakan hashing Laravel; login menggunakan session; regenerasi session saat login dan invalidate saat logout. | Rekomendasi keamanan |
| D-11 | `created_by` diisi otomatis dari user login dan immutable setelah create. | Ditetapkan langsung oleh sumber |
| D-12 | Foreign key histori tidak cascade delete; gunakan RESTRICT/NO ACTION. | Rekomendasi integritas data |
| D-13 | Validasi URL Shopee menggunakan parser URL dan host exact-match, bukan pencarian substring. | Penegasan teknis BR-06 |
| D-14 | Validasi WA menerima input 08, 62, +62; simpan 628... sesuai pola sumber. | Ditetapkan langsung oleh sumber |
| D-15 | Statistik adalah event count all-time; setiap page load detail menambah view, refresh juga menambah. | Ditetapkan langsung oleh sumber |
| D-16 | Preview harus private/authorized dan tidak mencatat view publik. | Ditetapkan langsung oleh sumber |
| D-17 | Produk diarsipkan; tidak ada hard delete di UI. | Ditetapkan langsung oleh sumber |
| D-18 | URL QR memakai slug immutable; domain menggunakan konfigurasi base URL aplikasi, bukan hardcoded domain contoh. | Penegasan teknis dari sumber |

## 3. Hal yang belum ditetapkan sumber

Agen tidak boleh menyajikan nilai di bawah sebagai keputusan produk yang sudah disetujui. Untuk pengerjaan awal, gunakan default teknis yang dicatat sebagai asumsi dan mudah diubah.

| Topik | Yang belum ditentukan | Default implementasi sementara |
|---|---|---|
| Versi Laravel/PHP | Tidak tertulis di SRS v1.4 | Ikuti versi repository (`composer.json`/lockfile) |
| Frontend | Tailwind/Bootstrap ditulis alternatif | Ikuti framework yang sudah dipakai; proyek baru pilih satu |
| Render UI | Blade/Livewire/Inertia/SPA tidak ditentukan | Ikuti pola repository; bila baru, Laravel Blade sudah cukup |
| Akun awal Super Admin | Metode provisioning tidak ditentukan | Seeder/command aman dari environment; jangan hardcode password |
| Password reset | Alur lupa password/email tidak dibahas | Tidak termasuk scope sampai disetujui |
| Akun Operator | Cara menetapkan password awal tidak dijelaskan | Admin membuat akun dengan password awal sementara melalui alur aman; perubahan/reset lanjutan memerlukan keputusan |
| Ukuran hasil gambar | Resolusi maksimum dan kualitas kompresi tidak ditentukan | Pilih batas konservatif dan dokumentasikan; jangan mengubah file asli bila tidak perlu |
| Pagination katalog | Jumlah item per halaman tidak ditentukan | Gunakan pagination server-side dengan jumlah default kecil yang dapat dikonfigurasi |
| Jumlah produk unggulan/top products | Maksimum item tidak ditentukan | Pilih jumlah UI yang wajar; jangan mengubah metrik/ranking |
| Tie-break ranking | Cara memecahkan interaksi seri tidak ditentukan | Gunakan tie-break nama produk atau ID konsisten dan dokumentasikan |
| Backup retention | Retensi backup tidak ditentukan | Backup on-demand sementara, bukan arsip publik permanen |
| Perf test baseline | Bandwidth/perangkat/kondisi normal tidak didefinisikan | Catat environment pengujian saat mengukur target <=3 detik |
| URL Shopee short link | Host di allowlist sudah jelas; target akhir redirect tidak dikontrol sistem | Perlakukan short-link resmi sebagai URL eksternal tepercaya sesuai allowlist; jangan klaim menjamin tujuan akhir |
| Pembatasan event bot | Tidak ditentukan | Jangan mengklaim visitor unik; jangan menerapkan deduplikasi tersembunyi tanpa keputusan |

## 4. Catatan integritas dan kompatibilitas data

1. Sumber menetapkan `price DECIMAL(12,2)`. Pertahankan presisi tersebut kecuali pemilik proyek menyetujui harga hanya bilangan bulat. Format tampilan wajib konsisten dan tidak boleh diam-diam membulatkan nilai pecahan.
2. Sumber menetapkan `created_by NOT NULL`, `products.category_id NOT NULL`, dan `products.business_group_id NOT NULL`. Jangan menjadikannya nullable tanpa keputusan baru.
3. Sumber menetapkan `users.business_group_id` wajib untuk Operator tetapi boleh null untuk Super Admin. Ini memerlukan validasi kondisional di Laravel; jangan mengandalkan FK saja.
4. Sumber menetapkan `image`, `whatsapp_number`, dan `shopee_url` dapat null, dengan kewajiban tambahan ketika produk Aktif.
5. Sumber menetapkan kategori yang masih direferensikan produk mana pun tidak boleh dinonaktifkan, termasuk jika referensi berasal dari Draft atau Arsip.
6. Jika database yang sudah berjalan menyimpan status berhuruf kapital, lakukan data migration teruji sebelum mengganti constraint enum. Jangan ubah migration yang sudah dieksekusi.

## 5. Rujukan ke halaman dokumen sumber

- Halaman 3-5: latar belakang, tujuan, ruang lingkup, batasan, istilah.
- Halaman 6-7: deskripsi umum, role, lingkungan operasi, asumsi.
- Halaman 8-13: FR-01 sampai FR-21.
- Halaman 14-16: NFR-01 sampai NFR-08.
- Halaman 17-24: use case dan alur.
- Halaman 26-30: user story dan acceptance criteria.
- Halaman 31-32: BR-01 sampai BR-19.
- Halaman 33-37: entitas, ERD, data dictionary.
- Halaman 38-39: arsitektur ringkas dan prioritas.
- Halaman 40-44: activity/class/object diagrams.
- Halaman 45-47: contoh OOP dan catatan implementasi Laravel.
- Halaman 48-50: traceability matrix.
- Halaman 51-54: mockup UI.
- Halaman 55-59: TC-01 sampai TC-59.
- Halaman 60-66: Strategy Pattern dan contoh kode kanal pembelian.
- Halaman 67-69: kesimpulan, contoh QR/WhatsApp/Shopee, riwayat perubahan.

**Catatan provenance:** Dokumen v2.0 adalah hasil restrukturisasi dan perapian spesifikasi yang diberikan pengguna. Ini bukan hasil audit source code aplikasi dan tidak menyatakan fitur apa pun sudah diimplementasikan.

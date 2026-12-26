# HASIL PENGUJIAN (QA) — Platform Katalog Digital Produk Lokal

| Item | Keterangan |
|---|---|
| Proyek | `katalog-produk-lokal` (Laravel 13.32.0) |
| Baseline commit | `84670e0` — "Baseline commit sebelum pengujian QA (BAB XVI)" |
| Tanggal eksekusi | 12 Oktober 2026 |
| Lingkup | Seluruh test case pada `Agent_Ready_Specification_v2.0.md` §1 (TC-01…TC-70), §2 (DP-TC-01…DP-TC-09), white-box WB-01…WB-23, dan NFR-01…NFR-08 |
| Metode | Black-box (HTTP/feature test), white-box (basis path), uji non-fungsional terotomatisasi, dan penandaan eksplisit untuk butir yang wajib uji manual |
| Basis pengujian | `Agent_Ready_Specification_v2.0.md` (SRS v2.0 hasil perapian) |
| Berkas yang diubah | Hanya `tests/**` dan dokumen ini. **Tidak ada perubahan pada kode aplikasi** (`app/`, `routes/`, `resources/`, `database/`, `config/`) |
| Hasil akhir | **124 passed, 7 skipped, 0 failed (638 assertions)** |

---

## 1. Ringkasan Eksekutif

1. Seluruh rangkaian uji dijalankan dengan `php artisan test` pada database uji SQLite `:memory:` (lihat `phpunit.xml`), sehingga data pengembangan MySQL tidak tersentuh.
2. Hasil akhir: **124 test lulus, 7 test di-skip secara sengaja, 0 gagal, 638 assertion**, durasi 9,33–12,08 detik pada mesin uji.
3. Tujuh test yang di-skip berasal dari berkas Breeze bawaan yang memang di luar cakupan SRS:
   - `tests/Feature/ProfileTest.php` (5 test) — rute `/profile` tidak didaftarkan pada `routes/web.php`.
   - `tests/Feature/Auth/RegistrationTest.php` (2 test) — registrasi publik tidak disediakan (FR-17: akun operator dibuat Super Admin).
4. Seluruh test case fungsional TC-01…TC-70 berstatus **Pass**, kecuali **TC-33 (compatibility lintas browser)** yang ditandai **Perlu uji manual** karena membutuhkan browser nyata (Chrome/Edge/Firefox) dan tidak dapat diverifikasi oleh PHPUnit.
5. TC-31 (usability), TC-32 (performance), dan TC-35 (mobile responsiveness) diverifikasi secara terotomatisasi pada level markup/respons server. Penilaian subjektif kenyamanan tombol/teks pada perangkat nyata tetap **perlu uji manual** (dicatat pada §7).
6. Sepuluh test case tambahan hasil perapian (TC-61…TC-70) ditambahkan pada rangkaian uji dan seluruhnya **Pass**.
7. Tidak ditemukan kegagalan yang mengindikasikan bug pada kode aplikasi. Dua temuan bersifat *catatan lingkungan/metodologi*, bukan defect produk (lihat §7).
8. Pemeriksaan gaya kode pada direktori uji: `vendor/bin/pint --test tests` → **PASS (23 files)**.

---

## 2. Lingkungan Pengujian

| Komponen | Nilai |
|---|---|
| Sistem operasi | Windows (lingkungan kerja `win32`) |
| PHP | `PHP 8.4.0 (cli) (built: Nov 21 2024 08:18:43) (NTS Visual C++ 2019 x64)` — Herd Lite |
| Composer | `Composer version 2.9.7 2026-04-14 13:31:52` |
| Framework | `Laravel Framework 13.32.0` |
| Test runner | PHPUnit 12.5.x melalui `php artisan test` (Collision) |
| Database uji | SQLite `:memory:` (`phpunit.xml`: `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`) |
| Database pengembangan | MySQL — **tidak digunakan** selama pengujian |
| Ekstensi gambar | GD `bundled (2.1.0 compatible)`; `PNG Support: true`; `JPEG Support: false`; `WebP Support: false`; `AVIF Support: false` |
| Alat bantu | Laravel Pint 1.27 (`--test`), `git`, PowerShell |

Catatan: karena `JPEG Support` dan `WebP Support` bernilai `false` pada build PHP lokal, jalur kompresi GD untuk JPEG/WebP tidak dapat diverifikasi di mesin ini; lihat §7 butir T-02.

---

## 3. Metodologi dan Cakupan

### 3.1 Pendekatan

| Lapis | Teknik | Perkakas | Cakupan |
|---|---|---|---|
| Black-box fungsional | Feature test HTTP (request → response → efek database) | PHPUnit + `RefreshDatabase` | TC-01…TC-70 |
| White-box | Basis path pada `WhatsAppPurchaseStrategy`, `ShopeePurchaseStrategy`, `PurchaseChannelService`, guard produk, dan `PurchaseRedirectController` | PHPUnit unit/feature test | WB-01…WB-23, DP-TC-01…DP-TC-09 |
| Non-fungsional | Assertion markup, pengukuran waktu respons, pemeriksaan hash password, isolasi berkas backup | PHPUnit | NFR-01…NFR-08 |

### 3.2 Prinsip yang dipegang

1. **Tidak mengubah kode aplikasi.** Semua temuan yang memerlukan perbaikan produk dicatat pada §7, bukan diperbaiki di `app/`.
2. **Status hanya ditetapkan berdasarkan eksekusi nyata.** Status `Pass` diberikan setelah test dijalankan dan output sesuai ekspektasi, bukan karena kode "terlihat benar".
3. **Isolasi data.** `RefreshDatabase` + SQLite `:memory:` memastikan setiap test berdiri sendiri dan tidak mengotori database pengembangan.
4. **Data uji terpusat.** Semua data dibuat melalui trait `tests/Concerns/CreatesQaData.php` (`makeSuperAdmin()`, `makeOperator()`, `makeBusinessGroup()`, `makeCategory()`, `makeProduct()`, `makeView()`, `makeClick()`), sehingga skenario mudah dibaca dan konsisten.
5. **Bukti dapat direproduksi.** Setiap berkas uji menyebutkan ID kasus pada docblock kelas maupun docblock metode, sehingga pemetaan TC → test bersifat dua arah.

### 3.3 Konvensi berkas uji

- Docblock metode: `/** TC-xx | ringkasan ekspektasi */`.
- Docblock kelas memuat daftar `Pemetaan kasus: ...`.
- Assertion redirect memakai `route()` (bukan string URL) agar tahan terhadap perubahan rute.
- Validasi yang bergantung pada session diuji dalam satu alur `from(...)->followingRedirects()->post(...)`.

---

## 4. Inventaris Berkas Uji

| Berkas | Baris | Test | Fokus / pemetaan kasus | Status |
|---|---:|---:|---|---|
| `tests/Concerns/CreatesQaData.php` | 113 | — | Data uji terpusat (`makeSuperAdmin`, `makeOperator`, `makeBusinessGroup`, `makeCategory`, `makeProduct`, `makeView`, `makeClick`) | — |
| `tests/Feature/AdminAuthTest.php` | 223 | 10 | TC-07, TC-17, TC-24, TC-25, TC-28, TC-34, TC-38, TC-49, TC-50A/B, TC-64, TC-69 | PASS |
| `tests/Feature/AdminFeatureTest.php` | 441 | 16 | Kategori admin, QR, preview, backup, TC-30, TC-65, TC-66, TC-67 | PASS |
| `tests/Feature/BusinessGroupManagementTest.php` | 94 | 3 | TC-18 | PASS |
| `tests/Feature/CategoryManagementTest.php` | 118 | 3 | TC-16, TC-37, TC-51 | PASS |
| `tests/Feature/DashboardMonitoringTest.php` | 249 | 5 | TC-19, TC-27, TC-48, TC-54, TC-57 | PASS |
| `tests/Feature/ProductAccessTest.php` | 329 | 7 | TC-11, TC-13, TC-29, TC-36, TC-59, TC-60, TC-63 | PASS |
| `tests/Feature/ProductCrudTest.php` | 419 | 16 | TC-08, TC-09, TC-10, TC-12, TC-22, TC-23a, TC-23b, TC-39, TC-40, TC-41, TC-42, TC-44, TC-45, TC-47, TC-61, TC-68 | PASS |
| `tests/Feature/ProductStatusTest.php` | 218 | 8 | Pembeda status produk: filter Draft/Aktif/Arsip, aksi "Pulihkan ke Draft", kartu status dashboard, penjelasan status di form | PASS |
| `tests/Feature/PublicCatalogTest.php` | 264 | 14 | TC-01…TC-05, TC-14, TC-20, TC-26, TC-43, TC-52, TC-53 (detail + kartu katalog), TC-56, TC-58 | PASS |
| `tests/Feature/UploadLimitTest.php` | 89 | 3 | Penanganan batas unggah server: halaman 413, pesan `image.uploaded`, penjaga ukuran 5 MB di form | PASS |
| `tests/Feature/PublicPurchaseTest.php` | 196 | 7 | TC-06, TC-15, TC-21, TC-46, TC-55, TC-62, TC-70 | PASS |
| `tests/Feature/UsabilityPerformanceSmokeTest.php` | 153 | 3 | TC-31, TC-32, TC-35 | PASS |
| `tests/Feature/WhiteBoxProductGuardTest.php` | 248 | 11 | WB-01…WB-08, WB-21…WB-23 | PASS |
| `tests/Unit/WhiteBoxStrategyUnitTest.php` | 210 | 12 | WB-09…WB-20 (mendukung DP-TC-01…DP-TC-09) | PASS |
| `tests/Feature/ProfileTest.php` | 112 | 5 | Bawaan Breeze; rute `/profile` di luar SRS | SKIPPED |
| `tests/Feature/Auth/RegistrationTest.php` | 44 | 2 | Bawaan Breeze; registrasi publik di luar SRS (FR-17) | SKIPPED |
| `tests/Feature/Auth/` (5 berkas lain) | 280 | 16 | Bawaan Breeze: login, verifikasi email, reset/ubah password | PASS |
| `tests/Feature/ExampleTest.php`, `tests/Unit/ExampleTest.php` | 37 | 2 | Smoke test bawaan kerangka | PASS |
| **Total** | — | **143** | 136 pass + 7 skip | — |

Berkas uji baru yang dibuat pada rangkaian QA ini: `tests/Concerns/CreatesQaData.php` dan 11 berkas uji fungsional/white-box pada tabel di atas. `tests/Feature/AdminFeatureTest.php` sudah ada pada baseline dan diperluas (lihat §9.3).

---

## 5. Hasil Eksekusi Test Case

Legenda: `Pass` = dijalankan dan output sesuai ekspektasi · `Perlu uji manual` = tidak dapat diverifikasi PHPUnit (butuh browser/perangkat nyata) · `Skipped` = sengaja dilewati karena di luar cakupan SRS.

### 5.1 Test case fungsional (TC-01…TC-70)

| ID | Skenario | Bukti uji (berkas :: metode) | Status |
|---|---|---|---|
| TC-01 | Melihat katalog: hanya produk Aktif tampil | `PublicCatalogTest::test_t_c_01_katalog_hanya_menampilkan_produk_aktif` | Pass |
| TC-02 | Mencari produk dengan kata kunci | `PublicCatalogTest::test_t_c_02_pencarian_kata_kunci_menampilkan_produk_cocok` | Pass |
| TC-03 | Filter kategori + urut harga | `PublicCatalogTest::test_t_c_03_filter_kategori_dan_urut_harga_terendah` | Pass |
| TC-04 | Detail produk Aktif tampil lengkap | `PublicCatalogTest::test_t_c_04_detail_produk_lengkap` | Pass |
| TC-05 | Tombol WhatsApp pada detail | `PublicCatalogTest::test_t_c_05_tombol_whatsapp_tampil_dan_tertaut` | Pass |
| TC-06 | Klik Shopee: redirect + 1 klik tercatat | `PublicPurchaseTest::test_t_c_06_klik_shopee_redirect_dan_catat_klik` | Pass |
| TC-07 | Login berhasil → dashboard per role | `AdminAuthTest::test_tc07_operator_dapat_login_dan_melihat_dashboard` | Pass |
| TC-08 | Menambah produk valid | `ProductCrudTest::test_tc08_operator_dapat_menambah_produk` | Pass |
| TC-09 | Harga negatif ditolak, data tidak berubah | `ProductCrudTest::test_tc09_harga_negatif_ditolak_dan_data_tidak_berubah` | Pass |
| TC-10 | Draft tidak muncul di katalog publik | `ProductCrudTest::test_tc10_operator_mengubah_status_ke_draft_menyembunyikan_produk` | Pass |
| TC-11 | Preview: data form tampil, status & view tetap | `ProductAccessTest::test_tc11_preview_tidak_mengubah_status_dan_jumlah_view` | Pass |
| TC-12 | Menandai produk unggulan | `ProductCrudTest::test_tc12_operator_menandai_produk_unggulan` | Pass |
| TC-13 | QR hanya produk Aktif, mengarah ke slug tetap | `ProductAccessTest::test_tc13_qr_hanya_untuk_produk_aktif_dan_mengarah_ke_slug_tetap` | Pass |
| TC-14 | Detail Aktif menambah 1 event view | `PublicCatalogTest::test_t_c_14_view_bertambah_setiap_buka_detail` | Pass |
| TC-15 | Klik kanal → 1 event, channel lowercase | `PublicPurchaseTest::test_t_c_15_pencatatan_klik_channel_lowercase` | Pass |
| TC-16 | Tambah kategori (nama unik) | `CategoryManagementTest::test_tc16_super_admin_dapat_menambah_kategori_dan_nama_harus_unik` | Pass |
| TC-17 | Nonaktifkan operator: login & sesi lama ditolak | `AdminAuthTest::test_tc17_tc49_operator_nonaktif_tidak_dapat_mengakses_admin` | Pass |
| TC-18 | Tambah kelompok usaha | `BusinessGroupManagementTest::test_tc18_*` (3 test) | Pass |
| TC-19 | Monitoring program: statistik keseluruhan | `DashboardMonitoringTest::test_tc19_super_admin_melihat_statistik_keseluruhan` | Pass |
| TC-20 | Pencarian tanpa hasil | `PublicCatalogTest::test_t_c_20_kata_kunci_tidak_ada_menampilkan_kondisi_kosong` | Pass |
| TC-21 | Shopee kosong/invalid: tombol hilang, redirect ditolak | `PublicPurchaseTest::test_t_c_21_tombol_shopee_disembunyikan_dan_redirect_ditolak` | Pass |
| TC-22 | Validasi URL Shopee invalid | `ProductCrudTest::test_tc22_tautan_shopee_tidak_diizinkan_ditolak` | Pass |
| TC-23a | Foto > 5 MB ditolak | `ProductCrudTest::test_tc23a_upload_foto_lebih_dari_5mb_ditolak` | Pass |
| TC-23b | Foto ≤ 5 MB diproses & tersimpan | `ProductCrudTest::test_tc23b_upload_foto_dalam_batas_tersimpan` | Pass ¹ |
| TC-24 | Akses admin tanpa login | `AdminAuthTest::test_tc24_tamu_diarahkan_ke_login_untuk_halaman_admin` | Pass |
| TC-25 | Login salah ditolak, sesi admin tidak dibuat | `AdminAuthTest::test_tc25_login_dengan_password_salah_ditolak` | Pass |
| TC-26 | Produk Arsip: tidak tampil, detail/redirect 404 | `PublicCatalogTest::test_t_c_26_produk_arsip_tidak_tampil_dan_404` | Pass |
| TC-27 | Statistik Operator hanya kelompoknya | `DashboardMonitoringTest::test_tc27_statistik_operator_hanya_kelompok_sendiri` | Pass |
| TC-28 | Tambah Operator lalu dapat login | `AdminAuthTest::test_tc28_operator_baru_dapat_login_setelah_dibuat` | Pass |
| TC-29 | Super Admin kelola lintas kelompok, histori tetap | `ProductAccessTest::test_tc29_super_admin_kelola_produk_lintas_kelompok_dan_statistik_tetap` | Pass |
| TC-30 | Backup SQL memuat data terbaru | `AdminFeatureTest::test_tc30_backup_sql_memuat_data_terbaru` | Pass |
| TC-31 | Usability: alur ringkas, tombol & pesan error jelas | `UsabilityPerformanceSmokeTest::test_tc31_alur_utama_ringkas_tombol_jelas_dan_pesan_error_mudah_dipahami` | Pass ² |
| TC-32 | Halaman utama ≤ 3 detik | `UsabilityPerformanceSmokeTest::test_tc32_respons_server_di_bawah_tiga_detik` | Pass ² |
| TC-33 | Kompatibilitas Chrome/Edge/Firefox | — (tidak dapat diotomatiskan) | **Perlu uji manual** |
| TC-34 | Operator mengakses fungsi Super Admin | `AdminAuthTest::test_tc34_operator_tidak_dapat_mengakses_modul_super_admin` | Pass |
| TC-35 | Mobile responsiveness | `UsabilityPerformanceSmokeTest::test_tc35_markup_mendukung_tampilan_mobile` | Pass ² |
| TC-36 | Operator A mengedit produk kelompok B | `ProductAccessTest::test_tc36_operator_tidak_dapat_mengedit_produk_kelompok_lain` | Pass |
| TC-37 | Nonaktifkan kategori (terpakai vs tidak terpakai) | `CategoryManagementTest::test_tc37_kategori_tanpa_produk_boleh_dinonaktifkan_dan_hilang_dari_form` | Pass |
| TC-38 | Operator mengakses backup | `AdminAuthTest::test_tc38_operator_tidak_dapat_mengunduh_backup` | Pass |
| TC-39 | Shopee short-link resmi lolos allowlist | `ProductCrudTest::test_tc39_tautan_shopee_short_link_valid_diterima` | Pass |
| TC-40 | Draft tanpa foto/kanal tersimpan & tidak publik | `ProductCrudTest::test_tc40_draft_dengan_data_belum_lengkap_tersimpan_dan_tidak_publik` | Pass |
| TC-41 | Publikasi Aktif tanpa foto/kanal ditolak | `ProductCrudTest::test_tc41_publikasi_aktif_tanpa_foto_atau_kanal_ditolak` | Pass |
| TC-42 | Produk Aktif unggulan muncul di bagian unggulan | `ProductCrudTest::test_tc42_super_admin_menandai_produk_aktif_sebagai_unggulan` | Pass |
| TC-43 | Detail/redirect Draft & Arsip → 404 tanpa event | `PublicCatalogTest::test_t_c_43_draft_arsip_404_tanpa_log` | Pass |
| TC-44 | Ganti nama tidak mengubah slug/QR | `ProductCrudTest::test_tc44_ubah_nama_produk_tidak_mengubah_slug` | Pass |
| TC-45 | Normalisasi WhatsApp 08/+62/62 | `ProductCrudTest::test_tc45_normalisasi_dan_validasi_nomor_whatsapp` | Pass |
| TC-46 | Redirect WhatsApp: URL, pesan, 1 klik | `PublicPurchaseTest::test_t_c_46_redirect_whatsapp_ternormalisasi_dan_catat_klik` | Pass |
| TC-47 | File palsu berekstensi gambar ditolak | `ProductCrudTest::test_tc47_upload_dengan_mime_tidak_diizinkan_ditolak` | Pass |
| TC-48 | Operator melihat statistik kelompok lain | `DashboardMonitoringTest::test_tc48_operator_tidak_melihat_data_kelompok_lain` | Pass |
| TC-49 | Akun nonaktif saat login: request & login ulang ditolak | `AdminAuthTest::test_tc17_tc49_operator_nonaktif_tidak_dapat_mengakses_admin` | Pass |
| TC-50A | Operator tanpa `business_group_id` ditolak | `AdminAuthTest::test_tc50_operator_wajib_punya_kelompok_usaha_tetapi_super_admin_boleh_tanpa` | Pass |
| TC-50B | Super Admin tanpa `business_group_id` diperbolehkan | `AdminAuthTest::test_tc50_operator_wajib_punya_kelompok_usaha_tetapi_super_admin_boleh_tanpa` | Pass |
| TC-51 | Kategori terpakai tidak dapat dinonaktifkan | `CategoryManagementTest::test_tc51_kategori_terpakai_ditolak_sampai_rujukan_dipindahkan` | Pass |
| TC-52 | Refresh 2× → 2 event view (bukan pengunjung unik) | `PublicCatalogTest::test_t_c_52_dua_kali_refresh_menghasilkan_dua_view` | Pass |
| TC-53 | Harga Rp0 tampil `Gratis` (halaman detail **dan** kartu katalog) | `PublicCatalogTest::test_t_c_53_harga_nol_tampil_gratis`, `PublicCatalogTest::test_t_c_53_kartu_katalog_harga_nol_tampil_gratis` | Pass |
| TC-54 | view=10, WA=3, Shopee=2 → total 15; 66,7% / 20% / 13,3% | `DashboardMonitoringTest::test_tc54_komposisi_interaksi_dan_proporsi` | Pass |
| TC-55 | Draft ber-`featured` tidak tampil sampai Aktif | `PublicPurchaseTest::test_t_c_55_featured_mengikuti_status` | Pass |
| TC-56 | Pesan WA harga nol → `Harga: Gratis` | `PublicCatalogTest::test_t_c_56_pesan_whatsapp_harga_gratis` | Pass |
| TC-57 | Statistik all-time, tanpa filter periode | `DashboardMonitoringTest::test_tc57_statistik_memakai_all_time_tanpa_filter_periode` | Pass |
| TC-58 | Deskripsi `null`: detail tetap tampil | `PublicCatalogTest::test_t_c_58_deskripsi_null_tetap_tampil` | Pass |
| TC-59 | Super Admin preview & QR lintas kelompok | `ProductAccessTest::test_tc59_super_admin_preview_lintas_kelompok_dan_unduh_qr` | Pass |
| TC-60 | Operator memalsukan `business_group_id` | `ProductAccessTest::test_tc60_operator_tidak_dapat_memalsukan_business_group_id` | Pass |
| TC-61 | Shopee userinfo/domain mirip/port/skema tidak sah | `ProductCrudTest::test_tc61_tautan_shopee_menipu_ditolak` | Pass |
| TC-62 | Redirect dengan channel tidak dikenal | `PublicPurchaseTest::test_t_c_62_channel_tidak_dikenal_ditolak_tanpa_klik` | Pass |
| TC-63 | Preview dari form edit tidak menambah `product_views` | `ProductAccessTest::test_tc63_preview_dari_form_edit_tidak_menambah_view` | Pass |
| TC-64 | Request admin dengan akun nonaktif di tengah sesi | `AdminAuthTest::test_tc64_akun_dinonaktifkan_saat_sesi_aktif_ditolak` | Pass |
| TC-65 | Password tersimpan sebagai hash, tidak bocor di response | `AdminFeatureTest::test_tc65_password_hanya_tersimpan_sebagai_hash` | Pass |
| TC-66 | Berkas backup tidak dapat diakses dari web root | `AdminFeatureTest::test_tc66_berkas_backup_tidak_dapat_diakses_publik` | Pass ³ |
| TC-67 | Arsip mempertahankan histori view/klik | `AdminFeatureTest::test_tc67_arsip_mempertahankan_histori` | Pass |
| TC-68 | Field WA/Shopee invalid pada Draft ditolak | `ProductCrudTest::test_tc68_field_whatsapp_dan_shopee_invalid_pada_draft_ditolak` | Pass |
| TC-69 | Logout lalu buka route admin lama | `AdminAuthTest::test_tc69_logout_membuat_route_admin_lama_tidak_berlaku` | Pass |
| TC-70 | Kegagalan validasi redirect tidak menyimpan klik | `PublicPurchaseTest::test_t_c_70_kegagalan_validasi_redirect_tidak_menyimpan_klik` | Pass |

Catatan tabel:
1. **TC-23b** diverifikasi dengan berkas PNG. Jalur kompresi JPEG/WebP tidak dapat diuji pada build PHP mesin ini (lihat §7 T-02).
2. **TC-31/TC-32/TC-35** diverifikasi pada level markup, pesan validasi, dan waktu respons server. Penilaian visual dan kenyamanan sentuh pada perangkat nyata tetap manual (lihat §7 T-03).
3. **TC-66** — rute `storage.local` hanya melayani URL bertanda tangan, sehingga permintaan tanpa tanda tangan menghasilkan **403** (non-produksi) atau **404** (produksi). Test menerima `[403, 404]` **dan** memastikan tidak ada potongan isi dump SQL/hash yang bocor pada respons.

Rekap: **72 skenario** (TC-01…TC-70 dengan pemecahan TC-23a/23b dan TC-50A/50B) → **71 Pass**, **1 Perlu uji manual** (TC-33), **0 Fail**.

### 5.2 Test case Strategy Pattern (DP-TC-01…DP-TC-09)

| ID | Skenario | Bukti uji | Status |
|---|---|---|---|
| DP-TC-01 | Membentuk URL WhatsApp (wa.me, pesan, encoding) | `WhiteBoxStrategyUnitTest::test_wb_11`, `test_wb_12`, `test_wb_13` | Pass |
| DP-TC-02 | Tautan Shopee valid (HTTPS + allowlist) | `WhiteBoxStrategyUnitTest::test_wb_17` | Pass |
| DP-TC-03 | Tautan Shopee kosong ditolak | `WhiteBoxStrategyUnitTest::test_wb_14` | Pass |
| DP-TC-04 | Kanal tidak dikenal ditolak | `WhiteBoxStrategyUnitTest::test_wb_18` | Pass |
| DP-TC-05 | Host tidak diizinkan / skema HTTP ditolak | `WhiteBoxStrategyUnitTest::test_wb_15`, `test_wb_16` | Pass |
| DP-TC-06 | Pencatatan klik: 1 row, channel lowercase, `clicked_at` benar | `PublicPurchaseTest::test_t_c_15`, `WhiteBoxProductGuardTest::test_wb_23` | Pass |
| DP-TC-07 | Produk nonaktif: 404, tanpa redirect & klik baru | `WhiteBoxProductGuardTest::test_wb_21` | Pass |
| DP-TC-08 | Short-link Shopee allowlist diterima | `WhiteBoxStrategyUnitTest::test_wb_17`, `ProductCrudTest::test_tc39` | Pass |
| DP-TC-09 | Normalisasi WhatsApp; nomor tidak valid ditolak tanpa klik | `WhiteBoxStrategyUnitTest::test_wb_09`, `test_wb_10`, `test_wb_13`, `ProductCrudTest::test_tc45` | Pass |

### 5.3 White-box (basis path WB-01…WB-23)

| Kelompok | Cakupan | Jumlah test | Berkas | Status |
|---|---|---|---:|---|
| WB-01…WB-08 | Aturan `setPrice()`/`setStatus()` yang ditegakkan melalui `ProductStoreRequest` (harga negatif/nol/batas, status tidak valid, syarat Aktif) | 8 | `WhiteBoxProductGuardTest` | Pass |
| WB-09…WB-13 | `WhatsAppPurchaseStrategy::buildUrl()` — 5 jalur (karakter tidak valid, nomor pendek, harga 0, harga > 0, awalan `+62`) | 5 | `WhiteBoxStrategyUnitTest` | Pass |
| WB-14…WB-17 | `ShopeePurchaseStrategy::buildUrl()` — 4 jalur (kosong, bukan HTTPS, host di luar allowlist, host diizinkan) | 4 | `WhiteBoxStrategyUnitTest` | Pass |
| WB-18…WB-20 | `PurchaseChannelService::url()` — kanal tak terdaftar, strategi tanpa URL, normalisasi nama kanal | 3 | `WhiteBoxStrategyUnitTest` | Pass |
| WB-21…WB-23 | `PurchaseRedirectController` — produk non-Aktif 404, kanal kosong/tak didukung 404, WA valid redirect + 1 klik | 3 | `WhiteBoxProductGuardTest` | Pass |

Catatan white-box: SRS menyebut `Product::setPrice()` (V(G)=2) dan `Product::setStatus()` (V(G)=5). Pada kode aplikasi kedua metode tersebut **tidak ada** — harga dan status disimpan sebagai atribut, sedangkan aturannya ditegakkan di `ProductStoreRequest`. Pemetaan ini didokumentasikan pada docblock `WhiteBoxStrategyUnitTest` dan tidak diubah karena berada di luar kewenangan pengujian (kode aplikasi tidak boleh diubah).

---

## 6. Hasil Kebutuhan Non-Fungsional (NFR-01…NFR-08)

| NFR | Kriteria | Cara verifikasi | Hasil | Status |
|---|---|---|---|---|
| NFR-01 | Usability: menu mudah dipahami, langkah ringkas, tombol utama mudah ditemukan, pesan error menjelaskan tindakan | `UsabilityPerformanceSmokeTest::test_tc31_*` — label form login, menu admin (Monitoring Program, Kelola Produk, Kelola Operator, Backup Data, Keluar), tombol Tambah/Simpan/Kembali, pesan error per field + penanda `border-red-500` | Semua assertion terpenuhi | Pass ² |
| NFR-02 | Performance: halaman utama ≈ ≤ 3 detik; foto di-resize/dikompres otomatis | `test_tc32_*` mengukur 4 endpoint (katalog, detail, dashboard, daftar produk) dengan 12 produk aktif; `ProductCrudTest::test_tc23b` memverifikasi hasil kompresi | Semua endpoint < 3000 ms pada mesin uji | Pass ² |
| NFR-03 | Compatibility: Android, laptop/desktop, Chrome, Edge, Firefox | Tidak dapat diotomatiskan; markup responsif diverifikasi pada TC-35 | Perlu pengujian browser nyata | **Perlu uji manual** |
| NFR-04 | Reliability: data tetap ada setelah reload, Draft/Arsip tidak publik & 404, kegagalan memberi pesan sesuai | TC-01, TC-10, TC-26, TC-43, TC-67, TC-70 | Terpenuhi | Pass |
| NFR-05 | Security: password hash, wajib login, role/resource dibatasi, input divalidasi, sesi aman, backup hanya Super Admin, `is_active` dicek tiap request | TC-24, TC-25, TC-34, TC-36, TC-38, TC-49, TC-60, TC-64, TC-65, TC-66, TC-69 | Terpenuhi | Pass |
| NFR-06 | Maintainability: struktur konsisten, penamaan konsisten, dampak perubahan terbatas | Struktur PSR-4 Laravel; `vendor/bin/pint --test tests` → PASS (23 berkas); docblock TC pada setiap metode | Terpenuhi | Pass |
| NFR-07 | Mobile responsiveness: teks terbaca, tombol mudah disentuh, grid responsif, form tidak melebar | `test_tc35_*` — meta viewport di 3 halaman, grid `grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4`, tabel `overflow-x-auto`, ≥ 6 input `w-full` | Markup terpenuhi | Pass ² |
| NFR-08 | Image optimization: validasi → resize/kompres → simpan; batas 5 MB; JPEG/JPG/PNG/WEBP; MIME diperiksa | TC-23a (tolak > 5 MB), TC-23b (proses & simpan), TC-47 (MIME tidak diizinkan ditolak) | Terpenuhi (PNG) ¹ | Pass ¹ |

Keterangan ¹/² mengacu pada catatan tabel §5.1.

---

## 7. Temuan, Catatan Teknis, dan Deviasi

Tidak ditemukan **defect fungsional** pada kode aplikasi. Berikut catatan yang perlu diketahui pembaca laporan.

| Kode | Jenis | Uraian | Dampak | Tindak lanjut |
|---|---|---|---|---|
| T-01 | Catatan lingkungan | Rute `storage.local` (Laravel `ServeFile`) hanya melayani URL bertanda tangan. Permintaan langsung ke `/storage/...` menghasilkan **403** di non-produksi dan **404** di produksi. | TC-66 tidak dapat mengharapkan satu kode status tunggal. | Assertion dibuat menerima `[403, 404]` **dan** memastikan tidak ada isi dump SQL/hash yang bocor. Hasil: berkas backup **tidak** dapat diakses publik. |
| T-02 | Keterbatasan lingkungan | Build PHP mesin uji memiliki `JPEG Support: false`, `WebP Support: false`, `AVIF Support: false` (GD `bundled 2.1.0`). | Jalur kompresi GD untuk JPEG/WebP belum terverifikasi di mesin ini; TC-23b diverifikasi memakai PNG. | Ulangi TC-23b/NFR-08 di server dengan ekstensi GD lengkap (JPEG/WebP) sebelum rilis. |
| T-03 | Batas otomatisasi | Penilaian subjektif (kenyamanan tombol, keterbacaan teks, kesan visual, kompatibilitas lintas browser) tidak dapat dinilai PHPUnit. | TC-33 dan sebagian NFR-01/NFR-07 berstatus **Perlu uji manual**. | Gunakan checklist manual pada §9.2. |
| T-04 | Artefak harness | Dalam satu proses test, instance guard `auth` di-cache. Setelah `is_active` diubah langsung di database, request berikutnya masih memakai objek user lama. | TC-64 sempat gagal palsu (false negative) sebelum harness disesuaikan. | Test memanggil `$this->app['auth']->forgetGuards();` sebelum request pasca-penonaktifan agar menyerupai request HTTP baru. Perilaku aplikasi sendiri benar. |
| T-05 | Artefak harness | Pesan validasi Laravel bersifat *session-scoped*; `get()` terpisah setelah `post()` tidak lagi memiliki `$errors`. | Assertion pesan error harus satu alur dengan redirect. | Pola uji: `from(route(...))->followingRedirects()->post(...)`. |
| T-06 | Cakupan | 7 test bawaan Breeze di-skip: `ProfileTest` (5) karena rute `/profile` tidak terdaftar, `RegistrationTest` (2) karena registrasi publik tidak disediakan (FR-17). | Tidak mengurangi cakupan SRS. | Biarkan sebagai dokumentasi; aktifkan bila rute ditambahkan. |
| T-07 | Deviasi dokumen vs kode | SRS menyebut `Product::setPrice()` (V(G)=2) dan `Product::setStatus()` (V(G)=5); kedua metode tidak ada di kode — aturan ditegakkan di `ProductStoreRequest`. | Pemetaan white-box bergeser dari model ke request. | Didokumentasikan pada docblock `WhiteBoxStrategyUnitTest`; kode aplikasi tidak diubah sesuai batasan tugas. |
| T-08 | Kosmetik | Pint menormalkan gaya berkas uji (`line_ending`, `ordered_traits`, `ordered_imports`, `php_unit_method_casing`, `no_unused_imports`, `single_blank_line_at_eof`) pada 12 berkas. | Beberapa nama metode menjadi `test_t_c_06_*` (dari `test_tc06_*`) karena aturan `php_unit_method_casing`. | Tidak mengubah perilaku; seluruh test tetap lulus setelah normalisasi. |
| T-09 | Kualitas uji | Ditemukan assertion tidak bermakna pada rangkaian awal TC-63 (`assertSame(17000.0, 17000.0)` — membandingkan konstanta dengan dirinya sendiri). | Assertion semacam ini selalu lulus dan tidak membuktikan apa pun. | Diganti dengan assertion nyata: `assertSame(10000, (int) $product->price)` pada produk yang di-preview, sehingga harga benar-benar diverifikasi tidak berubah. |
| T-10 | Batas unggah lingkungan | `php.ini` mesin uji (Herd Lite) memakai `upload_max_filesize=2M` dan `post_max_size=8M`, sedangkan validasi aplikasi mengizinkan foto 5 MB. Container produksi (`docker/php.ini`) menyetel 10M/12M; permintaan di atas `post_max_size` memicu `PostTooLargeException` (413) dari middleware `ValidatePostSize`. | Foto 2–5 MB gagal diunggah di lokal dengan pesan lama yang menyesatkan ("harus berupa file yang valid"), dan permintaan > `post_max_size` menampilkan halaman 413 mentah. | Ditangani pada §11: pesan `image.uploaded` berbahasa Indonesia, halaman `resources/views/errors/413.blade.php`, dan penjaga 5 MB di browser. Nilai limit PHP tetap mengikuti lingkungan masing-masing. |

### 7.1 Ringkasan status

| Status | Jumlah |
|---|---:|
| Pass (test case fungsional TC-01…TC-70) | 71 |
| Perlu uji manual (TC-33) | 1 |
| Fail | 0 |
| Blocked | 0 |
| Pass (DP-TC-01…DP-TC-09) | 9 |
| Pass (WB-01…WB-23) | 23 |
| Pass (NFR-01, 02, 04, 05, 06, 07, 08) | 7 |
| Perlu uji manual (NFR-03) | 1 |

---

## 8. Bukti Perintah dan Output Mentah

Semua perintah dijalankan dari direktori proyek `c:\Users\andri\katalog-produk-lokal`.

### 8.1 Versi lingkungan

```text
$ php -v
PHP 8.4.0 (cli) (built: Nov 21 2024 08:18:43) (NTS Visual C++ 2019 x64)

$ composer -V
Composer version 2.9.7 2026-04-14 13:31:52

$ php artisan --version
Laravel Framework 13.32.0
```

### 8.2 Eksekusi seluruh rangkaian uji

```text
$ php artisan test
...
  PASS  Tests\Unit\WhiteBoxStrategyUnitTest
  ...
  WARN  Tests\Feature\Auth\RegistrationTest
  WARN  Tests\Feature\ProfileTest

  Tests:    7 skipped, 124 passed (638 assertions)
  Duration: 9.33s
```

Eksekusi ulang setelah normalisasi Pint dan pembersihan berkas sementara:

```text
$ php artisan test
  Tests:    7 skipped, 124 passed (638 assertions)
  Duration: 12.08s
```

Daftar berkas uji yang melaporkan `PASS`: `AdminAuthTest`, `AdminFeatureTest`, `BusinessGroupManagementTest`, `CategoryManagementTest`, `DashboardMonitoringTest`, `ProductAccessTest`, `ProductCrudTest`, `PublicCatalogTest`, `PublicPurchaseTest`, `UsabilityPerformanceSmokeTest`, `WhiteBoxProductGuardTest`, `WhiteBoxStrategyUnitTest`, `ExampleTest` (Feature & Unit), serta `Auth\AuthenticationTest`, `Auth\EmailVerificationTest`, `Auth\PasswordConfirmationTest`, `Auth\PasswordResetTest`, `Auth\PasswordUpdateTest`.

### 8.3 Alasan test di-skip

```text
$ Select-String -Path tests/**/*.php -Pattern 'markTestSkipped'
ProfileTest.php:23: $this->markTestSkipped('Rute /profile belum terdaftar pada aplikasi ini (di luar cakupan SRS).');
RegistrationTest.php:22: $this->markTestSkipped('Registrasi publik tidak tersedia (akun operator dibuat Super Admin).');
```

### 8.4 Pemeriksaan gaya kode (maintainability)

```text
$ vendor/bin/pint --test tests
  PASS   ......................................................................................... 23 files
```

Sebelum normalisasi:

```text
$ vendor/bin/pint --test tests
    FAIL   ........................................................................ 23 files, 12 style issues
```

### 8.5 Rute penyimpanan berkas (dasar TC-66)

```text
$ php artisan route:list
  GET|HEAD  storage/{path}  storage.local  » vendor/laravel/framework/src/Illuminate/Filesystem/FilesystemServiceProvider
  PUT       storage/{path}  storage.local.upload » vendor/laravel/framework/src/Illuminate/Filesystem/FilesystemServiceProvider
  Showing [2] routes
```

### 8.6 Dukungan GD (dasar catatan T-02)

```text
$ php -r "print_r(gd_info());"
[GD Version]    => bundled (2.1.0 compatible)
[JPEG Support]  => false
[PNG Support]   => true
[WebP Support]  => false
[AVIF Support]  => false
```

### 8.7 Bukti perubahan pada repositori

```text
$ git log --oneline -1
84670e0 Baseline commit sebelum pengujian QA (BAB XVI)

$ git diff --stat
 tests/Feature/AdminFeatureTest.php | 143 ++++++++++++++++++++++++++++++++++++-
 1 file changed, 142 insertions(+), 1 deletion(-)

$ git status --short
 M tests/Feature/AdminFeatureTest.php
?? HASIL_PENGUJIAN.md
?? tests/Concerns/
?? tests/Feature/AdminAuthTest.php
?? tests/Feature/BusinessGroupManagementTest.php
?? tests/Feature/CategoryManagementTest.php
?? tests/Feature/DashboardMonitoringTest.php
?? tests/Feature/ProductAccessTest.php
?? tests/Feature/ProductCrudTest.php
?? tests/Feature/PublicCatalogTest.php
?? tests/Feature/PublicPurchaseTest.php
?? tests/Feature/UsabilityPerformanceSmokeTest.php
?? tests/Feature/WhiteBoxProductGuardTest.php
?? tests/Unit/WhiteBoxStrategyUnitTest.php
```

Tidak ada berkas pada `app/`, `routes/`, `resources/`, `database/`, atau `config/` yang berubah.

---

## 9. Kesimpulan dan Rekomendasi

### 9.1 Kesimpulan

1. **Seluruh test case fungsional SRS v2.0 terverifikasi otomatis.** Dari 72 skenario (TC-01…TC-70 termasuk pemecahan TC-23a/23b dan TC-50A/50B), **71 berstatus Pass** dan **1 (TC-33) ditandai Perlu uji manual** karena memerlukan browser nyata. Tidak ada status Fail maupun Blocked.
2. **Rangkaian uji stabil dan dapat diulang.** `php artisan test` menghasilkan **124 passed, 7 skipped, 0 failed, 638 assertions** pada setiap eksekusi ulang (durasi 9,33–12,08 detik) dengan database SQLite `:memory:`.
3. **Tidak ada perubahan kode aplikasi.** Semua pekerjaan QA terbatas pada `tests/**` dan dokumen ini, sesuai batasan tugas; database pengembangan MySQL tidak tersentuh.
4. **Kebutuhan non-fungsional terpenuhi pada tingkat yang dapat diotomatiskan.** Security (NFR-05), reliability (NFR-04), maintainability (NFR-06), dan image optimization (NFR-08) diverifikasi langsung; usability/performance/responsiveness (NFR-01/02/07) diverifikasi pada level markup, pesan validasi, dan waktu respons server; compatibility (NFR-03) tetap manual.
5. **Temuan bersifat lingkungan/metodologi, bukan defect produk.** Dua catatan utama adalah rute `storage.local` yang hanya melayani URL bertanda tangan (T-01) dan keterbatasan GD tanpa JPEG/WebP pada mesin uji (T-02).
6. **Kualitas berkas uji terjaga.** `vendor/bin/pint --test tests` → PASS (23 berkas) setelah normalisasi, dan setiap metode memiliki docblock pemetaan TC.

### 9.2 Checklist uji manual yang masih diperlukan

| Item | Langkah | Kriteria lulus |
|---|---|---|
| TC-33 / NFR-03 | Buka katalog publik, detail produk, login, dashboard, daftar produk, form tambah/edit, halaman preview, dan unduh QR di **Chrome, Edge, dan Firefox** versi terbaru | Layout utuh, tidak ada elemen tumpang tindih, semua tombol/tautan berfungsi, tidak ada error di console |
| TC-33 (mobile) | Ulangi alur di atas pada smartphone Android (Chrome) dan perangkat iOS bila tersedia | Menu dapat dibuka, tabel dapat digulir, form tidak melebar |
| NFR-01 / NFR-07 | Nilai keterbacaan teks dan ukuran area sentuh pada lebar 360×640 dan 414×896 | Teks terbaca tanpa zoom, tombol nyaman disentuh, tidak ada overflow horizontal |
| NFR-02 | Ukur waktu muat halaman utama dengan DevTools/Lighthouse pada *throttling* "Fast 3G"/"Slow 4G" | Halaman utama selesai dimuat ≈ ≤ 3 detik |
| TC-23b / NFR-08 (lanjutan) | Ulangi unggah JPEG dan WebP pada server dengan GD ber-`JPEG Support`/`WebP Support` = true | Berkas diterima, dimensi/ukuran turun, tidak ada error kompresi |
| TC-30 (lanjutan) | Unduh backup dari aplikasi, buka file SQL, cocokkan dengan data terbaru di UI | Jumlah baris & nilai kunci sesuai; file tidak dapat diakses dari URL publik |
| Unggah foto > 5 MB (produksi) | Di halaman Tambah/Edit Produk, pilih foto > 5 MB lalu klik **Simpan Produk** | Browser menampilkan pesan "Ukuran foto melebihi 5 MB..." dan tidak mengirim form; bila dikirim paksa (mis. DevTools/Postman), server membalas halaman **413** berbahasa Indonesia (bukan halaman error mentah) |

### 9.3 Berkas yang dibuat/diubah

| Berkas | Jenis | Isi |
|---|---|---|
| `tests/Concerns/CreatesQaData.php` | Baru | Trait data uji: `makeSuperAdmin()`, `makeOperator()`, `makeBusinessGroup()`, `makeCategory()`, `makeProduct()`, `makeView()`, `makeClick()` |
| `tests/Feature/AdminAuthTest.php` | Baru | TC-07, TC-17, TC-24, TC-25, TC-28, TC-34, TC-38, TC-49, TC-50A/B, TC-64, TC-69 |
| `tests/Feature/AdminFeatureTest.php` | Diubah (+142/−1) | Menambah TC-65, TC-66, TC-67, import `Illuminate\Support\Facades\Hash`, dan memperbarui docblock kelas |
| `tests/Feature/BusinessGroupManagementTest.php` | Baru | TC-18 (3 test) |
| `tests/Feature/CategoryManagementTest.php` | Baru | TC-16, TC-37, TC-51 |
| `tests/Feature/DashboardMonitoringTest.php` | Baru | TC-19, TC-27, TC-48, TC-54, TC-57 |
| `tests/Feature/ProductAccessTest.php` | Baru | TC-11, TC-13, TC-29, TC-36, TC-59, TC-60, TC-63 |
| `tests/Feature/ProductCrudTest.php` | Baru | TC-08, TC-09, TC-10, TC-12, TC-22, TC-23a, TC-23b, TC-39, TC-40, TC-41, TC-42, TC-44, TC-45, TC-47, TC-61, TC-68 |
| `tests/Feature/PublicCatalogTest.php` | Baru | TC-01…TC-05, TC-14, TC-20, TC-26, TC-43, TC-52, TC-53, TC-56, TC-58 |
| `tests/Feature/PublicPurchaseTest.php` | Baru | TC-06, TC-15, TC-21, TC-46, TC-55, TC-62, TC-70 |
| `tests/Feature/UsabilityPerformanceSmokeTest.php` | Baru | TC-31, TC-32, TC-35 (non-fungsional) |
| `tests/Feature/WhiteBoxProductGuardTest.php` | Baru | WB-01…WB-08, WB-21…WB-23 |
| `tests/Unit/WhiteBoxStrategyUnitTest.php` | Baru | WB-09…WB-20 (mendukung DP-TC-01…DP-TC-09) |
| `HASIL_PENGUJIAN.md` | Baru | Laporan ini |

### 9.4 Kepatuhan terhadap batasan tugas

- **Tidak mengubah kode aplikasi**: diverifikasi dengan `git status --short` — hanya `tests/**` dan `HASIL_PENGUJIAN.md` yang muncul.
- **Tidak menyentuh database pengembangan**: seluruh test memakai SQLite `:memory:` melalui `RefreshDatabase`.
- **Tidak menandai Pass tanpa eksekusi**: setiap status Pass berasal dari test yang dijalankan pada sesi ini; butir yang tidak dapat diotomatiskan ditandai eksplisit sebagai `Perlu uji manual`.
- **Berkas sementara pengujian dibersihkan**: seluruh berkas bantu `qa_*` (log perintah dan probe) dihapus sebelum laporan ini difinalkan, sehingga repositori hanya memuat perubahan yang relevan.

---

## 10. Pembaruan: Perbaikan Pembeda Status Produk (Draft / Aktif / Arsip)

Bagian §1–§9 di atas adalah rekaman eksekusi QA awal (hanya `tests/**` yang disentuh). Bagian ini mencatat pembaruan berikutnya: perbaikan tampilan agar ketiga status produk mudah dibedakan pada aplikasi yang di-hosting, disertai penambahan test baru.

### 10.1 Masalah yang diperbaiki

Ketiga status sudah benar di sisi server (konstanta status, validasi BR-11/BR-12, filter katalog publik `status = active`, QR hanya untuk produk Aktif, arsip tanpa hard delete BR-13), namun di UI perbedaannya sulit terlihat:

| Gejala | Penyebab | Perbaikan |
|---|---|---|
| Draft vs Aktif vs Arsip tampak sama | Hanya badge kecil berwarna; tanpa filter, tanpa keterangan | Tab filter **Semua / Aktif / Draft / Arsip** berisi jumlah produk, badge diberi titik warna + keterangan ("Tampil di katalog publik", "Belum dipublikasikan", "Disembunyikan, riwayat tetap tersimpan") |
| Produk arsip seolah hilang | Dashboard tidak menghitung/menampilkan status Arsip (`archived_products` tidak ada) | `DashboardController::index()` menghitung `archived_products`; dashboard menampilkan kartu **Draft** dan **Arsip** berwarna untuk semua peran |
| Produk arsip terasa "mati" | Tidak ada aksi pemulihan; tombol Arsip tetap muncul pada baris arsip | Aksi baru **Pulihkan ke Draft** (`POST admin/products/{product}/draft`, ability `update` pada `ProductPolicy`) menggantikan tombol Arsip pada baris arsip |
| Form tidak menjelaskan aturan status | Radio polos tanpa penjelasan | Kartu pilihan status berwarna + penjelasan tiap status (Draft = boleh tanpa foto/kanal; Aktif = wajib foto + minimal satu kanal valid; Arsip = disembunyikan, riwayat tersimpan); kartu aktif disorot lewat JS |

Pemulihan diarahkan ke **Draft**, bukan langsung **Aktif**, agar aturan publikasi BR-11/BR-12 tetap diperiksa melalui form edit sebelum produk tampil di katalog publik.

### 10.2 Berkas yang diubah

| Berkas | Jenis | Isi |
|---|---|---|
| `app/Http/Controllers/ProductController.php` | Diubah | `index(Request $request)`: query dasar dibatasi hak akses (BR-04), filter status `?status=active\|draft\|archived` (nilai tak dikenal diabaikan), hitungan `statusCounts` per status. Metode baru `draft(Product $product)`: `Gate::authorize('update')`, `abort_unless($product->isArchived(), 422)`, status → Draft, redirect + flash |
| `app/Http/Controllers/DashboardController.php` | Diubah | Menambah statistik `archived_products` |
| `routes/web.php` | Diubah | Route `POST admin/products/{product}/draft` → `admin.products.draft` |
| `resources/views/admin/products/index.blade.php` | Diubah | Tab filter status + jumlah, badge status bertitik warna + keterangan, tombol **Pulihkan ke Draft** pada produk arsip, empty state per filter |
| `resources/views/admin/products/form.blade.php` | Diubah | Kartu pilihan status berwarna + penjelasan + sinkronisasi sorotan via JS |
| `resources/views/admin/dashboard.blade.php` | Diubah | Kartu **Aktif** (hijau), **Draft** (kuning), **Arsip** (merah) untuk semua peran; grid kartu disesuaikan menjadi 2 → 4 → 5 kolom karena jumlah kartu bertambah |
| `tests/Feature/ProductStatusTest.php` | Baru | 8 test (§10.3) |

### 10.3 Test baru dan hasilnya

```text
$ php vendor/phpunit/phpunit/phpunit --filter ProductStatusTest
{"tool":"phpunit","result":"passed","tests":8,"passed":8,"assertions":45}
```

| Metode | Fokus |
|---|---|
| `test_filter_status_menampilkan_produk_sesuai_status_yang_dipilih` | Tanpa filter ketiga produk tampil; filter `draft`/`archived`/`active` hanya memuat status yang dipilih |
| `test_nilai_filter_status_tidak_dikenal_diabaikan` | `?status=hapus-semua` tidak menyembunyikan data (fallback ke semua produk) |
| `test_tombol_arsip_diganti_tombol_pulihkan_pada_produk_arsip` | Baris arsip merender `admin.products.draft` dan **bukan** `admin.products.archive`; produk aktif sebaliknya |
| `test_produk_arsip_dapat_dipulihkan_menjadi_draft` | `POST draft` → redirect + flash, status jadi Draft, riwayat `product_views` tetap ada |
| `test_pulihkan_tidak_berlaku_untuk_produk_yang_bukan_arsip` | `POST draft` pada produk Aktif → 422 dan status tidak berubah |
| `test_operator_kelompok_lain_tidak_dapat_memulihkan_produk_arsip` | Operator kelompok lain → 403 (BR-04), status tetap Arsip |
| `test_dashboard_menghitung_produk_arsip` | `stats` dashboard: `total_products=3`, `active_products=1`, `draft_products=1`, `archived_products=1` |
| `test_form_produk_menjelaskan_perbedaan_tiap_status` | Form tambah produk memuat label Draft/Aktif/Arsip beserta penjelasannya |

Eksekusi seluruh rangkaian setelah perubahan:

```text
$ php vendor/phpunit/phpunit/phpunit
{"tool":"phpunit","result":"passed","tests":139,"passed":132,"assertions":683,"skipped":7,"duration_ms":29709}
```

Ringkasan: **139 test, 132 passed, 7 skipped, 0 failed, 683 assertions**. Tujuh test skip tetap sama (Breeze `ProfileTest` dan `Auth/RegistrationTest`, di luar SRS). Pemeriksaan gaya kode: `vendor/bin/pint --test` untuk berkas PHP yang diubah → **PASS** (line ending disesuaikan terlebih dahulu).

---

## 11. Pembaruan: Penanganan Error 413 dan Label `Gratis` pada Kartu Katalog

Bagian ini mencatat pembaruan setelah §10. Dua hal ditangani: (a) error **413 Content Too Large** saat mengunggah foto besar yang belum tertangani, dan (b) kartu katalog publik yang masih mencetak `Rp0` untuk produk berharga nol padahal halaman detail sudah menampilkan `Gratis`.

### 11.1 Akar masalah

| Gejala | Penyebab (terverifikasi di kode) | Perbaikan |
|---|---|---|
| Unggah foto memunculkan halaman **413 Content Too Large** | Middleware global Laravel `ValidatePostSize` melempar `PostTooLargeException` (HTTP 413) ketika `CONTENT_LENGTH` melebihi `post_max_size` PHP (`vendor/laravel/framework/src/Illuminate/Http/Middleware/ValidatePostSize.php:24`). Belum ada view `errors/413`, sehingga yang tampil halaman error bawaan tanpa penjelasan. | `resources/views/errors/413.blade.php` (Laravel otomatis memakai view `errors::413` — `Handler::getHttpExceptionView()`): halaman berbahasa Indonesia yang menjelaskan batas foto 5 MB, langkah memperkecil foto, dan tombol kembali. |
| Foto 2–5 MB gagal diunggah di lokal dengan pesan "Foto produk harus berupa file yang valid" | `php.ini` lokal (Herd Lite) memakai `upload_max_filesize=2M`; berkas dengan `UPLOAD_ERR_INI_SIZE` otomatis ditandai Validator sebagai rule `uploaded` (`Validator.php:766–770`), tetapi pesan `image.uploaded` belum didefinisikan sehingga yang tampil pesan `image.file`. | Pesan `image.uploaded` berbahasa Indonesia di `ProductStoreRequest` dan `ProductUpdateRequest`. |
| Berkas besar tetap terkirim penuh ke server | Form tidak memeriksa ukuran berkas sebelum submit. | Penjaga di `form.blade.php`: input `data-max-size="{{ 5 * 1024 * 1024 }}"`, pesan `#image-size-error`, dan pembatalan submit (`event.preventDefault()`) bila berkas > 5 MB; tombol Preview dikecualikan karena menonaktifkan input berkas. |
| Kartu katalog mencetak `Rp0` untuk produk gratis | `resources/views/catalog/index.blade.php` (kartu Unggulan & Semua Produk) selalu memakai `Rp{{ number_format(...) }}`, berbeda dari `catalog/show.blade.php:27–31` dan `preview.blade.php:58–62` yang sudah `Gratis` (BR-17, FR-04). TC-53 lama hanya menguji halaman detail sehingga lulus meski kartu salah. | Kartu katalog memakai kondisi `(float) $price === 0.0` → `Gratis`, sama seperti halaman detail. |

Catatan batas server: `docker/php.ini` produksi menyetel `upload_max_filesize=10M` dan `post_max_size=12M`, sehingga foto ≤ 5 MB tetap diterima dan penolakan ukuran oleh aplikasi (`max:5120`) berjalan seperti biasa; permintaan di atas 12 MB (mis. foto ponsel 15 MB) kini dijawab halaman 413 yang jelas, bukan halaman error mentah. Bila proxy hosting memiliki batas lebih kecil, batas itu tetap berlaku dan halaman 413 yang sama akan tampil.

### 11.2 Berkas yang diubah

| Berkas | Jenis | Isi |
|---|---|---|
| `resources/views/errors/413.blade.php` | Baru | Halaman 413 mandiri (tanpa session/auth) berbahasa Indonesia |
| `resources/views/catalog/index.blade.php` | Diubah | Kartu Unggulan & Semua Produk menampilkan `Gratis` saat harga 0 |
| `resources/views/admin/products/form.blade.php` | Diubah | `data-max-size`, elemen `#image-size-error`, penjaga ukuran 5 MB di JS |
| `app/Http/Requests/ProductStoreRequest.php` | Diubah | Pesan `image.uploaded` |
| `app/Http/Requests/ProductUpdateRequest.php` | Diubah | Pesan `image.uploaded` |
| `docker/php.ini` | Diubah | Komentar penjelasan batas unggah & halaman 413 (nilai tetap 10M/12M) |
| `tests/Feature/PublicCatalogTest.php` | Diubah | Test tambahan TC-53 untuk kartu katalog |
| `tests/Feature/UploadLimitTest.php` | Baru | 3 test (§11.3) |

### 11.3 Test baru dan hasilnya

```text
$ php artisan test --filter="UploadLimitTest|test_t_c_53"
{"tool":"phpunit","result":"passed","tests":5,"passed":5,"assertions":26,"duration_ms":870}
```

| Berkas / Metode | Fokus |
|---|---|
| `PublicCatalogTest::test_t_c_53_kartu_katalog_harga_nol_tampil_gratis` | Kartu katalog (unggulan & semua produk) menampilkan `Gratis` untuk harga 0, tetap `Rp15.000` untuk harga positif, dan tidak ada teks `Rp0` |
| `UploadLimitTest::test_permintaan_melebihi_post_max_size_menampilkan_halaman_413_yang_jelas` | `CONTENT_LENGTH` 1 GB → HTTP 413, halaman memuat "Ukuran Unggahan Terlalu Besar" dan "maksimal 5 MB", tidak ada produk tersimpan |
| `UploadLimitTest::test_unggahan_gagal_karena_batas_php_menampilkan_pesan_yang_jelas` | Berkas `UPLOAD_ERR_INI_SIZE` → redirect + error `image` berisi "Foto gagal diunggah ..." |
| `UploadLimitTest::test_form_produk_memiliki_penjaga_ukuran_berkas_5_mb` | Form memuat `data-max-size="5242880"`, `#image-size-error`, dan teks "Ukuran foto melebihi 5 MB" |

Eksekusi seluruh rangkaian setelah perubahan:

```text
$ php artisan test --compact
{"tool":"phpunit","result":"passed","tests":143,"passed":136,"assertions":705,"duration_ms":8903,"skipped":7}
```

Ringkasan: **143 test, 136 passed, 7 skipped, 0 failed, 705 assertions**. `vendor/bin/pint --test` untuk berkas PHP yang diubah → **PASS**.

### 11.4 Verifikasi di situs live

Situs live: **<https://katalog-desa.my.id>** (`GET /up` → HTTP 200 "Application up"). Pemeriksaan `GET /` dan `GET /?sort=price_asc`:

| Yang diperiksa | Hasil |
|---|---|
| Kartu produk di katalog publik | 5 produk aktif tampil: Es teh `Rp5.000`, Keripik Singkong Balado Renyah `Rp15.000`, Sirup Jahe Merah Alami `Rp25.000`, Tas Anyaman Bambu Tradisional `Rp65.000`, Yamaha R1M `Rp100.000.000` |
| Teks `Rp0` pada kartu | **Tidak ditemukan** pada data live saat ini (tidak ada produk berharga 0 yang tayang) |

Catatan jujur: keluhan "kartu menampilkan `Rp0`" adalah temuan **pembacaan kode** (`catalog/index.blade.php` selalu memakai `Rp{{ number_format(...) }}`), bukan gejala yang terlihat pada data live saat ini — data live kebetulan tidak memuat produk berharga Rp0. Karena itu TC-53 (yang hanya menguji halaman detail) tetap lulus. Perbaikan tetap diterapkan agar BR-17/FR-04 ("harga Rp0 tampil `Gratis`") berlaku di kartu begitu ada produk berharga 0, dan keterbatasan cakupan test ditutup oleh `test_t_c_53_kartu_katalog_harga_nol_tampil_gratis`.

Sisa verifikasi yang perlu dilakukan setelah deploy ke hosting:

1. Buka katalog publik → bila ada produk berharga Rp0, kartunya harus menampilkan `Gratis` (bukan `Rp0`).
2. Login Super Admin → Produk → Tambah Produk → pilih foto > 5 MB → pesan "Ukuran foto melebihi 5 MB..." muncul dan form tidak terkirim; pengiriman paksa lewat DevTools/Postman → halaman 413 berbahasa Indonesia tampil.
3. Sumber 413 di produksi tidak dapat dibaca dari luar (butuh login + unggah). Bila hosting tidak menjalankan image Docker repo ini (`docker/php.ini`: 10M/12M), batas PHP mengikuti panel hosting — periksa `upload_max_filesize`/`post_max_size` di sana. Berapa pun batasnya, kini foto > 5 MB dicegah di browser, kegagalan unggah PHP diberi pesan `image.uploaded`, dan permintaan di atas `post_max_size` dijawab halaman 413 yang jelas.

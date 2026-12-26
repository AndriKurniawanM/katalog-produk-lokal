<?php

use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\BusinessGroupController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\OperatorController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PublicCatalogController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Katalog Lokal UMKM
|--------------------------------------------------------------------------
*/

// Rute Publik (Gambar 15.1 & 15.2)
Route::get('/', [PublicCatalogController::class, 'index'])->name('catalog.index');
Route::get('/produk/{slug}', [PublicCatalogController::class, 'show'])->name('catalog.show');
Route::get('/produk/{slug}/beli/{channel}', [PublicCatalogController::class, 'purchase'])->name('catalog.purchase');
Route::view('/tentang', 'about')->name('about');

// Rute Dashboard Utama (kompatibel dengan sistem autentikasi Breeze/Laravel)
Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'active_user'])->name('dashboard');

// Rute Admin & Operator (Gambar 15.4, 15.5, 15.6)
Route::middleware(['auth', 'active_user'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    // Preview Produk (SRS FR-11) — merender data form saat ini tanpa menyimpan,
    // tanpa mengubah status, dan tanpa mencatat event view publik.
    //
    // Didaftarkan SEBELUM `Route::resource('products')` agar tidak tertimpa
    // `PUT|PATCH products/{product}`. PUT/PATCH ikut diterima karena form edit
    // membawa hidden input `_method=PUT`; bila nilai itu terkirim, Laravel
    // melakukan method spoofing sehingga request menjadi
    // `PUT admin/products/preview` dan sempat menghasilkan 404 (binding
    // {product}="preview"). Endpoint ini tetap read-only, jadi menerima
    // spoofing tersebut aman.
    Route::match(['post', 'put', 'patch'], 'products/preview', [ProductController::class, 'preview'])
        ->name('products.preview');
    // 'show' dikecualikan karena detail produk publik ditangani PublicCatalogController
    // (halaman admin tidak memiliki tampilan detail tersendiri).
    Route::resource('products', ProductController::class)->except(['show']);
    Route::post('products/{product}/archive', [ProductController::class, 'archive'])->name('products.archive');
    // Pemulihan produk Arsip menjadi Draft (arsip bukan hard delete, SRS BR-13).
    Route::post('products/{product}/draft', [ProductController::class, 'draft'])->name('products.draft');
    // QR Code produk (SRS FR-13) — hanya untuk produk berstatus Aktif.
    Route::get('products/{product}/qr', [ProductController::class, 'qr'])->name('products.qr');

    // Kelola Operator — akses Super Admin saja (SRS FR-17 & Gambar 15.7).
    // Otorisasi utama diperiksa di OperatorController (ensureSuperAdmin()).
    Route::resource('operators', OperatorController::class)->except(['show']);
    // Toggle status aktif/nonaktif tidak termasuk dalam resource standar.
    Route::patch('/operators/{id}/toggle', [OperatorController::class, 'toggle'])->name('operators.toggle');

    // Kelola Kelompok Usaha — akses Super Admin saja (SRS FR-18).
    // 'show' & 'destroy' dikecualikan: tidak ada halaman detail tersendiri dan
    // kelompok usaha tidak boleh dihapus karena terhubung ke operator & produk (BR-04).
    // Otorisasi utama diperiksa di BusinessGroupController (ensureSuperAdmin()).
    Route::resource('business-groups', BusinessGroupController::class)->except(['show', 'destroy']);

    // Kelola Kategori — akses Super Admin saja (SRS FR-16).
    // 'show' & 'destroy' dikecualikan: form tambah/edit inline di halaman index
    // dan penghapusan kategori tidak tersedia (hanya penonaktifan).
    Route::resource('categories', CategoryController::class)->except(['show', 'destroy']);

    // Backup data SQL — akses Super Admin saja (SRS FR-21).
    Route::get('/backup/download', [BackupController::class, 'download'])->name('backup.download');
});

require __DIR__.'/auth.php';

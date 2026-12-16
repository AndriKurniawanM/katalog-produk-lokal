<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesQaData;
use Tests\TestCase;

/**
 * Uji non-fungsional yang dapat diverifikasi otomatis: usability alur utama,
 * performa respons server, dan indikator responsivitas markup.
 *
 * Kasus: TC-31 (usability), TC-32 (performance), TC-35 (mobile responsiveness).
 * Pemeriksaan visual lintas browser (TC-33) dan penilaian kenyamanan tombol/teks
 * pada perangkat nyata tetap perlu uji manual.
 */
class UsabilityPerformanceSmokeTest extends TestCase
{
    use CreatesQaData, RefreshDatabase;

    /** TC-31 | Alur utama ringkas; tombol jelas; pesan error mudah dipahami */
    public function test_tc31_alur_utama_ringkas_tombol_jelas_dan_pesan_error_mudah_dipahami(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $this->makeCategory();

        // 1) Satu form login dengan field & label yang jelas.
        $this->get('/login')->assertOk()
            ->assertSee('Login Pengelola')
            ->assertSee('Masuk untuk mengelola katalog produk')
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false);

        // 2) Menu utama admin langsung terlihat setelah login.
        $this->actingAs($superAdmin)->get('/admin/dashboard')->assertOk()
            ->assertSee('Monitoring Program')
            ->assertSee('Kelola Produk')
            ->assertSee('Kelola Operator')
            ->assertSee('Backup Data')
            ->assertSee('Keluar');

        // 3) Alur tambah produk: dashboard -> Kelola Produk -> Tambah Produk -> Simpan Produk.
        $this->actingAs($superAdmin)->get('/admin/products')->assertOk()
            ->assertSee('Tambah Produk')
            ->assertSee(route('admin.products.create'), false);

        $this->actingAs($superAdmin)->get('/admin/products/create')->assertOk()
            ->assertSee('Tambah Produk')
            ->assertSee('Simpan Produk')
            ->assertSee('Kembali ke Daftar Produk');

        // 4) Pesan error spesifik per field, bukan pesan generik.
        $invalid = $this->actingAs($superAdmin)
            ->from(route('admin.products.create'))
            ->post('/admin/products', []);

        $invalid->assertSessionHasErrors([
            'name' => 'Nama produk wajib diisi.',
            'category_id' => 'Kategori produk wajib dipilih.',
            'price' => 'Harga produk wajib diisi.',
            'status' => 'Status produk wajib dipilih.',
        ]);
        $invalid->assertRedirect(route('admin.products.create'));

        // 5) Pesan error tersebut benar-benar tampil di form (field ditandai merah).
        $this->actingAs($superAdmin)
            ->from(route('admin.products.create'))
            ->followingRedirects()
            ->post('/admin/products', [])
            ->assertOk()
            ->assertSee('Nama produk wajib diisi.')
            ->assertSee('Kategori produk wajib dipilih.')
            ->assertSee('Harga produk wajib diisi.')
            ->assertSee('Status produk wajib dipilih.')
            ->assertSee('border-red-500', false);
    }

    /** TC-32 | Halaman utama merespons <= 3 detik pada kondisi uji */
    public function test_tc32_respons_server_di_bawah_tiga_detik(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $group = $this->makeBusinessGroup('Kelompok Perf TC32');
        $category = $this->makeCategory();

        for ($i = 1; $i <= 12; $i++) {
            $this->makeProduct($superAdmin, $category, $group, [
                'name' => 'Produk Performa TC32 '.$i,
                'status' => Product::STATUS_ACTIVE,
                'image' => 'https://placehold.co/600x400.png',
                'whatsapp_number' => '6281234567890',
            ]);
        }

        $product = Product::where('name', 'Produk Performa TC32 1')->firstOrFail();

        $endpoints = [
            'katalog publik' => '/',
            'detail produk' => '/produk/'.$product->slug,
            'dashboard admin' => '/admin/dashboard',
            'daftar produk admin' => '/admin/products',
        ];

        foreach ($endpoints as $label => $url) {
            $startedAt = microtime(true);
            $response = $this->actingAs($superAdmin)->get($url);
            $elapsedMs = (microtime(true) - $startedAt) * 1000;

            $response->assertOk();
            $this->assertLessThan(
                3000,
                $elapsedMs,
                "Respons {$label} ({$url}) memakan ".round($elapsedMs).' ms, melebihi target 3000 ms.'
            );
        }
    }

    /** TC-35 | Markup mendukung tampilan mobile (viewport, grid, tabel, input) */
    public function test_tc35_markup_mendukung_tampilan_mobile(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $group = $this->makeBusinessGroup('Kelompok Mobile TC35');
        $category = $this->makeCategory();

        $this->makeProduct($superAdmin, $category, $group, [
            'name' => 'Produk Mobile TC35',
            'status' => Product::STATUS_ACTIVE,
            'image' => 'https://placehold.co/600x400.png',
            'whatsapp_number' => '6281234567890',
        ]);

        // 1) Meta viewport: halaman tidak diperkecil pada layar ponsel.
        $this->get('/')->assertOk()->assertSee('name="viewport"', false);
        $this->get('/login')->assertOk()->assertSee('name="viewport"', false);
        $this->actingAs($superAdmin)->get('/admin/dashboard')->assertOk()
            ->assertSee('name="viewport"', false);

        // 2) Grid katalog menyesuaikan lebar layar (1 -> 2 -> 3 -> 4 kolom).
        $this->get('/')->assertOk()->assertSee(
            'grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4',
            false
        );

        // 3) Tabel admin dapat digulir horizontal sehingga tidak merusak layout.
        $index = $this->actingAs($superAdmin)->get('/admin/products');
        $index->assertOk()->assertSee('overflow-x-auto', false);

        // 4) Input form memakai lebar penuh agar tidak overflow di layar sempit.
        $form = $this->actingAs($superAdmin)->get('/admin/products/create');
        $form->assertOk();
        $this->assertGreaterThanOrEqual(6, substr_count($form->getContent(), 'w-full'));
    }
}

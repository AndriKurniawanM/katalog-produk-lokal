<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\CreatesQaData;
use Tests\TestCase;

/**
 * Penanganan unggahan foto yang melebihi batas server: error 413 "Content Too Large"
 * (CONTENT_LENGTH > post_max_size) dan kegagalan unggah PHP (UPLOAD_ERR_INI_SIZE,
 * mis. upload_max_filesize lokal 2M). Melengkapi TC-23a (batas aplikasi 5 MB).
 *
 * Catatan: batas post_max_size mengikuti php.ini mesin yang menjalankan test
 * (default 8M), sehingga nilai CONTENT_LENGTH uji dibuat jauh di atasnya (1 GB).
 */
class UploadLimitTest extends TestCase
{
    use CreatesQaData, RefreshDatabase;

    /** Permintaan di atas post_max_size -> halaman 413 berbahasa Indonesia, bukan halaman error mentah */
    public function test_permintaan_melebihi_post_max_size_menampilkan_halaman_413_yang_jelas(): void
    {
        $admin = $this->makeSuperAdmin();
        $category = $this->makeCategory('Kategori 413 QA');

        $response = $this->actingAs($admin)->call(
            'POST',
            route('admin.products.store'),
            [
                'name' => 'Produk Unggah Raksasa QA',
                'category_id' => $category->id,
                'price' => 10000,
                'status' => Product::STATUS_DRAFT,
            ],
            [],
            [],
            ['CONTENT_LENGTH' => (string) (1024 * 1024 * 1024)],
        );

        $response->assertStatus(413);
        $response->assertSee('413');
        $response->assertSee('Ukuran Unggahan Terlalu Besar');
        $response->assertSee('maksimal 5 MB', false);
        $this->assertSame(0, Product::count());
    }

    /** Unggahan gagal karena batas PHP (UPLOAD_ERR_INI_SIZE) -> pesan Indonesia yang jelas */
    public function test_unggahan_gagal_karena_batas_php_menampilkan_pesan_yang_jelas(): void
    {
        $admin = $this->makeSuperAdmin();
        $category = $this->makeCategory('Kategori Unggah QA');

        $file = new UploadedFile(__FILE__, 'foto-besar.jpg', 'image/jpeg', UPLOAD_ERR_INI_SIZE, true);

        $response = $this->actingAs($admin)
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), [
                'name' => 'Produk Foto Gagal Unggah QA',
                'category_id' => $category->id,
                'price' => 10000,
                'status' => Product::STATUS_DRAFT,
                'image' => $file,
            ]);

        $response->assertRedirect(route('admin.products.create'));
        $response->assertSessionHasErrors(['image']);

        $errors = session('errors');
        $this->assertNotNull($errors);
        $this->assertStringContainsString('Foto gagal diunggah', (string) $errors->first('image'));
        $this->assertSame(0, Product::count());
    }

    /** Form produk membawa penjaga ukuran 5 MB di browser sebelum berkas dikirim */
    public function test_form_produk_memiliki_penjaga_ukuran_berkas_5_mb(): void
    {
        $admin = $this->makeSuperAdmin();

        $response = $this->actingAs($admin)->get(route('admin.products.create'));

        $response->assertOk();
        $response->assertSee('data-max-size="5242880"', false);
        $response->assertSee('id="image-size-error"', false);
        $response->assertSee('Ukuran foto melebihi 5 MB', false);
    }
}

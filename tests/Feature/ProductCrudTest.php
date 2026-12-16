<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesQaData;
use Tests\TestCase;

/**
 * Uji CRUD produk, validasi kanal/unggulan, dan upload foto.
 *
 * Pemetaan kasus: TC-08, TC-09, TC-10, TC-12, TC-22, TC-23a, TC-23b, TC-39,
 * TC-40, TC-41, TC-42, TC-44, TC-45, TC-47, TC-61, TC-68.
 */
class ProductCrudTest extends TestCase
{
    use CreatesQaData, RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function basePayload(Category $category, array $overrides = []): array
    {
        return array_merge([
            'name' => 'Produk QA '.Str::random(5),
            'category_id' => $category->id,
            'description' => 'Deskripsi QA',
            'price' => 10000,
            'status' => 'draft',
        ], $overrides);
    }

    /** TC-08 */
    public function test_tc08_operator_dapat_menambah_produk(): void
    {
        $group = $this->makeBusinessGroup();
        $operator = $this->makeOperator($group);
        $category = $this->makeCategory();

        $this->actingAs($operator)->post('/admin/products', $this->basePayload($category, [
            'name' => 'Produk Baru TC08',
            'whatsapp_number' => '081234567890',
        ]))->assertRedirect(route('admin.products.index'));

        $product = Product::where('name', 'Produk Baru TC08')->firstOrFail();
        $this->assertSame((int) $group->id, (int) $product->business_group_id);
        $this->assertSame((int) $operator->id, (int) $product->created_by);
        $this->assertSame(Product::STATUS_DRAFT, $product->status);
    }

    /** TC-09 */
    public function test_tc09_harga_negatif_ditolak_dan_data_tidak_berubah(): void
    {
        $group = $this->makeBusinessGroup();
        $operator = $this->makeOperator($group);
        $category = $this->makeCategory();

        // Create dengan harga negatif: ditolak & tidak ada baris baru.
        $this->actingAs($operator)->post('/admin/products', $this->basePayload($category, [
            'name' => 'Produk Harga Negatif TC09',
            'price' => -15000,
        ]))->assertSessionHasErrors([
            'price' => 'Harga produk tidak boleh negatif (minimal Rp0).',
        ]);

        $this->assertSame(0, Product::where('name', 'Produk Harga Negatif TC09')->count());

        // Update ke harga negatif: ditolak & harga lama tidak berubah.
        $product = $this->makeProduct($operator, $category, $group, [
            'name' => 'Produk Harga Tetap TC09',
            'price' => 25000,
        ]);

        $this->actingAs($operator)->put("/admin/products/{$product->id}", $this->basePayload($category, [
            'name' => 'Produk Harga Tetap TC09',
            'price' => '-1',
        ]))->assertSessionHasErrors('price');

        $this->assertSame('25000.00', $product->fresh()->price);
    }

    /** TC-10 */
    public function test_tc10_operator_mengubah_status_ke_draft_menyembunyikan_produk(): void
    {
        $group = $this->makeBusinessGroup();
        $operator = $this->makeOperator($group);
        $category = $this->makeCategory();

        $product = $this->makeProduct($operator, $category, $group, [
            'name' => 'Produk Status TC10',
            'status' => Product::STATUS_ACTIVE,
            'image' => 'https://placehold.co/600x400.png',
            'whatsapp_number' => '6281234567890',
        ]);

        $this->get('/')->assertOk()->assertSee('Produk Status TC10');

        $this->actingAs($operator)->put("/admin/products/{$product->id}", $this->basePayload($category, [
            'name' => 'Produk Status TC10',
            'status' => 'Draft',
        ]))->assertRedirect(route('admin.products.index'));

        $this->assertSame(Product::STATUS_DRAFT, $product->fresh()->status);
        $this->get('/')->assertOk()->assertDontSee('Produk Status TC10');
        $this->get('/produk/'.$product->slug)->assertNotFound();
    }

    /** TC-12 */
    public function test_tc12_operator_menandai_produk_unggulan(): void
    {
        $group = $this->makeBusinessGroup();
        $operator = $this->makeOperator($group);
        $category = $this->makeCategory();

        $product = $this->makeProduct($operator, $category, $group, [
            'name' => 'Produk Unggulan TC12',
            'status' => Product::STATUS_ACTIVE,
            'image' => 'https://placehold.co/600x400.png',
            'whatsapp_number' => '6281234567890',
            'featured' => false,
        ]);

        $this->actingAs($operator)->put("/admin/products/{$product->id}", $this->basePayload($category, [
            'name' => 'Produk Unggulan TC12',
            'status' => 'active',
            'featured' => 1,
        ]))->assertSessionHasNoErrors();

        $this->assertTrue((bool) $product->fresh()->featured);

        $response = $this->get('/');
        $response->assertOk();
        $this->assertContains(
            'Produk Unggulan TC12',
            collect($response->viewData('featuredProducts'))->pluck('name')->all()
        );
    }

    /** TC-22 */
    public function test_tc22_tautan_shopee_tidak_diizinkan_ditolak(): void
    {
        $operator = $this->makeOperator();
        $category = $this->makeCategory();

        foreach (['https://example.com/produk', 'http://shopee.co.id/produk-x'] as $url) {
            $name = 'Produk Shopee Invalid '.Str::random(4);

            $this->actingAs($operator)->post('/admin/products', $this->basePayload($category, [
                'name' => $name,
                'shopee_url' => $url,
            ]))->assertSessionHasErrors('shopee_url');

            $this->assertNull(Product::where('name', $name)->first());
        }
    }

    /** TC-39 */
    public function test_tc39_tautan_shopee_short_link_valid_diterima(): void
    {
        $operator = $this->makeOperator();
        $category = $this->makeCategory();

        $this->actingAs($operator)->post('/admin/products', $this->basePayload($category, [
            'name' => 'Produk Short Link TC39',
            'shopee_url' => 'https://shope.ee/abc123',
        ]))->assertSessionHasNoErrors();

        $product = Product::where('name', 'Produk Short Link TC39')->firstOrFail();
        $this->assertSame('https://shope.ee/abc123', $product->shopee_url);
    }

    /** TC-40 */
    public function test_tc40_draft_dengan_data_belum_lengkap_tersimpan_dan_tidak_publik(): void
    {
        $operator = $this->makeOperator();
        $category = $this->makeCategory();

        $this->actingAs($operator)->post('/admin/products', $this->basePayload($category, [
            'name' => 'Draft Tak Lengkap TC40',
            'price' => 0,
            'status' => 'draft',
        ]))->assertSessionHasNoErrors();

        $product = Product::where('name', 'Draft Tak Lengkap TC40')->firstOrFail();
        $this->assertSame(Product::STATUS_DRAFT, $product->status);
        $this->assertNull($product->image);
        $this->assertNull($product->whatsapp_number);
        $this->assertNull($product->shopee_url);

        $this->get('/')->assertOk()->assertDontSee('Draft Tak Lengkap TC40');
        $this->get('/produk/'.$product->slug)->assertNotFound();
        $this->get('/produk/'.$product->slug.'/beli/whatsapp')->assertNotFound();
    }

    /** TC-41 */
    public function test_tc41_publikasi_aktif_tanpa_foto_atau_kanal_ditolak(): void
    {
        $operator = $this->makeOperator();
        $category = $this->makeCategory();

        // Aktif tanpa foto dan tanpa kanal.
        $this->actingAs($operator)->post('/admin/products', $this->basePayload($category, [
            'name' => 'Aktif Tanpa Foto TC41',
            'status' => 'active',
        ]))->assertSessionHasErrors(['image', 'status']);

        // Aktif dengan foto tetapi tanpa kanal valid.
        $withImage = $this->basePayload($category, [
            'name' => 'Aktif Tanpa Kanal TC41',
            'status' => 'active',
            'image' => UploadedFile::fake()->image('foto.png', 400, 300),
        ]);
        $this->actingAs($operator)->post('/admin/products', $withImage)
            ->assertSessionHasErrors('status');

        $this->assertNull(Product::where('name', 'Aktif Tanpa Foto TC41')->first());
        $this->assertNull(Product::where('name', 'Aktif Tanpa Kanal TC41')->first());
    }

    /** TC-42 */
    public function test_tc42_super_admin_menandai_produk_aktif_sebagai_unggulan(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $category = $this->makeCategory();
        $group = $this->makeBusinessGroup();

        $product = $this->makeProduct($superAdmin, $category, $group, [
            'name' => 'Unggulan Admin TC42',
            'status' => Product::STATUS_ACTIVE,
            'image' => 'https://placehold.co/600x400.png',
            'whatsapp_number' => '6281234567890',
            'featured' => false,
        ]);

        $this->actingAs($superAdmin)->put("/admin/products/{$product->id}", $this->basePayload($category, [
            'name' => 'Unggulan Admin TC42',
            'status' => 'active',
            'featured' => 1,
            'business_group_id' => $group->id,
        ]))->assertSessionHasNoErrors();

        $this->assertTrue((bool) $product->fresh()->featured);

        $response = $this->get('/');
        $this->assertContains(
            'Unggulan Admin TC42',
            collect($response->viewData('featuredProducts'))->pluck('name')->all()
        );
    }

    /** TC-23a */
    public function test_tc23a_upload_foto_lebih_dari_5mb_ditolak(): void
    {
        $operator = $this->makeOperator();
        $category = $this->makeCategory();

        $this->actingAs($operator)->post('/admin/products', $this->basePayload($category, [
            'name' => 'Foto Kebesaran TC23a',
            // CATATAN: build PHP pengujian ini mengaktifkan GD tanpa dukungan JPEG/WebP
            // (hanya PNG), sehingga berkas contoh dibuat sebagai PNG agar tidak
            // bergantung pada imagejpeg().
            'image' => UploadedFile::fake()->image('besar.png', 800, 600)->size(6000),
        ]))->assertSessionHasErrors('image');

        $this->assertNull(Product::where('name', 'Foto Kebesaran TC23a')->first());
    }

    /** TC-23b */
    public function test_tc23b_upload_foto_dalam_batas_tersimpan(): void
    {
        Storage::fake('public');
        $operator = $this->makeOperator();
        $category = $this->makeCategory();

        $this->actingAs($operator)->post('/admin/products', $this->basePayload($category, [
            'name' => 'Foto Dalam Batas TC23b',
            'image' => UploadedFile::fake()->image('foto.png', 800, 600)->size(2048),
        ]))->assertSessionHasNoErrors();

        $product = Product::where('name', 'Foto Dalam Batas TC23b')->firstOrFail();
        $this->assertNotNull($product->image);
        Storage::disk('public')->assertExists($product->image);

        // CATATAN: kode hanya menyimpan berkas (store) TANPA resize/kompresi otomatis
        // seperti yang disebut SRS NFR-08; lihat HASIL_PENGUJIAN.md.
    }

    /** TC-44 */
    public function test_tc44_ubah_nama_produk_tidak_mengubah_slug(): void
    {
        $group = $this->makeBusinessGroup();
        $operator = $this->makeOperator($group);
        $category = $this->makeCategory();

        $product = $this->makeProduct($operator, $category, $group, [
            'name' => 'Nama Awal TC44',
            'status' => Product::STATUS_ACTIVE,
            'image' => 'https://placehold.co/600x400.png',
            'whatsapp_number' => '6281234567890',
        ]);
        $slugAwal = $product->slug;

        $this->actingAs($operator)->put("/admin/products/{$product->id}", $this->basePayload($category, [
            'name' => 'Nama Baru TC44',
            'status' => 'active',
        ]))->assertRedirect(route('admin.products.index'));

        $product->refresh();
        $this->assertSame('Nama Baru TC44', $product->name);
        $this->assertSame($slugAwal, $product->slug);

        // URL slug lama tetap mengarah ke detail produk yang sama.
        $this->get('/produk/'.$slugAwal)
            ->assertOk()
            ->assertSee('Nama Baru TC44');
    }

    /** TC-45 */
    public function test_tc45_normalisasi_dan_validasi_nomor_whatsapp(): void
    {
        $operator = $this->makeOperator();
        $category = $this->makeCategory();

        // Bentuk lokal 08... disimpan sebagai 628...
        $this->actingAs($operator)->post('/admin/products', $this->basePayload($category, [
            'name' => 'WA Lokal TC45',
            'whatsapp_number' => '081234567890',
        ]))->assertSessionHasNoErrors();
        $this->assertSame('6281234567890', Product::where('name', 'WA Lokal TC45')->firstOrFail()->whatsapp_number);

        // Bentuk +62... dinormalisasi tanpa substitusi awalan 0.
        $this->actingAs($operator)->post('/admin/products', $this->basePayload($category, [
            'name' => 'WA Plus TC45',
            'whatsapp_number' => '+6281234567890',
        ]))->assertSessionHasNoErrors();
        $this->assertSame('6281234567890', Product::where('name', 'WA Plus TC45')->firstOrFail()->whatsapp_number);

        // Nomor terlalu pendek dan teks acak ditolak.
        foreach (['081', 'teks acak'] as $invalid) {
            $name = 'WA Invalid TC45 '.Str::random(4);
            $this->actingAs($operator)->post('/admin/products', $this->basePayload($category, [
                'name' => $name,
                'whatsapp_number' => $invalid,
            ]))->assertSessionHasErrors('whatsapp_number');
            $this->assertNull(Product::where('name', $name)->first());
        }
    }

    /** TC-47 */
    public function test_tc47_upload_dengan_mime_tidak_diizinkan_ditolak(): void
    {
        $operator = $this->makeOperator();
        $category = $this->makeCategory();

        $this->actingAs($operator)->post('/admin/products', $this->basePayload($category, [
            'name' => 'PDF Samaran TC47',
            'image' => UploadedFile::fake()->create('dokumen.jpg', 100, 'application/pdf'),
        ]))->assertSessionHasErrors('image');

        $this->assertNull(Product::where('name', 'PDF Samaran TC47')->first());
    }

    /** TC-61 | URL Shopee dengan userinfo/domain mirip/subdomain asing ditolak */
    public function test_tc61_tautan_shopee_menipu_ditolak(): void
    {
        $operator = $this->makeOperator();
        $category = $this->makeCategory();

        $urlsMenipu = [
            // Kredensial pada authority: host tujuan sebenarnya `evil.example`.
            'https://shopee.co.id@evil.example/produk',
            // Domain mirip (suffix attack), bukan allowlist.
            'https://shopee.co.id.evil.example/produk',
            // Subdomain yang tidak terdaftar pada allowlist.
            'https://sub.shopee.co.id/produk',
        ];

        foreach ($urlsMenipu as $url) {
            $name = 'Produk Shopee Menipu TC61 '.Str::random(4);

            $this->actingAs($operator)->post('/admin/products', $this->basePayload($category, [
                'name' => $name,
                'shopee_url' => $url,
            ]))->assertSessionHasErrors('shopee_url');

            $this->assertNull(Product::where('name', $name)->first());
        }
    }

    /** TC-68 | Field WhatsApp/Shopee berformat invalid ditolak walau status Draft */
    public function test_tc68_field_whatsapp_dan_shopee_invalid_pada_draft_ditolak(): void
    {
        $operator = $this->makeOperator();
        $category = $this->makeCategory();

        $this->actingAs($operator)->post('/admin/products', $this->basePayload($category, [
            'name' => 'Draft WA Invalid TC68',
            'status' => 'draft',
            'whatsapp_number' => '12345',
        ]))->assertSessionHasErrors('whatsapp_number');

        $this->actingAs($operator)->post('/admin/products', $this->basePayload($category, [
            'name' => 'Draft Shopee Invalid TC68',
            'status' => 'draft',
            'shopee_url' => 'https://example.com/produk',
        ]))->assertSessionHasErrors('shopee_url');

        $this->assertSame(0, Product::whereIn('name', [
            'Draft WA Invalid TC68',
            'Draft Shopee Invalid TC68',
        ])->count());
    }
}

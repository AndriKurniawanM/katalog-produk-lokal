<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\PurchaseClick;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesQaData;
use Tests\TestCase;

/**
 * White-box WB-01..WB-08 (aturan setPrice/setStatus SRS yang di aplikasi
 * ditegakkan lewat ProductStoreRequest) dan WB-21..WB-23 (PurchaseRedirectController).
 */
class WhiteBoxProductGuardTest extends TestCase
{
    use CreatesQaData;
    use RefreshDatabase;

    private function payload(Category $category, array $overrides = []): array
    {
        return array_merge([
            'category_id' => $category->id,
            'name' => 'Produk Uji '.uniqid(),
            'description' => 'Deskripsi uji white-box',
            'price' => 10000,
            'status' => Product::STATUS_DRAFT,
            'whatsapp_number' => '',
            'shopee_url' => '',
        ], $overrides);
    }

    /** WB-01 | setPrice() jalur P1: price = -1000 ditolak, data tidak tersimpan */
    public function test_w_b_01_setprice_negatif_ditolak(): void
    {
        $operator = $this->makeOperator();
        $category = $this->makeCategory();

        $this->actingAs($operator)
            ->post('/admin/products', $this->payload($category, [
                'name' => 'Produk Harga Negatif',
                'price' => -1000,
            ]))
            ->assertSessionHasErrors('price');

        $this->assertDatabaseMissing('products', ['name' => 'Produk Harga Negatif']);
    }

    /** WB-02 | setPrice() jalur P2: price = 0 diterima dan tersimpan 0.00 */
    public function test_w_b_02_setprice_nol_diterima(): void
    {
        $operator = $this->makeOperator();
        $category = $this->makeCategory();

        $this->actingAs($operator)
            ->post('/admin/products', $this->payload($category, [
                'name' => 'Produk Harga Nol',
                'price' => 0,
            ]))
            ->assertSessionHasNoErrors();

        $product = Product::where('name', 'Produk Harga Nol')->firstOrFail();
        $this->assertSame('0.00', $product->price);
    }

    /** WB-03 | setPrice() jalur P1 batas: price = -0.01 ditolak */
    public function test_w_b_03_setprice_batas_negatif_ditolak(): void
    {
        $operator = $this->makeOperator();
        $category = $this->makeCategory();

        $this->actingAs($operator)
            ->post('/admin/products', $this->payload($category, [
                'name' => 'Produk Batas Negatif',
                'price' => -0.01,
            ]))
            ->assertSessionHasErrors('price');

        $this->assertDatabaseMissing('products', ['name' => 'Produk Batas Negatif']);
    }

    /** WB-04 | setStatus() jalur P1: status "Pending" tidak valid */
    public function test_w_b_04_setstatus_tidak_valid_ditolak(): void
    {
        $operator = $this->makeOperator();
        $category = $this->makeCategory();

        $this->actingAs($operator)
            ->post('/admin/products', $this->payload($category, [
                'name' => 'Produk Status Pending',
                'status' => 'Pending',
            ]))
            ->assertSessionHasErrors('status');

        $this->assertDatabaseMissing('products', ['name' => 'Produk Status Pending']);
    }

    /** WB-05 | setStatus() jalur P2: Draft & Arsip boleh tanpa foto dan kanal */
    public function test_w_b_05_setstatus_draft_dan_arsip_boleh_tanpa_foto_kanal(): void
    {
        $operator = $this->makeOperator();
        $category = $this->makeCategory();

        $this->actingAs($operator)
            ->post('/admin/products', $this->payload($category, [
                'name' => 'Produk Draft Tanpa Foto',
                'status' => Product::STATUS_DRAFT,
            ]))
            ->assertSessionHasNoErrors();

        $this->actingAs($operator)
            ->post('/admin/products', $this->payload($category, [
                'name' => 'Produk Arsip Tanpa Foto',
                'status' => Product::STATUS_ARCHIVED,
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('products', ['name' => 'Produk Draft Tanpa Foto', 'status' => Product::STATUS_DRAFT]);
        $this->assertDatabaseHas('products', ['name' => 'Produk Arsip Tanpa Foto', 'status' => Product::STATUS_ARCHIVED]);
    }

    /** WB-06 | setStatus() jalur P3: Aktif tanpa foto (kanal ada) -> error foto */
    public function test_w_b_06_setstatus_aktif_tanpa_foto_ditolak(): void
    {
        Storage::fake('public');
        $operator = $this->makeOperator();
        $category = $this->makeCategory();

        $this->actingAs($operator)
            ->post('/admin/products', $this->payload($category, [
                'name' => 'Produk Aktif Tanpa Foto',
                'status' => Product::STATUS_ACTIVE,
                'whatsapp_number' => '081234567890',
                'image' => null,
            ]))
            ->assertSessionHasErrors('image');

        $this->assertDatabaseMissing('products', ['name' => 'Produk Aktif Tanpa Foto']);
    }

    /** WB-07 | setStatus() jalur P4: Aktif dengan foto tapi tanpa kanal -> error status */
    public function test_w_b_07_setstatus_aktif_tanpa_kanal_ditolak(): void
    {
        Storage::fake('public');
        $operator = $this->makeOperator();
        $category = $this->makeCategory();

        $this->actingAs($operator)
            ->post('/admin/products', $this->payload($category, [
                'name' => 'Produk Aktif Tanpa Kanal',
                'status' => Product::STATUS_ACTIVE,
                'image' => UploadedFile::fake()->image('foto.png', 800, 600),
            ]))
            ->assertSessionHasErrors('status');

        $this->assertDatabaseMissing('products', ['name' => 'Produk Aktif Tanpa Kanal']);
    }

    /** WB-08 | setStatus() jalur P5: Aktif dengan foto + kanal -> tersimpan */
    public function test_w_b_08_setstatus_aktif_lengkap_tersimpan(): void
    {
        Storage::fake('public');
        $operator = $this->makeOperator();
        $category = $this->makeCategory();

        $this->actingAs($operator)
            ->post('/admin/products', $this->payload($category, [
                'name' => 'Produk Aktif Lengkap',
                'status' => Product::STATUS_ACTIVE,
                'whatsapp_number' => '081234567890',
                'image' => UploadedFile::fake()->image('foto.png', 800, 600),
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('products', ['name' => 'Produk Aktif Lengkap', 'status' => Product::STATUS_ACTIVE]);
    }

    /** WB-21 | redirect() jalur P1: produk Draft/Arsip -> 404, tanpa klik tercatat */
    public function test_w_b_21_redirect_produk_non_aktif_404_tanpa_klik(): void
    {
        $group = $this->makeBusinessGroup();
        $operator = $this->makeOperator($group);
        $category = $this->makeCategory();

        $draft = $this->makeProduct($operator, $category, $group, [
            'name' => 'Draft Redirect',
            'status' => Product::STATUS_DRAFT,
            'whatsapp_number' => '081234567890',
        ]);
        $archived = $this->makeProduct($operator, $category, $group, [
            'name' => 'Arsip Redirect',
            'status' => Product::STATUS_ARCHIVED,
            'whatsapp_number' => '081234567890',
        ]);

        $this->get('/produk/'.$draft->slug.'/beli/whatsapp')->assertNotFound();
        $this->get('/produk/'.$archived->slug.'/beli/whatsapp')->assertNotFound();

        $this->assertSame(0, PurchaseClick::count());
    }

    /** WB-22 | redirect() jalur P2: Aktif tetapi kanal kosong / tidak didukung -> 404 */
    public function test_w_b_22_redirect_kanal_kosong_atau_tidak_didukung_404(): void
    {
        $group = $this->makeBusinessGroup();
        $operator = $this->makeOperator($group);
        $category = $this->makeCategory();

        $product = $this->makeProduct($operator, $category, $group, [
            'name' => 'Aktif Tanpa Kanal',
            'status' => Product::STATUS_ACTIVE,
            'shopee_url' => '',
        ]);

        $this->get('/produk/'.$product->slug.'/beli/shopee')->assertNotFound();
        $this->get('/produk/'.$product->slug.'/beli/lainnya')->assertNotFound();

        $this->assertSame(0, PurchaseClick::count());
    }

    /** WB-23 | redirect() jalur P3: Aktif + WA valid -> redirect wa.me dan 1 klik tercatat */
    public function test_w_b_23_redirect_wa_valid_mencatat_satu_klik(): void
    {
        $group = $this->makeBusinessGroup();
        $operator = $this->makeOperator($group);
        $category = $this->makeCategory();

        $product = $this->makeProduct($operator, $category, $group, [
            'name' => 'Aktif WA Valid',
            'status' => Product::STATUS_ACTIVE,
            'whatsapp_number' => '081234567890',
        ]);

        $response = $this->get('/produk/'.$product->slug.'/beli/whatsapp');
        $response->assertRedirect();
        $this->assertStringContainsString('wa.me/6281234567890', (string) $response->headers->get('Location'));

        $this->assertDatabaseHas('purchase_clicks', [
            'product_id' => $product->id,
            'channel' => 'whatsapp',
        ]);
        $this->assertSame(1, PurchaseClick::where('product_id', $product->id)->count());
        $this->assertNotNull(PurchaseClick::first()->clicked_at);
    }
}

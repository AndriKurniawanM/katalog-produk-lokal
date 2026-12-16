<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\PurchaseClick;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesQaData;
use Tests\TestCase;

/**
 * Gray-box katalog: pencatatan klik kanal (FR-05, FR-06, FR-14, BR-06, BR-09,
 * BR-10, BR-17) dan aturan unggulan × status (FR-12, TC-55).
 *
 * Pemetaan kasus: TC-06, TC-15, TC-21, TC-46, TC-55, TC-62, TC-70.
 */
class PublicPurchaseTest extends TestCase
{
    use CreatesQaData;
    use RefreshDatabase;

    /** TC-06 | Klik Shopee: redirect ke Shopee dan tercatat satu klik */
    public function test_t_c_06_klik_shopee_redirect_dan_catat_klik(): void
    {
        $product = $this->makeProduct(null, null, null, [
            'name' => 'Produk Shopee QA',
            'status' => Product::STATUS_ACTIVE,
            'shopee_url' => 'https://shopee.co.id/produk-qa',
        ]);

        $response = $this->get('/produk/'.$product->slug.'/beli/shopee');
        $response->assertRedirect();
        $this->assertSame('https://shopee.co.id/produk-qa', $response->headers->get('Location'));

        $this->assertDatabaseHas('purchase_clicks', [
            'product_id' => $product->id,
            'channel' => 'shopee',
        ]);
        $this->assertSame(1, PurchaseClick::where('product_id', $product->id)->count());
    }

    /** TC-15 | Pencatatan purchase_clicks dengan channel lowercase */
    public function test_t_c_15_pencatatan_klik_channel_lowercase(): void
    {
        $product = $this->makeProduct(null, null, null, [
            'name' => 'Produk Klik QA',
            'status' => Product::STATUS_ACTIVE,
            'whatsapp_number' => '081234567890',
        ]);

        $this->get('/produk/'.$product->slug.'/beli/whatsapp')->assertRedirect();

        $click = PurchaseClick::where('product_id', $product->id)->firstOrFail();
        $this->assertSame('whatsapp', $click->channel);
        $this->assertNotNull($click->clicked_at);
    }

    /** TC-21 | Produk tanpa/invalid tautan: tombol Shopee disembunyikan & redirect ditolak */
    public function test_t_c_21_tombol_shopee_disembunyikan_dan_redirect_ditolak(): void
    {
        $tanpaTautan = $this->makeProduct(null, null, null, [
            'name' => 'Produk Tanpa Shopee',
            'status' => Product::STATUS_ACTIVE,
            'shopee_url' => null,
        ]);

        $this->get('/produk/'.$tanpaTautan->slug)
            ->assertOk()
            ->assertDontSee('Beli di Shopee');
        $this->get('/produk/'.$tanpaTautan->slug.'/beli/shopee')->assertNotFound();

        // Tautan host di luar allowlist (dibuat langsung agar tersimpan):
        $invalid = $this->makeProduct(null, null, null, [
            'name' => 'Produk Shopee Invalid',
            'status' => Product::STATUS_ACTIVE,
            'shopee_url' => 'https://example.com/produk',
        ]);
        $this->get('/produk/'.$invalid->slug.'/beli/shopee')->assertNotFound();

        $this->assertSame(0, PurchaseClick::count());
    }

    /** TC-46 | Redirect WA valid: URL wa.me ternormalisasi, pesan benar, satu klik */
    public function test_t_c_46_redirect_whatsapp_ternormalisasi_dan_catat_klik(): void
    {
        $product = $this->makeProduct(null, null, null, [
            'name' => 'Produk WA Normal',
            'status' => Product::STATUS_ACTIVE,
            'price' => 15000,
            'whatsapp_number' => '081234567890',
        ]);

        $response = $this->get('/produk/'.$product->slug.'/beli/whatsapp');
        $response->assertRedirect();

        $location = urldecode((string) $response->headers->get('Location'));
        $this->assertStringContainsString('https://wa.me/6281234567890', $location);
        $this->assertStringContainsString('Produk WA Normal', $location);

        $this->assertSame(1, PurchaseClick::where('product_id', $product->id)->count());
    }

    /** TC-62 | Channel pembelian tidak dikenal -> 404 dan tidak ada event klik */
    public function test_t_c_62_channel_tidak_dikenal_ditolak_tanpa_klik(): void
    {
        $product = $this->makeProduct(null, null, null, [
            'name' => 'Produk Kanal Asing QA',
            'status' => Product::STATUS_ACTIVE,
            'whatsapp_number' => '6281234567890',
            'shopee_url' => 'https://shopee.co.id/produk-qa',
        ]);

        foreach (['tokopedia', 'tiktok', 'unknown', 'WHATSAPP-X'] as $channel) {
            $this->get('/produk/'.$product->slug.'/beli/'.$channel)->assertNotFound();
        }

        // Tidak ada event klik tersimpan untuk channel yang tidak dikenal.
        $this->assertSame(0, PurchaseClick::count());

        // Kontrol: channel yang sah tetap bekerja (1 klik per permintaan).
        $this->get('/produk/'.$product->slug.'/beli/whatsapp')->assertRedirect();
        $this->assertSame(1, PurchaseClick::count());
    }

    /**
     * TC-70 | Kegagalan validasi redirect kanal tidak menyimpan event klik.
     *
     * Data kanal yang tersimpan langsung ke database (tidak lewat form) dipakai
     * untuk memastikan redirect divalidasi ulang saat klik, bukan hanya saat input.
     */
    public function test_t_c_70_kegagalan_validasi_redirect_tidak_menyimpan_klik(): void
    {
        // Nomor WA ada isinya tetapi formatnya tidak sah.
        $waInvalid = $this->makeProduct(null, null, null, [
            'name' => 'Produk WA Invalid QA',
            'status' => Product::STATUS_ACTIVE,
            'whatsapp_number' => '12345abc',
        ]);

        $this->get('/produk/'.$waInvalid->slug.'/beli/whatsapp')->assertNotFound();

        // URL Shopee dengan skema non-https dan host di luar allowlist.
        $shopeeInvalid = $this->makeProduct(null, null, null, [
            'name' => 'Produk Shopee Invalid QA',
            'status' => Product::STATUS_ACTIVE,
            'shopee_url' => 'http://shopee.co.id/produk-qa',
        ]);

        $this->get('/produk/'.$shopeeInvalid->slug.'/beli/shopee')->assertNotFound();

        $this->assertSame(0, PurchaseClick::count());
        $this->assertSame(0, PurchaseClick::where('product_id', $waInvalid->id)->count());
        $this->assertSame(0, PurchaseClick::where('product_id', $shopeeInvalid->id)->count());
    }

    /** TC-55 | Draft berfeatured tidak tampil; setelah Aktif baru muncul di unggulan */
    public function test_t_c_55_featured_mengikuti_status(): void
    {
        $group = $this->makeBusinessGroup();
        $operator = $this->makeOperator($group);
        $category = $this->makeCategory();

        $product = $this->makeProduct($operator, $category, $group, [
            'name' => 'Produk Featured QA',
            'status' => Product::STATUS_DRAFT,
            'featured' => true,
            'image' => 'https://placehold.co/600x400.png',
            'whatsapp_number' => '6281234567890',
        ]);

        // Saat Draft: tidak tampil di katalog maupun unggulan.
        $this->get('/')->assertOk()->assertDontSee('Produk Featured QA');

        // Ubah ke Aktif.
        $this->actingAs($operator)
            ->put('/admin/products/'.$product->id, [
                'category_id' => $category->id,
                'name' => 'Produk Featured QA',
                'description' => 'Deskripsi',
                'price' => 10000,
                'status' => Product::STATUS_ACTIVE,
                'featured' => 1,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(Product::STATUS_ACTIVE, $product->fresh()->status);

        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('Produk Featured QA');
        $this->assertContains(
            'Produk Featured QA',
            collect($response->viewData('featuredProducts'))->pluck('name')->all()
        );
    }
}

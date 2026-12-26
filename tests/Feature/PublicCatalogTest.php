<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductView;
use App\Models\PurchaseClick;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesQaData;
use Tests\TestCase;

/**
 * Black-box + gray-box untuk katalog publik (FR-01..FR-06, FR-14, BR-01..BR-03,
 * BR-12, BR-17, BR-18). Tidak ada autentikasi.
 */
class PublicCatalogTest extends TestCase
{
    use CreatesQaData;
    use RefreshDatabase;

    /** TC-01 | Melihat katalog: hanya produk aktif yang tampil */
    public function test_t_c_01_katalog_hanya_menampilkan_produk_aktif(): void
    {
        $this->makeProduct(null, null, null, [
            'name' => 'Keripik Pisang QA',
            'status' => Product::STATUS_ACTIVE,
        ]);
        $this->makeProduct(null, null, null, [
            'name' => 'Produk Draft Rahasia',
            'status' => Product::STATUS_DRAFT,
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Keripik Pisang QA');
        $response->assertDontSee('Produk Draft Rahasia');
    }

    /** TC-02 | Mencari produk dengan kata kunci "keripik" */
    public function test_t_c_02_pencarian_kata_kunci_menampilkan_produk_cocok(): void
    {
        $this->makeProduct(null, null, null, ['name' => 'Keripik Singkong Pedas']);
        $this->makeProduct(null, null, null, ['name' => 'Sabun Mandi Wangi']);

        $response = $this->get('/?q=keripik');

        $response->assertOk();
        $response->assertSee('Keripik Singkong Pedas');
        $response->assertDontSee('Sabun Mandi Wangi');
    }

    /** TC-03 | Filter kategori Makanan + urut harga terendah */
    public function test_t_c_03_filter_kategori_dan_urut_harga_terendah(): void
    {
        $makanan = $this->makeCategory('Makanan');
        $lainnya = $this->makeCategory('Lainnya');

        $mahal = $this->makeProduct(null, $makanan, null, ['name' => 'Makanan Mahal', 'price' => 20000]);
        $murah = $this->makeProduct(null, $makanan, null, ['name' => 'Makanan Murah', 'price' => 10000]);
        $this->makeProduct(null, $lainnya, null, ['name' => 'Produk Lain Kategori', 'price' => 500]);

        $response = $this->get('/?category='.$makanan->id.'&sort=price_asc');

        $response->assertOk();
        $products = $response->viewData('products');
        $this->assertSame(['Makanan Murah', 'Makanan Mahal'], $products->pluck('name')->all());
        $response->assertDontSee('Produk Lain Kategori');
    }

    /** TC-04 | Lihat detail produk: detail lengkap tampil */
    public function test_t_c_04_detail_produk_lengkap(): void
    {
        $group = $this->makeBusinessGroup('Kelompok Detail QA');
        $category = $this->makeCategory('Kategori Detail QA');
        $product = $this->makeProduct(null, $category, $group, [
            'name' => 'Produk Detail QA',
            'description' => 'Deskripsi lengkap produk QA.',
            'price' => 25000,
            'status' => Product::STATUS_ACTIVE,
        ]);

        $response = $this->get('/produk/'.$product->slug);

        $response->assertOk();
        $response->assertSee('Detail Produk');
        $response->assertSee('Produk Detail QA');
        $response->assertSee('Deskripsi lengkap produk QA.');
        $response->assertSee('Kategori Detail QA');
        $response->assertSee('Kelompok Detail QA');
    }

    /** TC-05 | Klik WhatsApp dari detail: tombol tampil dan mengarah ke rute pembelian */
    public function test_t_c_05_tombol_whatsapp_tampil_dan_tertaut(): void
    {
        $product = $this->makeProduct(null, null, null, [
            'name' => 'Produk WA QA',
            'status' => Product::STATUS_ACTIVE,
            'whatsapp_number' => '081234567890',
        ]);

        $response = $this->get('/produk/'.$product->slug);
        $response->assertOk();
        $response->assertSee('Hubungi via WhatsApp');
        $response->assertSee('/produk/'.$product->slug.'/beli/whatsapp', false);
    }

    /** TC-14 | Statistik view bertambah setiap detail produk dibuka */
    public function test_t_c_14_view_bertambah_setiap_buka_detail(): void
    {
        $product = $this->makeProduct(null, null, null, ['status' => Product::STATUS_ACTIVE]);

        $this->get('/produk/'.$product->slug)->assertOk();
        $this->assertSame(1, ProductView::where('product_id', $product->id)->count());

        $this->get('/produk/'.$product->slug)->assertOk();
        $this->assertSame(2, ProductView::where('product_id', $product->id)->count());
    }

    /** TC-20 | Produk tidak ditemukan: katalog kosong saat kata kunci "xyz" */
    public function test_t_c_20_kata_kunci_tidak_ada_menampilkan_kondisi_kosong(): void
    {
        $this->makeProduct(null, null, null, ['name' => 'Produk Ada']);

        $response = $this->get('/?q=xyz');

        $response->assertOk();
        // CATATAN: teks aktual "Tidak ada produk yang sesuai dengan kriteria
        // pencarian Anda." (SRS mengharapkan frasa "Produk tidak ditemukan").
        $response->assertSee('Tidak ada produk yang sesuai dengan kriteria pencarian Anda.');
        $response->assertDontSee('Produk Ada');
    }

    /** TC-26 | Produk Arsip tidak tampil dan rute detail/redirect 404 */
    public function test_t_c_26_produk_arsip_tidak_tampil_dan_404(): void
    {
        $product = $this->makeProduct(null, null, null, [
            'name' => 'Produk Arsip QA',
            'status' => Product::STATUS_ARCHIVED,
            'whatsapp_number' => '081234567890',
        ]);

        $this->get('/')->assertOk()->assertDontSee('Produk Arsip QA');
        $this->get('/produk/'.$product->slug)->assertNotFound();
        $this->get('/produk/'.$product->slug.'/beli/whatsapp')->assertNotFound();
    }

    /** TC-43 | Produk Draft/Arsip: detail & redirect 404 tanpa log view/klik */
    public function test_t_c_43_draft_arsip_404_tanpa_log(): void
    {
        $draft = $this->makeProduct(null, null, null, [
            'name' => 'Draft QA',
            'status' => Product::STATUS_DRAFT,
            'whatsapp_number' => '081234567890',
        ]);
        $archived = $this->makeProduct(null, null, null, [
            'name' => 'Arsip QA',
            'status' => Product::STATUS_ARCHIVED,
            'whatsapp_number' => '081234567890',
        ]);

        foreach ([$draft, $archived] as $product) {
            $this->get('/produk/'.$product->slug)->assertNotFound();
            $this->get('/produk/'.$product->slug.'/beli/whatsapp')->assertNotFound();
        }

        $this->assertSame(0, ProductView::count());
        $this->assertSame(0, PurchaseClick::count());
    }

    /** TC-52 | Refresh halaman 2 kali -> tercatat 2 event view (bukan unik) */
    public function test_t_c_52_dua_kali_refresh_menghasilkan_dua_view(): void
    {
        $product = $this->makeProduct(null, null, null, ['status' => Product::STATUS_ACTIVE]);

        $this->get('/produk/'.$product->slug)->assertOk();
        $this->get('/produk/'.$product->slug)->assertOk();

        $this->assertSame(2, ProductView::where('product_id', $product->id)->count());
    }

    /** TC-53 | harga = 0 tampil "Gratis" pada detail */
    public function test_t_c_53_harga_nol_tampil_gratis(): void
    {
        $product = $this->makeProduct(null, null, null, [
            'name' => 'Produk Gratis QA',
            'price' => 0,
            'status' => Product::STATUS_ACTIVE,
        ]);

        $response = $this->get('/produk/'.$product->slug);

        $response->assertOk();
        $response->assertSee('Gratis');
        $response->assertDontSee('Rp0');
        $this->assertSame('0.00', $product->price);
    }

    /** TC-53 | harga = 0 tampil "Gratis" juga pada kartu katalog (unggulan & semua produk) */
    public function test_t_c_53_kartu_katalog_harga_nol_tampil_gratis(): void
    {
        $this->makeProduct(null, null, null, [
            'name' => 'Produk Gratis Kartu QA',
            'price' => 0,
            'status' => Product::STATUS_ACTIVE,
            'featured' => true,
        ]);
        $this->makeProduct(null, null, null, [
            'name' => 'Produk Berbayar Kartu QA',
            'price' => 15000,
            'status' => Product::STATUS_ACTIVE,
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Produk Gratis Kartu QA');
        $response->assertSee('Produk Berbayar Kartu QA');
        $response->assertSee('Gratis');
        $response->assertSee('Rp15.000');
        $response->assertDontSee('Rp0');
    }

    /** TC-56 | Pesan WhatsApp harga gratis -> "Harga: Gratis", bukan "Harga: Rp0" */
    public function test_t_c_56_pesan_whatsapp_harga_gratis(): void
    {
        $product = $this->makeProduct(null, null, null, [
            'name' => 'Produk Gratis WA',
            'price' => 0,
            'status' => Product::STATUS_ACTIVE,
            'whatsapp_number' => '081234567890',
        ]);

        $response = $this->get('/produk/'.$product->slug.'/beli/whatsapp');
        $response->assertRedirect();

        $location = urldecode((string) $response->headers->get('Location'));
        $this->assertStringContainsString('wa.me/6281234567890', $location);
        $this->assertStringContainsString('Harga: Gratis', $location);
        $this->assertStringNotContainsString('Harga: Rp0', $location);
    }

    /** TC-58 | description = NULL: detail tetap tampil tanpa deskripsi palsu */
    public function test_t_c_58_deskripsi_null_tetap_tampil(): void
    {
        $category = $this->makeCategory('Kategori Null QA');
        $group = $this->makeBusinessGroup('Kelompok Null QA');
        $product = $this->makeProduct(null, $category, $group, [
            'name' => 'Produk Tanpa Deskripsi',
            'status' => Product::STATUS_ACTIVE,
            'price' => 12000,
        ]);
        $product->description = null;
        $product->save();

        $response = $this->get('/produk/'.$product->slug);

        $response->assertOk();
        $response->assertSee('Produk Tanpa Deskripsi');
        $response->assertSee('Kategori Null QA');
        $response->assertSee('Kelompok Null QA');
        $response->assertSee('Tidak ada deskripsi tambahan untuk produk ini.');
    }
}

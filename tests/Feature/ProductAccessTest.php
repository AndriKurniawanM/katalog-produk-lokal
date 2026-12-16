<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductView;
use App\Models\PurchaseClick;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesQaData;
use Tests\TestCase;

/**
 * Uji pratinjau (FR-11), QR Code (FR-13), dan otorisasi lintas kelompok (BR-04).
 *
 * Pemetaan kasus: TC-11, TC-13, TC-29, TC-36, TC-59, TC-60, TC-63.
 */
class ProductAccessTest extends TestCase
{
    use CreatesQaData, RefreshDatabase;

    /** TC-11 */
    public function test_tc11_preview_tidak_mengubah_status_dan_jumlah_view(): void
    {
        $group = $this->makeBusinessGroup();
        $operator = $this->makeOperator($group);
        $category = $this->makeCategory();

        $product = $this->makeProduct($operator, $category, $group, [
            'name' => 'Produk Preview TC11',
            'description' => 'Deskripsi tersimpan.',
            'status' => Product::STATUS_ACTIVE,
            'image' => 'https://placehold.co/600x400.png',
            'whatsapp_number' => '6281234567890',
        ]);

        $response = $this->actingAs($operator)->post('/admin/products/preview', [
            'product_id' => $product->id,
            'name' => 'Nama Preview Belum Disimpan TC11',
            'description' => 'Deskripsi preview.',
            'price' => 25000,
            'category_id' => $category->id,
            'status' => 'draft',
            'whatsapp_number' => '6281234567890',
        ]);

        $response->assertOk();
        $response->assertSee('Mode Pratinjau');
        $response->assertSee('Nama Preview Belum Disimpan TC11');

        // Data tersimpan tidak berubah dan tidak ada event view baru.
        $product->refresh();
        $this->assertSame('Produk Preview TC11', $product->name);
        $this->assertSame(Product::STATUS_ACTIVE, $product->status);
        $this->assertSame(0, ProductView::where('product_id', $product->id)->count());
    }

    /** TC-63 | Preview dari form edit: tidak menambah product_views & status tetap */
    public function test_tc63_preview_dari_form_edit_tidak_menambah_view(): void
    {
        $group = $this->makeBusinessGroup('Kelompok Preview TC63');
        $operator = $this->makeOperator($group);
        $category = $this->makeCategory();

        $product = $this->makeProduct($operator, $category, $group, [
            'name' => 'Produk Preview TC63',
            'status' => Product::STATUS_ACTIVE,
            'image' => 'https://placehold.co/600x400.png',
            'whatsapp_number' => '6281234567890',
        ]);

        // Sudah ada satu view historis sebelum pratinjau dibuka.
        $this->makeView($product);

        // Form edit mengirim `_method=PUT`, sehingga request menjadi PUT
        // admin/products/preview (lihat catatan pada routes/web.php).
        $preview = $this->actingAs($operator)->put('/admin/products/preview', [
            'product_id' => $product->id,
            'name' => 'Nama Preview TC63 Belum Disimpan',
            'description' => 'Deskripsi preview TC63.',
            'price' => 17000,
            'category_id' => $category->id,
            'status' => 'draft',
        ]);

        $preview->assertOk();
        $preview->assertSee('Mode Pratinjau');
        $preview->assertSee('Nama Preview TC63 Belum Disimpan');

        // Tidak ada view baru, status & data tersimpan tidak berubah.
        $product->refresh();
        $this->assertSame(1, ProductView::where('product_id', $product->id)->count());
        $this->assertSame(Product::STATUS_ACTIVE, $product->status);
        $this->assertSame('Produk Preview TC63', $product->name);
        $this->assertSame(10000, (int) $product->price);

        // Produk masih terbit di katalog publik.
        $this->get('/produk/'.$product->slug)->assertOk()->assertSee('Produk Preview TC63');
    }

    /** TC-13 */
    public function test_tc13_qr_hanya_untuk_produk_aktif_dan_mengarah_ke_slug_tetap(): void
    {
        $group = $this->makeBusinessGroup();
        $operator = $this->makeOperator($group);
        $category = $this->makeCategory();

        $aktif = $this->makeProduct($operator, $category, $group, [
            'name' => 'Produk QR Aktif TC13',
            'status' => Product::STATUS_ACTIVE,
            'image' => 'https://placehold.co/600x400.png',
            'whatsapp_number' => '6281234567890',
        ]);
        $draft = $this->makeProduct($operator, $category, $group, [
            'name' => 'Produk QR Draft TC13',
            'status' => Product::STATUS_DRAFT,
        ]);
        $arsip = $this->makeProduct($operator, $category, $group, [
            'name' => 'Produk QR Arsip TC13',
            'status' => Product::STATUS_ARCHIVED,
        ]);

        // Aksi QR hanya ditampilkan untuk produk Aktif.
        $halaman = $this->actingAs($operator)->get('/admin/products');
        $halaman->assertOk();
        $halaman->assertSee(route('admin.products.qr', $aktif->id), false);
        $halaman->assertDontSee(route('admin.products.qr', $draft->id), false);
        $halaman->assertDontSee(route('admin.products.qr', $arsip->id), false);

        // Draft & Arsip: endpoint QR 404.
        $this->actingAs($operator)->get("/admin/products/{$draft->id}/qr")->assertNotFound();
        $this->actingAs($operator)->get("/admin/products/{$arsip->id}/qr")->assertNotFound();

        // Produk Aktif: QR menunjuk URL detail berbasis slug yang stabil.
        $qr = $this->actingAs($operator)->get("/admin/products/{$aktif->id}/qr");
        $this->assertContains($qr->getStatusCode(), [200, 302], 'QR harus berupa PNG atau fallback redirect ke layanan QR.');

        if ($qr->getStatusCode() === 302) {
            $location = urldecode((string) $qr->headers->get('Location'));
            $this->assertStringContainsString(route('catalog.show', $aktif->slug), $location);
        }

        $this->assertSame($aktif->slug, $aktif->fresh()->slug);
    }

    /** TC-29 */
    public function test_tc29_super_admin_kelola_produk_lintas_kelompok_dan_statistik_tetap(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $groupA = $this->makeBusinessGroup('Kelompok A TC29');
        $groupB = $this->makeBusinessGroup('Kelompok B TC29');
        $category = $this->makeCategory();

        $produkA = $this->makeProduct($superAdmin, $category, $groupA, [
            'name' => 'Produk Kelompok A TC29',
            'status' => Product::STATUS_ACTIVE,
        ]);
        $produkB = $this->makeProduct($superAdmin, $category, $groupB, [
            'name' => 'Produk Kelompok B TC29',
            'status' => Product::STATUS_DRAFT,
        ]);

        // Daftar produk Super Admin memuat produk lintas kelompok.
        $this->actingAs($superAdmin)->get('/admin/products')
            ->assertOk()
            ->assertSee('Produk Kelompok A TC29')
            ->assertSee('Produk Kelompok B TC29');

        // Tambah produk baru dengan memilih kelompok usaha (oleh Super Admin).
        $this->actingAs($superAdmin)->post('/admin/products', [
            'name' => 'Produk Baru Lintas TC29',
            'category_id' => $category->id,
            'business_group_id' => $groupB->id,
            'description' => 'Deskripsi',
            'price' => 15000,
            'status' => 'draft',
        ])->assertSessionHasNoErrors();

        $baru = Product::where('name', 'Produk Baru Lintas TC29')->firstOrFail();
        $this->assertSame((int) $groupB->id, (int) $baru->business_group_id);
        $this->assertSame((int) $superAdmin->id, (int) $baru->created_by);

        // Ubah data produk lintas kelompok.
        $this->actingAs($superAdmin)->put("/admin/products/{$baru->id}", [
            'name' => 'Produk Diubah Lintas TC29',
            'category_id' => $category->id,
            'business_group_id' => $groupA->id,
            'description' => 'Deskripsi baru',
            'price' => 20000,
            'status' => 'draft',
        ])->assertSessionHasNoErrors();

        $baru->refresh();
        $this->assertSame('Produk Diubah Lintas TC29', $baru->name);
        $this->assertSame((int) $groupA->id, (int) $baru->business_group_id);

        // Catat statistik lama, lalu arsipkan: statistik harus tetap tersimpan.
        $this->makeView($produkB);
        $this->makeClick($produkB, 'whatsapp');

        $this->actingAs($superAdmin)->post("/admin/products/{$produkB->id}/archive")
            ->assertRedirect(route('admin.products.index'));

        $this->assertSame(Product::STATUS_ARCHIVED, $produkB->fresh()->status);
        $this->assertSame(1, ProductView::where('product_id', $produkB->id)->count());
        $this->assertSame(1, PurchaseClick::where('product_id', $produkB->id)->count());

        // Produk lain tidak terpengaruh.
        $this->assertSame(Product::STATUS_ACTIVE, $produkA->fresh()->status);
    }

    /** TC-36 */
    public function test_tc36_operator_tidak_dapat_mengedit_produk_kelompok_lain(): void
    {
        $groupA = $this->makeBusinessGroup('Kelompok A TC36');
        $groupB = $this->makeBusinessGroup('Kelompok B TC36');
        $operatorA = $this->makeOperator($groupA);
        $category = $this->makeCategory();

        $produkB = $this->makeProduct(null, $category, $groupB, [
            'name' => 'Produk Kelompok B TC36',
            'status' => Product::STATUS_DRAFT,
        ]);
        $namaAwal = $produkB->name;

        $this->actingAs($operatorA)
            ->get("/admin/products/{$produkB->id}/edit")
            ->assertForbidden();

        $this->actingAs($operatorA)->put("/admin/products/{$produkB->id}", [
            'name' => 'DICURI OPERATOR A',
            'category_id' => $category->id,
            'price' => 1,
            'status' => 'draft',
        ])->assertForbidden();

        $this->actingAs($operatorA)
            ->post("/admin/products/{$produkB->id}/archive")
            ->assertForbidden();

        $this->assertSame($namaAwal, $produkB->fresh()->name);
        $this->assertSame(Product::STATUS_DRAFT, $produkB->fresh()->status);
    }

    /** TC-59 */
    public function test_tc59_super_admin_preview_lintas_kelompok_dan_unduh_qr(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $group = $this->makeBusinessGroup('Kelompok Lintas TC59');
        $category = $this->makeCategory();

        $product = $this->makeProduct($superAdmin, $category, $group, [
            'name' => 'Produk Lintas TC59',
            'status' => Product::STATUS_ACTIVE,
            'image' => 'https://placehold.co/600x400.png',
            'whatsapp_number' => '6281234567890',
        ]);
        $slugAwal = $product->slug;

        // Preview data form lintas kelompok: tidak menyimpan/mempublikasikan apa pun.
        $preview = $this->actingAs($superAdmin)->post('/admin/products/preview', [
            'product_id' => $product->id,
            'business_group_id' => $group->id,
            'name' => 'Preview Lintas Belum Simpan TC59',
            'description' => 'Deskripsi preview.',
            'price' => 30000,
            'category_id' => $category->id,
            'status' => 'active',
        ]);

        $preview->assertOk();
        $preview->assertSee('Preview Lintas Belum Simpan TC59');
        $preview->assertSee('Pratinjau untuk produk #'.$product->id);

        $product->refresh();
        $this->assertSame('Produk Lintas TC59', $product->name);
        $this->assertSame($slugAwal, $product->slug);
        $this->assertSame(Product::STATUS_ACTIVE, $product->status);
        $this->assertSame(0, ProductView::where('product_id', $product->id)->count());

        // QR produk Aktif dapat diakses Super Admin (PNG langsung atau fallback redirect).
        $qr = $this->actingAs($superAdmin)->get("/admin/products/{$product->id}/qr?download=1");
        $this->assertContains($qr->getStatusCode(), [200, 302], 'QR harus berupa PNG atau fallback redirect ke layanan QR.');

        if ($qr->getStatusCode() === 302) {
            $location = urldecode((string) $qr->headers->get('Location'));
            $this->assertStringContainsString(route('catalog.show', $slugAwal), $location);
        }
    }

    /** TC-60 */
    public function test_tc60_operator_tidak_dapat_memalsukan_business_group_id(): void
    {
        $groupA = $this->makeBusinessGroup('Kelompok A TC60');
        $groupB = $this->makeBusinessGroup('Kelompok B TC60');
        $operatorA = $this->makeOperator($groupA);
        $category = $this->makeCategory();

        // Create: operator A mengirim business_group_id milik kelompok B.
        $this->actingAs($operatorA)->post('/admin/products', [
            'name' => 'Produk Palsu Grup TC60',
            'category_id' => $category->id,
            'business_group_id' => $groupB->id,
            'description' => 'Deskripsi awal',
            'price' => 12000,
            'status' => 'draft',
        ])->assertSessionHasNoErrors();

        $product = Product::where('name', 'Produk Palsu Grup TC60')->firstOrFail();

        // Field dari form diabaikan: produk tetap terikat kelompok akun operator.
        $this->assertSame((int) $groupA->id, (int) $product->business_group_id);
        $this->assertSame((int) $operatorA->id, (int) $product->created_by);

        // Update: operator A mencoba memindahkan produk ke kelompok B.
        $this->actingAs($operatorA)->put("/admin/products/{$product->id}", [
            'name' => 'Produk Palsu Grup TC60',
            'category_id' => $category->id,
            'business_group_id' => $groupB->id,
            'description' => 'Deskripsi baru',
            'price' => 15000,
            'status' => 'draft',
        ])->assertSessionHasNoErrors();

        $product->refresh();
        $this->assertSame((int) $groupA->id, (int) $product->business_group_id);
        $this->assertSame((int) $operatorA->id, (int) $product->created_by);
        $this->assertSame('Deskripsi baru', $product->description);
    }
}

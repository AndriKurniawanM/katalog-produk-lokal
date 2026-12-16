<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesQaData;
use Tests\TestCase;

/**
 * Uji modul kategori (SRS FR-16, BR-15).
 *
 * Pemetaan kasus: TC-16 (black-box tambah kategori), TC-37 (black-box nonaktifkan
 * kategori: yang belum dipakai boleh, yang masih dipakai ditolak), TC-51
 * (gray-box: kategori yang dipakai produk Draft/Aktif tetap ditolak sampai
 * seluruh rujukan dipindahkan).
 */
class CategoryManagementTest extends TestCase
{
    use CreatesQaData, RefreshDatabase;

    /** TC-16 */
    public function test_tc16_super_admin_dapat_menambah_kategori_dan_nama_harus_unik(): void
    {
        $superAdmin = $this->makeSuperAdmin();

        $this->actingAs($superAdmin)->post('/admin/categories', [
            'name' => 'Kategori Baru TC16',
        ])->assertRedirect(route('admin.categories.index'));

        $category = Category::where('name', 'Kategori Baru TC16')->first();
        $this->assertNotNull($category);
        $this->assertTrue((bool) $category->is_active);

        // Kategori aktif langsung tersedia pada filter katalog publik.
        $this->get('/')->assertOk()->assertSee('Kategori Baru TC16');

        // Nama duplikat ditolak.
        $this->actingAs($superAdmin)->post('/admin/categories', [
            'name' => 'Kategori Baru TC16',
        ])->assertSessionHasErrors('name');

        $this->assertSame(1, Category::where('name', 'Kategori Baru TC16')->count());
    }

    /** TC-37 */
    public function test_tc37_kategori_tanpa_produk_boleh_dinonaktifkan_dan_hilang_dari_form(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $category = $this->makeCategory('Kategori Bebas TC37');
        $kategoriAktif = $this->makeCategory('Kategori Aktif TC37');

        $this->actingAs($superAdmin)->put("/admin/categories/{$category->id}", [
            'name' => 'Kategori Bebas TC37',
            'is_active' => '0',
        ])->assertRedirect(route('admin.categories.index'));

        $this->assertFalse((bool) $category->fresh()->is_active);

        // Kategori nonaktif tidak muncul lagi pada form produk (dropdown kategori aktif).
        // Catatan: respons halaman pertama masih memuat flash
        // "Kategori ... berhasil diperbarui" dari request update di atas, sehingga nama
        // kategori muncul pada pesan flash (bukan pada dropdown). Karena itu flash
        // dikonsumsi lebih dulu agar assertion benar-benar memeriksa isi dropdown.
        $this->actingAs($superAdmin)->get('/admin/products/create')->assertOk();

        $this->actingAs($superAdmin)
            ->get('/admin/products/create')
            ->assertOk()
            // Kategori aktif tetap tersedia (memastikan pengecekan tidak kosong).
            ->assertSee($kategoriAktif->name)
            ->assertDontSee('Kategori Bebas TC37');

        // ... dan tidak muncul pada filter katalog publik.
        $this->get('/')->assertOk()->assertDontSee('Kategori Bebas TC37');
    }

    /** TC-51 */
    public function test_tc51_kategori_terpakai_ditolak_sampai_rujukan_dipindahkan(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $kategoriLama = $this->makeCategory('Kategori Terpakai TC51');
        $kategoriBaru = $this->makeCategory('Kategori Tujuan TC51');

        $aktif = $this->makeProduct($superAdmin, $kategoriLama, null, [
            'name' => 'Produk Aktif TC51',
            'status' => Product::STATUS_ACTIVE,
        ]);
        $draft = $this->makeProduct($superAdmin, $kategoriLama, null, [
            'name' => 'Produk Draft TC51',
            'status' => Product::STATUS_DRAFT,
        ]);

        // Masih dipakai produk Aktif maupun Draft => ditolak.
        $response = $this->actingAs($superAdmin)->put("/admin/categories/{$kategoriLama->id}", [
            'name' => 'Kategori Terpakai TC51',
            'is_active' => '0',
        ]);

        $response->assertRedirect(route('admin.categories.index', ['edit' => $kategoriLama->id]));
        $response->assertSessionHas('error');
        $this->assertTrue((bool) $kategoriLama->fresh()->is_active);

        // Pindahkan seluruh produk ke kategori lain, lalu penonaktifan berhasil.
        foreach ([$aktif, $draft] as $product) {
            $product->category_id = $kategoriBaru->id;
            $product->save();
        }

        $this->actingAs($superAdmin)->put("/admin/categories/{$kategoriLama->id}", [
            'name' => 'Kategori Terpakai TC51',
            'is_active' => '0',
        ])->assertRedirect(route('admin.categories.index'));

        $this->assertFalse((bool) $kategoriLama->fresh()->is_active);
    }
}

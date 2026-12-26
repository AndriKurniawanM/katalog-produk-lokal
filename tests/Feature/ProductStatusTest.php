<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesQaData;
use Tests\TestCase;

/**
 * Uji pembeda status produk (Draft / Aktif / Arsip) pada halaman admin:
 * filter status + hitungannya, aksi "Pulihkan ke Draft" untuk produk Arsip,
 * serta kartu ringkasan status di dashboard (SRS BR-11, BR-12, BR-13, FR-19).
 */
class ProductStatusTest extends TestCase
{
    use CreatesQaData, RefreshDatabase;

    public function test_filter_status_menampilkan_produk_sesuai_status_yang_dipilih(): void
    {
        $group = $this->makeBusinessGroup('Kelompok Filter Status');
        $operator = $this->makeOperator($group);
        $category = $this->makeCategory();

        $active = $this->makeProduct($operator, $category, $group, [
            'name' => 'Produk Aktif Filter',
            'status' => Product::STATUS_ACTIVE,
            'image' => 'https://placehold.co/600x400.png',
            'whatsapp_number' => '6281234567890',
        ]);
        $draft = $this->makeProduct($operator, $category, $group, [
            'name' => 'Produk Draft Filter',
            'status' => Product::STATUS_DRAFT,
        ]);
        $archived = $this->makeProduct($operator, $category, $group, [
            'name' => 'Produk Arsip Filter',
            'status' => Product::STATUS_ARCHIVED,
        ]);

        // Tanpa filter: ketiga produk tampil bersama.
        $this->actingAs($operator)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee($active->name)
            ->assertSee($draft->name)
            ->assertSee($archived->name)
            ->assertSee('Semua');

        // Filter Draft hanya memuat produk Draft.
        $this->actingAs($operator)
            ->get(route('admin.products.index', ['status' => 'draft']))
            ->assertOk()
            ->assertSee($draft->name)
            ->assertDontSee($active->name)
            ->assertDontSee($archived->name);

        // Filter Arsip hanya memuat produk Arsip.
        $this->actingAs($operator)
            ->get(route('admin.products.index', ['status' => 'archived']))
            ->assertOk()
            ->assertSee($archived->name)
            ->assertDontSee($active->name)
            ->assertDontSee($draft->name);

        // Filter Aktif hanya memuat produk Aktif.
        $this->actingAs($operator)
            ->get(route('admin.products.index', ['status' => 'active']))
            ->assertOk()
            ->assertSee($active->name)
            ->assertDontSee($draft->name)
            ->assertDontSee($archived->name);
    }

    public function test_nilai_filter_status_tidak_dikenal_diabaikan(): void
    {
        $group = $this->makeBusinessGroup('Kelompok Filter Asing');
        $operator = $this->makeOperator($group);
        $category = $this->makeCategory();

        $product = $this->makeProduct($operator, $category, $group, [
            'name' => 'Produk Status Asing',
            'status' => Product::STATUS_DRAFT,
        ]);

        $this->actingAs($operator)
            ->get(route('admin.products.index', ['status' => 'hapus-semua']))
            ->assertOk()
            ->assertSee($product->name);
    }

    public function test_tombol_arsip_diganti_tombol_pulihkan_pada_produk_arsip(): void
    {
        $group = $this->makeBusinessGroup('Kelompok Aksi Status');
        $operator = $this->makeOperator($group);
        $category = $this->makeCategory();

        $active = $this->makeProduct($operator, $category, $group, [
            'name' => 'Produk Aktif Aksi',
            'status' => Product::STATUS_ACTIVE,
            'image' => 'https://placehold.co/600x400.png',
            'whatsapp_number' => '6281234567890',
        ]);
        $archived = $this->makeProduct($operator, $category, $group, [
            'name' => 'Produk Arsip Aksi',
            'status' => Product::STATUS_ARCHIVED,
        ]);

        $response = $this->actingAs($operator)->get(route('admin.products.index'))->assertOk();

        // Produk Arsip menawarkan pemulihan ke Draft, bukan pengarsipan ulang.
        $response->assertSee('Pulihkan ke Draft');
        $response->assertSee(route('admin.products.draft', $archived->id), false);
        $response->assertDontSee(route('admin.products.archive', $archived->id), false);

        // Produk non-arsip tetap menampilkan tombol Arsip.
        $response->assertSee(route('admin.products.archive', $active->id), false);
        $response->assertDontSee(route('admin.products.draft', $active->id), false);
    }

    public function test_produk_arsip_dapat_dipulihkan_menjadi_draft(): void
    {
        $group = $this->makeBusinessGroup('Kelompok Pulihkan');
        $operator = $this->makeOperator($group);
        $category = $this->makeCategory();

        $archived = $this->makeProduct($operator, $category, $group, [
            'name' => 'Produk Arsip Dipulihkan',
            'status' => Product::STATUS_ARCHIVED,
        ]);
        $this->makeView($archived);

        $this->actingAs($operator)
            ->post(route('admin.products.draft', $archived->id))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('success');

        // Status kembali Draft; produk tidak dihapus sehingga riwayat view tetap ada.
        $this->assertSame(Product::STATUS_DRAFT, $archived->fresh()->status);
        $this->assertDatabaseHas('product_views', ['product_id' => $archived->id]);
    }

    public function test_pulihkan_tidak_berlaku_untuk_produk_yang_bukan_arsip(): void
    {
        $group = $this->makeBusinessGroup('Kelompok Pulihkan Bukan Arsip');
        $operator = $this->makeOperator($group);
        $category = $this->makeCategory();

        $active = $this->makeProduct($operator, $category, $group, [
            'name' => 'Produk Aktif Tidak Bisa Dipulihkan',
            'status' => Product::STATUS_ACTIVE,
        ]);

        $this->actingAs($operator)
            ->post(route('admin.products.draft', $active->id))
            ->assertStatus(422);

        $this->assertSame(Product::STATUS_ACTIVE, $active->fresh()->status);
    }

    public function test_operator_kelompok_lain_tidak_dapat_memulihkan_produk_arsip(): void
    {
        $group = $this->makeBusinessGroup('Kelompok Pemilik Arsip');
        $otherGroup = $this->makeBusinessGroup('Kelompok Lain');
        $category = $this->makeCategory();

        $archived = $this->makeProduct($this->makeOperator($group), $category, $group, [
            'name' => 'Produk Arsip Kelompok Lain',
            'status' => Product::STATUS_ARCHIVED,
        ]);
        $outsider = $this->makeOperator($otherGroup);

        $this->actingAs($outsider)
            ->post(route('admin.products.draft', $archived->id))
            ->assertForbidden();

        $this->assertSame(Product::STATUS_ARCHIVED, $archived->fresh()->status);
    }

    public function test_dashboard_menghitung_produk_arsip(): void
    {
        $group = $this->makeBusinessGroup('Kelompok Dashboard Arsip');
        $operator = $this->makeOperator($group);
        $category = $this->makeCategory();

        $this->makeProduct($operator, $category, $group, ['status' => Product::STATUS_ACTIVE]);
        $this->makeProduct($operator, $category, $group, ['status' => Product::STATUS_DRAFT]);
        $this->makeProduct($operator, $category, $group, ['status' => Product::STATUS_ARCHIVED]);

        $this->actingAs($operator)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Arsip')
            ->assertSee('Draft')
            ->assertViewHas('stats', function (array $stats) {
                return $stats['total_products'] === 3
                    && $stats['active_products'] === 1
                    && $stats['draft_products'] === 1
                    && $stats['archived_products'] === 1;
            });
    }

    public function test_form_produk_menjelaskan_perbedaan_tiap_status(): void
    {
        $group = $this->makeBusinessGroup('Kelompok Form Status');
        $operator = $this->makeOperator($group);
        $this->makeCategory();

        $this->actingAs($operator)
            ->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('Draft')
            ->assertSee('Aktif')
            ->assertSee('Arsip')
            ->assertSee('Belum dipublikasikan')
            ->assertSee('Tampil di katalog publik')
            ->assertSee('Disembunyikan dari publik');
    }
}

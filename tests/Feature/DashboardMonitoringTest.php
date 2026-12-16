<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesQaData;
use Tests\TestCase;

/**
 * Uji dashboard monitoring program (SRS FR-19) dan batas data per kelompok (BR-04).
 *
 * Pemetaan kasus: TC-19, TC-27, TC-48, TC-54, TC-57.
 */
class DashboardMonitoringTest extends TestCase
{
    use CreatesQaData, RefreshDatabase;

    /** TC-19 | Monitoring program: statistik keseluruhan tampil untuk Super Admin */
    public function test_tc19_super_admin_melihat_statistik_keseluruhan(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $groupA = $this->makeBusinessGroup('Kelompok A TC19');
        $groupB = $this->makeBusinessGroup('Kelompok B TC19');
        $category = $this->makeCategory();
        $this->makeOperator($groupA);

        $aktif = $this->makeProduct($superAdmin, $category, $groupA, [
            'name' => 'Produk Aktif TC19',
            'status' => Product::STATUS_ACTIVE,
        ]);
        $draft = $this->makeProduct($superAdmin, $category, $groupB, [
            'name' => 'Produk Draft TC19',
            'status' => Product::STATUS_DRAFT,
        ]);
        $this->makeProduct($superAdmin, $category, $groupA, [
            'name' => 'Produk Arsip TC19',
            'status' => Product::STATUS_ARCHIVED,
        ]);

        // Interaksi lintas kelompok: 2 view, 2 klik WhatsApp, 1 klik Shopee.
        $this->makeView($aktif);
        $this->makeView($draft);
        $this->makeClick($aktif, 'whatsapp');
        $this->makeClick($aktif, 'whatsapp');
        $this->makeClick($draft, 'shopee');

        $response = $this->actingAs($superAdmin)->get('/admin/dashboard');

        $response->assertOk()
            ->assertSee('Monitoring Program')
            ->assertSee('Total Produk')
            ->assertSee('Kelompok Usaha')
            ->assertSee('Operator')
            ->assertSee('Produk Interaksi Tertinggi');

        $stats = $response->viewData('stats');

        $this->assertSame(3, $stats['total_products']);
        $this->assertSame(1, $stats['active_products']);
        $this->assertSame(1, $stats['draft_products']);
        $this->assertSame(2, $stats['views']);
        $this->assertSame(2, $stats['wa_clicks']);
        $this->assertSame(1, $stats['shopee_clicks']);
        $this->assertSame(5, $stats['interactions']);
        // Super Admin melihat jumlah seluruh kelompok & operator, bukan hanya miliknya.
        $this->assertSame(2, $stats['business_groups']);
        $this->assertSame(1, $stats['operators']);

        // Produk dengan interaksi tertinggi berada di urutan pertama.
        $topProducts = $response->viewData('topProducts');
        $this->assertSame('Produk Aktif TC19', $topProducts->first()->name);
        $response->assertSee('Produk Aktif TC19');
    }

    /** TC-27 | Statistik Operator hanya berasal dari kelompok Operator tersebut */
    public function test_tc27_statistik_operator_hanya_kelompok_sendiri(): void
    {
        $groupA = $this->makeBusinessGroup('Kelompok A TC27');
        $groupB = $this->makeBusinessGroup('Kelompok B TC27');
        $operator = $this->makeOperator($groupA);
        $category = $this->makeCategory();

        $produkA = $this->makeProduct($operator, $category, $groupA, [
            'name' => 'Produk Kelompok A TC27',
            'status' => Product::STATUS_ACTIVE,
        ]);
        $produkB = $this->makeProduct(null, $category, $groupB, [
            'name' => 'Produk Kelompok B TC27',
            'status' => Product::STATUS_ACTIVE,
        ]);

        $this->makeView($produkA);
        $this->makeView($produkA);
        $this->makeClick($produkA, 'whatsapp');

        for ($i = 0; $i < 5; $i++) {
            $this->makeView($produkB);
        }
        $this->makeClick($produkB, 'whatsapp');
        $this->makeClick($produkB, 'shopee');

        $response = $this->actingAs($operator)->get('/admin/dashboard');

        $response->assertOk()
            ->assertSee('Ringkasan Kelompok Saya')
            ->assertSee('Statistik produk hanya untuk kelompok usaha operator.');

        $stats = $response->viewData('stats');

        $this->assertSame(1, $stats['total_products']);
        $this->assertSame(1, $stats['active_products']);
        $this->assertSame(2, $stats['views']);
        $this->assertSame(1, $stats['wa_clicks']);
        $this->assertSame(0, $stats['shopee_clicks']);
        $this->assertSame(3, $stats['interactions']);
        // Operator tidak diberi angka global kelompok/operator.
        $this->assertSame(0, $stats['business_groups']);
        $this->assertSame(0, $stats['operators']);

        $this->assertSame(
            ['Produk Kelompok A TC27'],
            $response->viewData('topProducts')->pluck('name')->all()
        );
    }

    /** TC-48 | Operator tidak dapat melihat statistik/data kelompok lain */
    public function test_tc48_operator_tidak_melihat_data_kelompok_lain(): void
    {
        $groupA = $this->makeBusinessGroup('Kelompok A TC48');
        $groupB = $this->makeBusinessGroup('Kelompok B TC48');
        $operatorA = $this->makeOperator($groupA);
        $category = $this->makeCategory();

        $produkB = $this->makeProduct(null, $category, $groupB, [
            'name' => 'Produk Rahasia Kelompok B TC48',
            'status' => Product::STATUS_ACTIVE,
        ]);

        for ($i = 0; $i < 4; $i++) {
            $this->makeView($produkB);
        }
        $this->makeClick($produkB, 'whatsapp');

        // Dashboard operator A tidak memuat statistik kelompok B.
        $dashboard = $this->actingAs($operatorA)->get('/admin/dashboard');
        $dashboard->assertOk();
        $dashboard->assertDontSee('Produk Rahasia Kelompok B TC48');

        $stats = $dashboard->viewData('stats');
        $this->assertSame(0, $stats['total_products']);
        $this->assertSame(0, $stats['views']);
        $this->assertSame(0, $stats['interactions']);
        $this->assertSame(0, $dashboard->viewData('topProducts')->count());

        // Daftar & endpoint produk kelompok lain ditolak.
        $this->actingAs($operatorA)
            ->get('/admin/products')
            ->assertOk()
            ->assertDontSee('Produk Rahasia Kelompok B TC48');

        $this->actingAs($operatorA)
            ->get("/admin/products/{$produkB->id}/edit")
            ->assertForbidden();
    }

    /** TC-54 | Komposisi interaksi view=10, WA=3, Shopee=2 => total 15, proporsi 66,7% / 20% / 13,3% */
    public function test_tc54_komposisi_interaksi_dan_proporsi(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $group = $this->makeBusinessGroup('Kelompok Komposisi TC54');
        $category = $this->makeCategory();

        $product = $this->makeProduct($superAdmin, $category, $group, [
            'name' => 'Produk Komposisi TC54',
            'status' => Product::STATUS_ACTIVE,
        ]);

        for ($i = 0; $i < 10; $i++) {
            $this->makeView($product);
        }
        for ($i = 0; $i < 3; $i++) {
            $this->makeClick($product, 'whatsapp');
        }
        for ($i = 0; $i < 2; $i++) {
            $this->makeClick($product, 'shopee');
        }

        $response = $this->actingAs($superAdmin)->get('/admin/dashboard');

        $response->assertOk()->assertSee('Komposisi Interaksi');

        $stats = $response->viewData('stats');
        $this->assertSame(10, $stats['views']);
        $this->assertSame(3, $stats['wa_clicks']);
        $this->assertSame(2, $stats['shopee_clicks']);
        $this->assertSame(15, $stats['interactions']);

        $percentages = $response->viewData('percentages');
        $this->assertSame(66.7, $percentages['views']);
        $this->assertSame(20.0, $percentages['wa']);
        $this->assertSame(13.3, $percentages['shopee']);

        // Proporsi juga terlihat pada halaman (dibulatkan 1 desimal).
        $response->assertSee('66.7%');
        $response->assertSee('20%');
        $response->assertSee('13.3%');
    }

    /** TC-57 | Periode statistik memakai all-time dan tidak ada filter periode */
    public function test_tc57_statistik_memakai_all_time_tanpa_filter_periode(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $group = $this->makeBusinessGroup('Kelompok All Time TC57');
        $category = $this->makeCategory();

        $product = $this->makeProduct($superAdmin, $category, $group, [
            'name' => 'Produk All Time TC57',
            'status' => Product::STATUS_ACTIVE,
        ]);

        // Event terbaru dan event lama (2-4 tahun lalu) dihitung sama (all-time).
        $this->makeView($product, now());
        $this->makeView($product, now()->subYears(2));
        $this->makeClick($product, 'whatsapp', now());
        $this->makeClick($product, 'whatsapp', now()->subYears(3));
        $this->makeClick($product, 'shopee', now()->subYears(4));

        $response = $this->actingAs($superAdmin)->get('/admin/dashboard');

        $response->assertOk()
            ->assertSee('seluruh waktu')
            ->assertDontSee('type="date"', false)
            ->assertDontSee('name="period"', false)
            ->assertDontSee('name="start_date"', false)
            ->assertDontSee('name="end_date"', false);

        $stats = $response->viewData('stats');
        $this->assertSame(2, $stats['views']);
        $this->assertSame(2, $stats['wa_clicks']);
        $this->assertSame(1, $stats['shopee_clicks']);
        $this->assertSame(5, $stats['interactions']);

        // Query string periode tidak didukung: angka tetap sama (tidak ada filter).
        $withQuery = $this->actingAs($superAdmin)->get('/admin/dashboard?period=month&start_date=2026-01-01');
        $withQuery->assertOk();
        $this->assertSame($stats, $withQuery->viewData('stats'));
    }
}

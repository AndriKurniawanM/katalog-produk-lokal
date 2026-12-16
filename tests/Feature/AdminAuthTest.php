<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesQaData;
use Tests\TestCase;

/**
 * Uji kotak hitam autentikasi & kontrol akses (SRS FR-17/FR-19/FR-20).
 *
 * Pemetaan kasus: TC-07, TC-17, TC-24, TC-25, TC-28, TC-34, TC-38, TC-49, TC-50,
 * TC-64, TC-69.
 *
 * Catatan temuan (lihat HASIL_PENGUJIAN.md): endpoint POST /login TIDAK memeriksa
 * `is_active` (LoginRequest hanya Auth::attempt), sehingga akun nonaktif masih bisa
 * membuat sesi. Penolakan sesungguhnya terjadi pada middleware `active_user` yang
 * langsung logout + redirect ke /login saat mengakses halaman admin.
 */
class AdminAuthTest extends TestCase
{
    use CreatesQaData, RefreshDatabase;

    /** TC-07 */
    public function test_tc07_operator_dapat_login_dan_melihat_dashboard(): void
    {
        $operator = $this->makeOperator(null, ['email' => 'operator.tc07@example.com']);

        $response = $this->post('/login', [
            'email' => 'operator.tc07@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($operator);

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Ringkasan Kelompok Saya');
    }

    /** TC-25 */
    public function test_tc25_login_dengan_password_salah_ditolak(): void
    {
        $this->makeOperator(null, ['email' => 'operator.tc25@example.com']);

        $response = $this->from('/login')->post('/login', [
            'email' => 'operator.tc25@example.com',
            'password' => 'password-yang-salah',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    /** TC-24 */
    public function test_tc24_tamu_diarahkan_ke_login_untuk_halaman_admin(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/admin/products')->assertRedirect('/login');
        $this->get('/admin/operators')->assertRedirect('/login');
        $this->assertGuest();
    }

    /** TC-17 & TC-49 — penonaktifan berlaku pada sesi aktif dan login berikutnya. */
    public function test_tc17_tc49_operator_nonaktif_tidak_dapat_mengakses_admin(): void
    {
        $group = $this->makeBusinessGroup();
        $operator = $this->makeOperator($group, ['email' => 'operator.tc17@example.com']);
        $superAdmin = $this->makeSuperAdmin();

        // Super Admin menonaktifkan operator.
        $this->actingAs($superAdmin)
            ->patch("/admin/operators/{$operator->id}/toggle")
            ->assertRedirect(route('admin.operators.index'));

        $this->assertFalse($operator->fresh()->isActive());

        // Sesi aktif operator langsung dicabut oleh middleware active_user.
        $activeSession = $this->actingAs($operator->fresh())->get('/admin/dashboard');
        $activeSession->assertRedirect('/login');
        $activeSession->assertSessionHasErrors('email');

        // Login ulang: sesi dibuat tetapi akses admin tetap ditolak middleware.
        $this->post('/logout');
        $this->post('/login', [
            'email' => 'operator.tc17@example.com',
            'password' => 'password',
        ]);
        $this->get('/admin/dashboard')->assertRedirect('/login');
    }

    /** TC-28 */
    public function test_tc28_operator_baru_dapat_login_setelah_dibuat(): void
    {
        $group = $this->makeBusinessGroup();
        $superAdmin = $this->makeSuperAdmin();

        $this->actingAs($superAdmin)->post('/admin/operators', [
            'name' => 'Operator Baru QA',
            'email' => 'operator.baru.tc28@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'business_group_id' => $group->id,
        ])->assertRedirect(route('admin.operators.index'));

        $created = User::where('email', 'operator.baru.tc28@example.com')->first();
        $this->assertNotNull($created);
        $this->assertSame('operator', $created->role);
        $this->assertTrue($created->isActive());

        $this->post('/logout');
        $response = $this->post('/login', [
            'email' => 'operator.baru.tc28@example.com',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($created);
    }

    /** TC-34 */
    public function test_tc34_operator_tidak_dapat_mengakses_modul_super_admin(): void
    {
        $operator = $this->makeOperator();

        $this->actingAs($operator)->get('/admin/operators')->assertForbidden();
        $this->actingAs($operator)->get('/admin/operators/create')->assertForbidden();
        $this->actingAs($operator)->get('/admin/business-groups')->assertForbidden();
        $this->actingAs($operator)->get('/admin/categories')->assertForbidden();
    }

    /** TC-38 */
    public function test_tc38_operator_tidak_dapat_mengunduh_backup(): void
    {
        $operator = $this->makeOperator();

        $this->actingAs($operator)
            ->get('/admin/backup/download')
            ->assertForbidden();
    }

    /** TC-50 */
    public function test_tc50_operator_wajib_punya_kelompok_usaha_tetapi_super_admin_boleh_tanpa(): void
    {
        $superAdmin = $this->makeSuperAdmin();

        // Buat operator tanpa business_group_id => ditolak.
        $this->actingAs($superAdmin)->post('/admin/operators', [
            'name' => 'Operator Tanpa Grup',
            'email' => 'operator.tanpagrup.tc50@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('business_group_id');

        $this->assertNull(User::where('email', 'operator.tanpagrup.tc50@example.com')->first());

        // Super Admin sendiri boleh tanpa kelompok usaha dan tetap bisa membuka dashboard.
        $this->assertNull($superAdmin->business_group_id);
        $this->actingAs($superAdmin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Monitoring Program');
    }

    /** TC-69 | Logout lalu membuka route admin lama: sesi tidak berlaku */
    public function test_tc69_logout_membuat_route_admin_lama_tidak_berlaku(): void
    {
        $this->makeOperator(null, ['email' => 'operator.tc69@example.com']);

        $this->post('/login', [
            'email' => 'operator.tc69@example.com',
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->get('/admin/dashboard')->assertOk();

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();

        // Route admin lama tidak dapat dilanjutkan tanpa login ulang.
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/admin/products')->assertRedirect('/login');
        $this->get('/admin/operators')->assertRedirect('/login');
    }

    /** TC-64 | Akun dinonaktifkan saat sesi masih aktif: request berikutnya ditolak */
    public function test_tc64_akun_dinonaktifkan_saat_sesi_aktif_ditolak(): void
    {
        $this->makeOperator(null, ['email' => 'operator.tc64@example.com']);

        // Login normal: sesi sah dan halaman admin terbuka.
        $this->post('/login', [
            'email' => 'operator.tc64@example.com',
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->get('/admin/dashboard')->assertOk();
        $this->get('/admin/products')->assertOk();

        // Super Admin lain menonaktifkan akun ketika sesi operator masih hidup.
        User::where('email', 'operator.tc64@example.com')->firstOrFail()
            ->forceFill(['is_active' => false])
            ->save();

        // Emulasi request baru pada server nyata: instance guard di-reset agar
        // user dibaca ulang dari session + database (bukan model yang ter-cache
        // di memori aplikasi yang sama selama pengujian).
        $this->app['auth']->forgetGuards();

        // Request berikutnya pada sesi yang sama langsung ditolak & sesi dicabut.
        $dashboard = $this->get('/admin/dashboard');
        $dashboard->assertRedirect('/login');
        $dashboard->assertSessionHasErrors('email');
        $this->assertGuest();

        // Route admin lain juga tidak dapat dilanjutkan dengan sesi lama.
        $this->get('/admin/products')->assertRedirect('/login');
        $this->assertGuest();
    }
}

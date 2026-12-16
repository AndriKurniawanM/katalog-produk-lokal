<?php

namespace Tests\Feature;

use App\Models\BusinessGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesQaData;
use Tests\TestCase;

/**
 * Uji kelola kelompok usaha (SRS FR-18) oleh Super Admin.
 *
 * Pemetaan kasus: TC-18.
 */
class BusinessGroupManagementTest extends TestCase
{
    use CreatesQaData, RefreshDatabase;

    /** TC-18 | Tambah kelompok usaha: data kelompok tersimpan */
    public function test_tc18_super_admin_dapat_menambah_kelompok_usaha(): void
    {
        $superAdmin = $this->makeSuperAdmin();

        $response = $this->actingAs($superAdmin)->post('/admin/business-groups', [
            'name' => 'Kelompok Anyaman TC18',
            'description' => 'Pengrajin anyaman bambu.',
            'contact' => '081200000018',
            'address' => 'Jl. Anyaman No. 18',
        ]);

        $response->assertRedirect(route('admin.business-groups.index'));
        $response->assertSessionHas('success');

        // Seluruh field form tersimpan apa adanya.
        $this->assertDatabaseHas('business_groups', [
            'name' => 'Kelompok Anyaman TC18',
            'description' => 'Pengrajin anyaman bambu.',
            'contact' => '081200000018',
            'address' => 'Jl. Anyaman No. 18',
        ]);

        // Kelompok baru tampil pada daftar yang dikelola Super Admin.
        $this->actingAs($superAdmin)
            ->get('/admin/business-groups')
            ->assertOk()
            ->assertSee('Kelompok Anyaman TC18')
            ->assertSee('Tambah Kelompok Usaha');
    }

    /** TC-18 | Validasi: nama wajib diisi dan tidak boleh ganda */
    public function test_tc18_nama_kelompok_wajib_diisi_dan_unik(): void
    {
        $superAdmin = $this->makeSuperAdmin();
        $this->makeBusinessGroup('Kelompok Ganda TC18');

        $this->actingAs($superAdmin)
            ->post('/admin/business-groups', ['name' => ''])
            ->assertSessionHasErrors('name');

        $this->actingAs($superAdmin)
            ->post('/admin/business-groups', ['name' => 'Kelompok Ganda TC18'])
            ->assertSessionHasErrors('name');

        // Tidak ada baris tambahan yang tercipta dari dua request tidak valid.
        $this->assertSame(1, BusinessGroup::where('name', 'Kelompok Ganda TC18')->count());
        $this->assertSame(1, BusinessGroup::count());
    }

    /** TC-18 | Kelompok baru dapat dipakai saat menambah operator */
    public function test_tc18_kelompok_baru_tersedia_pada_form_operator(): void
    {
        $superAdmin = $this->makeSuperAdmin();

        $this->actingAs($superAdmin)->post('/admin/business-groups', [
            'name' => 'Kelompok Tenun TC18',
        ])->assertSessionHas('success');

        $group = BusinessGroup::where('name', 'Kelompok Tenun TC18')->firstOrFail();

        $this->actingAs($superAdmin)->post('/admin/operators', [
            'name' => 'Operator Tenun TC18',
            'email' => 'operator.tenun.tc18@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'business_group_id' => $group->id,
        ])->assertRedirect(route('admin.operators.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'operator.tenun.tc18@example.com',
            'role' => 'operator',
            'business_group_id' => $group->id,
        ]);
    }
}

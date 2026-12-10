<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusinessGroup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Kelola Kelompok Usaha (SRS FR-18 & Gambar 15.7).
 *
 * Hanya Super Admin yang boleh melihat, menambah, dan mengubah kelompok usaha.
 * Operator tidak memiliki akses ke modul ini.
 */
class BusinessGroupController extends Controller
{
    /**
     * Guard terpusat: seluruh aksi pada modul ini hanya untuk Super Admin.
     */
    private function ensureSuperAdmin(): void
    {
        if (! Auth::user() || ! Auth::user()->isSuperAdmin()) {
            abort(403, 'Hanya Super Admin yang boleh mengelola kelompok usaha.');
        }
    }

    /**
     * Aturan validasi bersama untuk create & update.
     *
     * @return array<string, array<int, mixed>>
     */
    private function aturanValidasi(?BusinessGroup $businessGroup = null): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:100',
                // Nama kelompok usaha dipakai sebagai identitas pada seeder & filter
                // BR-04, sehingga tidak boleh ganda.
                Rule::unique('business_groups', 'name')->ignore($businessGroup?->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'contact' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function pesanValidasi(): array
    {
        return [
            'name.required' => 'Nama kelompok usaha wajib diisi.',
            'name.max' => 'Nama kelompok usaha maksimal 100 karakter.',
            'name.unique' => 'Nama kelompok usaha tersebut sudah terdaftar.',
            'description.max' => 'Deskripsi maksimal 1000 karakter.',
            'contact.max' => 'Kontak maksimal 50 karakter.',
            'address.max' => 'Alamat maksimal 255 karakter.',
        ];
    }

    /**
     * Tampilkan seluruh kelompok usaha beserta jumlah anggota & produknya.
     */
    public function index(): View
    {
        $this->ensureSuperAdmin();

        $businessGroups = BusinessGroup::withCount(['users', 'products'])
            ->orderBy('name')
            ->get();

        return view('admin.business_groups.index', compact('businessGroups'));
    }

    /**
     * Form tambah kelompok usaha.
     */
    public function create(): View
    {
        $this->ensureSuperAdmin();

        return view('admin.business_groups.form');
    }

    /**
     * Simpan kelompok usaha baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->ensureSuperAdmin();

        $data = $request->validate($this->aturanValidasi(), $this->pesanValidasi());

        $businessGroup = BusinessGroup::create($data);

        return redirect()
            ->route('admin.business-groups.index')
            ->with('success', "Kelompok usaha {$businessGroup->name} berhasil ditambahkan.");
    }

    /**
     * Form edit kelompok usaha.
     */
    public function edit(int $id): View
    {
        $this->ensureSuperAdmin();

        $businessGroup = BusinessGroup::findOrFail($id);

        return view('admin.business_groups.form', compact('businessGroup'));
    }

    /**
     * Perbarui data kelompok usaha.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $this->ensureSuperAdmin();

        $businessGroup = BusinessGroup::findOrFail($id);

        $data = $request->validate(
            $this->aturanValidasi($businessGroup),
            $this->pesanValidasi()
        );

        $businessGroup->update($data);

        return redirect()
            ->route('admin.business-groups.index')
            ->with('success', "Kelompok usaha {$businessGroup->name} berhasil diperbarui.");
    }
}

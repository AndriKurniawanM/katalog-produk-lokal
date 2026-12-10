<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusinessGroup;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Kelola Operator (SRS FR-17 & Gambar 15.7).
 *
 * Hanya Super Admin yang boleh melihat, menambah, mengubah, dan
 * menonaktifkan akun operator. Operator tidak memiliki akses ke modul ini.
 */
class OperatorController extends Controller
{
    /**
     * Guard terpusat: seluruh aksi pada modul ini hanya untuk Super Admin.
     */
    private function ensureSuperAdmin(): void
    {
        if (! Auth::user() || ! Auth::user()->isSuperAdmin()) {
            abort(403, 'Hanya Super Admin yang boleh mengelola akun operator.');
        }
    }

    /**
     * Email disimpan dalam huruf kecil agar validasi unik konsisten.
     */
    private function normalisasiEmail(Request $request): void
    {
        $email = $request->input('email');

        if (is_string($email)) {
            $request->merge(['email' => Str::lower(trim($email))]);
        }
    }

    /**
     * Aturan validasi bersama untuk create & update.
     *
     * @return array<string, array<int, mixed>>
     */
    private function aturanValidasi(?User $operator = null): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'string',
                'email',
                'max:100',
                Rule::unique('users', 'email')->ignore($operator?->id),
            ],
            // Password wajib saat tambah, opsional saat edit (kosong = tidak diubah).
            'password' => [
                $operator === null ? 'required' : 'nullable',
                'string',
                'min:8',
                'confirmed',
            ],
            'business_group_id' => [
                'required',
                'integer',
                Rule::exists('business_groups', 'id'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function pesanValidasi(): array
    {
        return [
            'name.required' => 'Nama operator wajib diisi.',
            'name.max' => 'Nama operator maksimal 100 karakter.',
            'email.required' => 'Email operator wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 100 karakter.',
            'email.unique' => 'Email tersebut sudah digunakan oleh akun lain.',
            'password.required' => 'Password wajib diisi untuk akun operator baru.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'business_group_id.required' => 'Kelompok usaha wajib dipilih.',
            'business_group_id.integer' => 'Kelompok usaha yang dipilih tidak valid.',
            'business_group_id.exists' => 'Kelompok usaha yang dipilih tidak valid.',
        ];
    }

    /**
     * Tampilkan seluruh akun dengan role 'operator'.
     */
    public function index(): View
    {
        $this->ensureSuperAdmin();

        $operators = User::with('businessGroup')
            ->where('role', 'operator')
            ->orderBy('name')
            ->get();

        return view('admin.operators.index', compact('operators'));
    }

    /**
     * Form tambah operator baru.
     */
    public function create(): View
    {
        $this->ensureSuperAdmin();

        $businessGroups = BusinessGroup::orderBy('name')->get();

        return view('admin.operators.form', compact('businessGroups'));
    }

    /**
     * Simpan operator baru. Role selalu dipaksa 'operator'.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->ensureSuperAdmin();
        $this->normalisasiEmail($request);

        $data = $request->validate($this->aturanValidasi(), $this->pesanValidasi());

        $operator = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            // Cast 'hashed' pada User::casts() otomatis meng-hash nilai ini.
            'password' => $data['password'],
        ]);

        // Field otorisasi sengaja di luar $fillable agar tidak bisa diubah mass assignment.
        $operator->role = 'operator';
        $operator->is_active = true;
        $operator->business_group_id = $data['business_group_id'];
        $operator->save();

        return redirect()
            ->route('admin.operators.index')
            ->with('success', "Akun operator {$operator->name} berhasil ditambahkan.");
    }

    /**
     * Form edit data operator.
     */
    public function edit(int $id): View
    {
        $this->ensureSuperAdmin();

        // Filter role mencegah Super Admin mengedit akunnya sendiri lewat modul ini.
        $operator = User::where('role', 'operator')->findOrFail($id);
        $businessGroups = BusinessGroup::orderBy('name')->get();

        return view('admin.operators.form', compact('operator', 'businessGroups'));
    }

    /**
     * Perbarui data operator. Password hanya diubah bila field diisi.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $this->ensureSuperAdmin();
        $this->normalisasiEmail($request);

        $operator = User::where('role', 'operator')->findOrFail($id);

        $data = $request->validate($this->aturanValidasi($operator), $this->pesanValidasi());

        $operator->name = $data['name'];
        $operator->email = $data['email'];
        $operator->business_group_id = $data['business_group_id'];
        // Role tidak pernah diubah dari form: tetap 'operator'.
        $operator->role = 'operator';

        if (! blank($data['password'] ?? null)) {
            // Cast 'hashed' pada User::casts() otomatis meng-hash nilai ini.
            $operator->password = $data['password'];
        }

        $operator->save();

        return redirect()
            ->route('admin.operators.index')
            ->with('success', "Data operator {$operator->name} berhasil diperbarui.");
    }

    /**
     * Akun operator tidak boleh dihapus permanen (jejak produk tetap terjaga);
     * gunakan tombol Nonaktifkan.
     */
    public function destroy(int $id): RedirectResponse
    {
        $this->ensureSuperAdmin();

        abort(403, 'Akun operator tidak boleh dihapus permanen; gunakan fitur Nonaktifkan.');
    }

    /**
     * Aktifkan / nonaktifkan akun operator (SRS FR-17).
     *
     * Penonaktifan langsung berlaku: middleware `active_user` menolak request
     * admin berikutnya dan login baru tidak diperbolehkan.
     */
    public function toggle(int $id): RedirectResponse
    {
        $this->ensureSuperAdmin();

        // Filter role mencegah penonaktifan akun Super Admin lewat endpoint ini.
        $operator = User::where('role', 'operator')->findOrFail($id);

        $operator->is_active = ! $operator->is_active;
        $operator->save();

        $status = $operator->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('admin.operators.index')
            ->with('success', "Akun operator {$operator->name} berhasil {$status}.");
    }
}

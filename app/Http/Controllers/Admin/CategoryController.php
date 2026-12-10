<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Kelola Kategori (SRS FR-16).
 *
 * Hanya Super Admin yang boleh menambah, melihat, dan mengubah kategori.
 * Form tambah/edit berada pada halaman index yang sama (inline form),
 * sehingga route `create` dan `edit` hanya mengarahkan ke form tersebut.
 */
class CategoryController extends Controller
{
    /**
     * Guard terpusat: seluruh aksi pada modul ini hanya untuk Super Admin.
     */
    private function ensureSuperAdmin(): void
    {
        if (! Auth::user() || ! Auth::user()->isSuperAdmin()) {
            abort(403, 'Hanya Super Admin yang boleh mengelola kategori.');
        }
    }

    /**
     * Aturan validasi bersama untuk create & update.
     *
     * Kolom `name` pada tabel categories dibatasi 50 karakter dan unik.
     *
     * @return array<string, array<int, mixed>>
     */
    private function aturanValidasi(?Category $category = null): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('categories', 'name')->ignore($category?->id),
            ],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function pesanValidasi(): array
    {
        return [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.max' => 'Nama kategori maksimal 50 karakter.',
            'name.unique' => 'Nama kategori tersebut sudah terdaftar.',
        ];
    }

    /**
     * Tampilkan tabel kategori beserta form tambah/edit inline.
     */
    public function index(Request $request): View
    {
        $this->ensureSuperAdmin();

        $categories = Category::withCount('products')->orderBy('name')->get();

        // Mode edit diaktifkan lewat query string ?edit={id} agar tetap satu halaman.
        $editing = null;
        if ($request->filled('edit')) {
            $editing = Category::withCount('products')->findOrFail((int) $request->input('edit'));
        }

        return view('admin.categories.index', compact('categories', 'editing'));
    }

    /**
     * Form tambah kategori sudah menyatu pada halaman index.
     */
    public function create(): RedirectResponse
    {
        $this->ensureSuperAdmin();

        return redirect()->route('admin.categories.index');
    }

    /**
     * Simpan kategori baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->ensureSuperAdmin();

        $data = $request->validate($this->aturanValidasi(), $this->pesanValidasi());

        // Kategori baru aktif secara default bila checkbox status tidak dikirim.
        $isActive = $request->has('is_active') ? $request->boolean('is_active') : true;

        $category = Category::create([
            'name' => $data['name'],
            'is_active' => $isActive,
        ]);

        return redirect()
            ->route('admin.categories.index')
            ->with('success', "Kategori {$category->name} berhasil ditambahkan.");
    }

    /**
     * Form edit kategori sudah menyatu pada halaman index (?edit={id}).
     */
    public function edit(int $id): RedirectResponse
    {
        $this->ensureSuperAdmin();

        $category = Category::findOrFail($id);

        return redirect()->route('admin.categories.index', ['edit' => $category->id]);
    }

    /**
     * Perbarui nama dan/atau status kategori.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $this->ensureSuperAdmin();

        $category = Category::withCount('products')->findOrFail($id);

        $data = $request->validate(
            $this->aturanValidasi($category),
            $this->pesanValidasi()
        );

        $isActive = $request->has('is_active')
            ? $request->boolean('is_active')
            : $category->is_active;

        // SRS FR-16: kategori hanya dapat dinonaktifkan bila tidak direferensikan
        // oleh produk apa pun, termasuk produk Draft dan Arsip.
        if (! $isActive && $category->products_count > 0) {
            return redirect()
                ->route('admin.categories.index', ['edit' => $category->id])
                ->withInput()
                ->with(
                    'error',
                    "Kategori {$category->name} masih digunakan oleh {$category->products_count} produk "
                    . '(termasuk Draft dan Arsip), sehingga belum dapat dinonaktifkan. '
                    . 'Pindahkan produk tersebut ke kategori lain terlebih dahulu.'
                );
        }

        $category->update([
            'name' => $data['name'],
            'is_active' => $isActive,
        ]);

        return redirect()
            ->route('admin.categories.index')
            ->with('success', "Kategori {$category->name} berhasil diperbarui.");
    }
}

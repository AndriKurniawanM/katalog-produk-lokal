<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductStoreRequest;
use App\Http\Requests\ProductUpdateRequest;
use App\Models\BusinessGroup;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        // Query dasar yang sudah dibatasi hak akses (SRS BR-04): Operator lokal
        // hanya melihat produk kelompok usahanya; Super Admin melihat semua.
        // Perbandingan di-cast ke integer supaya tipe data driver (int/string)
        // tidak menghasilkan query kosong, dan operator tanpa kelompok usaha
        // ditolak secara eksplisit (bukan tabel kosong tanpa penjelasan).
        $baseQuery = Product::query();

        if ($user && $user->isOperator()) {
            abort_if(blank($user->business_group_id), 403, 'Akun operator belum terhubung ke kelompok usaha. Hubungi Super Admin.');

            $baseQuery->where('business_group_id', (int) $user->business_group_id);
        }

        // Filter status dari query string (?status=active|draft|archived).
        // Nilai di luar daftar resmi diabaikan agar tabel tetap menampilkan semua produk.
        $statusFilter = (string) $request->query('status', '');
        if (! in_array($statusFilter, [Product::STATUS_ACTIVE, Product::STATUS_DRAFT, Product::STATUS_ARCHIVED], true)) {
            $statusFilter = '';
        }

        // Hitungan per status memakai salinan query dasar (sebelum filter status)
        // agar angka pada tab selalu menunjukkan total seluruh produk pengguna.
        $statusCounts = [
            'all' => (clone $baseQuery)->count(),
            Product::STATUS_ACTIVE => (clone $baseQuery)->where('status', Product::STATUS_ACTIVE)->count(),
            Product::STATUS_DRAFT => (clone $baseQuery)->where('status', Product::STATUS_DRAFT)->count(),
            Product::STATUS_ARCHIVED => (clone $baseQuery)->where('status', Product::STATUS_ARCHIVED)->count(),
        ];

        $query = (clone $baseQuery)->with(['category', 'businessGroup']);

        if ($statusFilter !== '') {
            $query->where('status', $statusFilter);
        }

        // Pencarian nama produk dari toolbar daftar produk (?q=...).
        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where('name', 'like', '%'.$search.'%');
        }

        $products = $query->latest()->get();

        return view('admin.products.index', compact('products', 'statusFilter', 'statusCounts', 'search'));
    }

    public function create()
    {
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $businessGroups = Auth::user()->isSuperAdmin() ? BusinessGroup::orderBy('name')->get() : collect();

        return view('admin.products.form', compact('categories', 'businessGroups'));
    }

    /**
     * Pratinjau produk (SRS FR-11).
     *
     * Merender data form yang sedang diisi apa adanya (termasuk perubahan yang
     * belum disimpan) sebagai View — bukan redirect. Pratinjau TIDAK menyimpan
     * perubahan, TIDAK mengubah status, dan TIDAK mencatat event view publik.
     */
    public function preview(Request $request): View
    {
        $user = $request->user();

        abort_if($user === null, 403, 'Anda harus masuk untuk melihat pratinjau produk.');

        // Produk yang sedang diedit dipakai sebagai dasar tampilan (foto, kelompok
        // usaha, slug) tetapi hanya dibaca — tidak pernah dipanggil save().
        $existing = null;
        if ($request->filled('product_id')) {
            $existing = Product::with(['category', 'businessGroup'])
                ->find((int) $request->input('product_id'));

            if ($existing !== null) {
                // Operator hanya boleh mempratinjau produk kelompok usahanya (BR-04).
                Gate::authorize('update', $existing);
            }
        }

        // Kategori mengikuti pilihan pada form; jatuh ke kategori tersimpan bila kosong.
        $categoryId = (int) $request->input('category_id', 0);
        $category = $categoryId > 0 ? Category::find($categoryId) : null;

        // Kelompok usaha: operator selalu memakai kelompoknya sendiri (BR-04).
        $businessGroupId = $user->isOperator()
            ? (int) $user->business_group_id
            : (int) $request->input('business_group_id', 0);

        if ($businessGroupId === 0 && $existing !== null) {
            $businessGroupId = (int) $existing->business_group_id;
        }

        $businessGroup = $businessGroupId > 0 ? BusinessGroup::find($businessGroupId) : null;
        $status = $this->normalisasiStatus($request->input('status'));

        // Semua nilai dinormalisasi ke array biasa supaya view tidak perlu tahu
        // apakah data berasal dari form tambah, form edit, atau request mentah.
        $data = [
            'product_id' => $existing?->id,
            'name' => (string) $request->input('name', ''),
            'price' => $request->filled('price') ? (float) $request->input('price') : 0.0,
            'description' => $request->filled('description') ? (string) $request->input('description') : null,
            'category_id' => $categoryId > 0 ? $categoryId : null,
            'category_name' => $category->name ?? $existing?->category?->name ?? 'Umum',
            'business_group_name' => $businessGroup?->name ?? $existing?->businessGroup?->name ?? 'UMKM Mitra',
            'status' => $status,
            'status_label' => $this->labelStatus($status),
            'featured' => $request->boolean('featured'),
            'whatsapp_number' => $request->filled('whatsapp_number') ? (string) $request->input('whatsapp_number') : null,
            'shopee_url' => $request->filled('shopee_url') ? (string) $request->input('shopee_url') : null,
            'image_url' => $existing?->image_url,
        ];

        return view('admin.products.preview', compact('data'));
    }

    /**
     * Normalisasi nilai status form (label UI maupun lower-case).
     */
    private function normalisasiStatus(mixed $status): string
    {
        $map = [
            'Aktif' => Product::STATUS_ACTIVE,
            'active' => Product::STATUS_ACTIVE,
            'Draft' => Product::STATUS_DRAFT,
            'draft' => Product::STATUS_DRAFT,
            'Arsip' => Product::STATUS_ARCHIVED,
            'archived' => Product::STATUS_ARCHIVED,
        ];

        return $map[(string) $status] ?? Product::STATUS_DRAFT;
    }

    /**
     * Label status untuk ditampilkan di halaman pratinjau.
     */
    private function labelStatus(string $status): string
    {
        return [
            Product::STATUS_ACTIVE => 'Aktif',
            Product::STATUS_DRAFT => 'Draft',
            Product::STATUS_ARCHIVED => 'Arsip',
        ][$status] ?? 'Draft';
    }

    public function store(ProductStoreRequest $request)
    {
        $data = $request->validated();
        $user = $request->user();

        // 1. Tangani upload file image
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        $product = new Product($data);

        // 2. Set business_group_id sesuai role
        if ($user->isOperator()) {
            $product->business_group_id = $user->business_group_id;
        } else {
            $product->business_group_id = $data['business_group_id'] ?? null;
        }

        // 3. Set created_by dan generate slug stabil
        $product->created_by = $user->id;
        $product->slug = Str::slug($data['name']).'-'.Str::random(6);

        $product->save();

        return redirect()->route('admin.products.index')->with('success', 'Produk berhasil dibuat.');
    }

    public function edit(Product $product)
    {
        $user = Auth::user();

        // Otorisasi terpusat via ProductPolicy (operator hanya kelompok usahanya — SRS BR-04)
        Gate::authorize('update', $product);

        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $businessGroups = $user->isSuperAdmin() ? BusinessGroup::orderBy('name')->get() : collect();

        return view('admin.products.form', compact('product', 'categories', 'businessGroups'));
    }

    public function update(ProductUpdateRequest $request, Product $product)
    {
        $user = Auth::user();

        // Otorisasi terpusat via ProductPolicy (operator hanya kelompok usahanya — SRS BR-04)
        Gate::authorize('update', $product);

        $data = $request->validated();

        // 1. Jika ada upload foto baru, hapus foto lama dari storage.
        // Nilai `image` berupa URL eksternal (mis. placeholder seeder) tidak dihapus.
        if ($request->hasFile('image')) {
            if ($product->image
                && ! Str::startsWith($product->image, ['http://', 'https://'])
                && Storage::disk('public')->exists($product->image)) {
                Storage::disk('public')->delete($product->image);
            }
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        // 2. JANGAN ubah created_by dan slug
        unset($data['created_by'], $data['slug']);

        $product->fill($data);

        // 3. Hanya Super Admin yang boleh mengubah business_group_id
        if ($user->isSuperAdmin() && isset($data['business_group_id'])) {
            $product->business_group_id = $data['business_group_id'];
        }

        $product->save();

        return redirect()->route('admin.products.index')->with('success', 'Produk berhasil diperbarui.');
    }

    /**
     * QR Code produk (SRS FR-13).
     *
     * Hanya tersedia untuk produk tersimpan berstatus Aktif. QR mengarah ke
     * URL detail publik berbasis slug stabil. Gambar dibuat melalui API publik
     * (tanpa dependency composer) lalu diproksikan agar bisa ditampilkan
     * langsung di browser maupun diunduh sebagai PNG (tambahkan ?download=1).
     */
    public function qr(Product $product): Response
    {
        // Operator hanya untuk produk kelompok usahanya sendiri (BR-04).
        Gate::authorize('qr', $product);

        abort_unless($product->isActive(), 404, 'QR Code hanya tersedia untuk produk berstatus Aktif.');

        $targetUrl = route('catalog.show', $product->slug);
        $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data='.urlencode($targetUrl);

        try {
            $response = Http::timeout(10)->get($qrUrl);
        } catch (ConnectionException) {
            $response = null;
        }

        // Bila server tidak dapat menjangkau API QR, arahkan browser langsung
        // ke URL gambar sebagai fallback (tetap menampilkan QR).
        if ($response === null || ! $response->successful() || $response->body() === '') {
            return redirect()->away($qrUrl);
        }

        $content = $response->body();
        $filename = 'qr-'.$product->slug.'.png';

        if (request()->boolean('download')) {
            return response()->streamDownload(static function () use ($content): void {
                echo $content;
            }, $filename, ['Content-Type' => 'image/png']);
        }

        return response($content, 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    public function archive(Product $product)
    {
        Gate::authorize('archive', $product);

        $product->update(['status' => Product::STATUS_ARCHIVED]);

        return redirect()->route('admin.products.index')->with('success', 'Produk berhasil diarsipkan.');
    }

    /**
     * Memulihkan produk berstatus Arsip menjadi Draft.
     *
     * Produk arsip tidak dihapus permanen (SRS BR-13) sehingga perlu jalur
     * resmi untuk mengaktifkannya kembali. Status dipulihkan ke Draft, bukan
     * langsung Aktif, agar aturan publikasi (BR-11: wajib foto + kanal valid)
     * tetap diperiksa lewat form edit sebelum produk tampil di publik.
     */
    public function draft(Product $product)
    {
        // Operator hanya boleh memulihkan produk kelompok usahanya (SRS BR-04).
        Gate::authorize('update', $product);

        abort_unless(
            $product->isArchived(),
            422,
            'Hanya produk berstatus Arsip yang dapat dipulihkan menjadi Draft.'
        );

        $product->update(['status' => Product::STATUS_DRAFT]);

        return redirect()->route('admin.products.index')->with('success', 'Produk arsip dipulihkan menjadi Draft.');
    }

    public function destroy(Product $product)
    {
        Gate::authorize('delete', $product);

        abort(403, 'Produk tidak boleh dihapus secara permanen; gunakan fitur pengarsipan.');
    }
}

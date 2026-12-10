@extends('layouts.admin')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-[#7B1F2B]">Kelola Kategori</h1>
    <p class="text-xs text-gray-500">
        Tambah, ubah, dan nonaktifkan kategori produk. Total: <span class="font-semibold text-[#7B1F2B]">{{ $categories->count() }}</span> kategori.
    </p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    <!-- Tabel Kategori -->
    <div class="lg:col-span-2 bg-white border border-gray-200 rounded-xl overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-[#FAF1F2] text-[#7B1F2B] text-xs uppercase font-bold border-b border-red-100">
                    <tr>
                        <th class="px-4 py-3">Nama Kategori</th>
                        <th class="px-4 py-3 text-center">Produk</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($categories as $category)
                        <tr class="hover:bg-gray-50 {{ ($editing && $editing->id === $category->id) ? 'bg-[#FAF1F2]' : '' }}">
                            <td class="px-4 py-3 font-semibold text-gray-900">{{ $category->name }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="text-[10px] bg-gray-100 text-gray-700 font-bold px-2 py-1 rounded">{{ $category->products_count }}</span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if($category->is_active)
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-green-100 text-green-800">Aktif</span>
                                @else
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-red-100 text-red-800">Nonaktif</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                <div class="flex items-center justify-center space-x-2 text-xs">
                                    <a href="{{ route('admin.categories.index', ['edit' => $category->id]) }}" class="font-semibold text-blue-600 hover:underline">Edit</a>

                                    <span class="text-gray-300">|</span>

                                    <form action="{{ route('admin.categories.update', $category->id) }}" method="POST" class="inline" onsubmit="return confirm('Ubah status kategori ini?')">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="name" value="{{ $category->name }}">
                                        <input type="hidden" name="is_active" value="{{ $category->is_active ? 0 : 1 }}">
                                        <button type="submit" class="font-semibold {{ $category->is_active ? 'text-red-600' : 'text-emerald-600' }} hover:underline">
                                            {{ $category->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-10 text-center text-sm text-gray-500">Belum ada kategori terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Form Tambah / Edit Kategori -->
    <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
        <h2 class="text-sm font-bold text-[#7B1F2B] mb-4">
            {{ $editing ? 'Edit Kategori' : 'Tambah Kategori Baru' }}
        </h2>

        <form
            action="{{ $editing ? route('admin.categories.update', $editing->id) : route('admin.categories.store') }}"
            method="POST"
            class="space-y-4"
        >
            @csrf
            @if($editing)
                @method('PUT')
            @endif

            <div>
                <label for="name" class="block text-xs font-bold text-gray-700 mb-1">Nama Kategori *</label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    maxlength="50"
                    required
                    value="{{ old('name', $editing->name ?? '') }}"
                    placeholder="Contoh: Makanan"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-[#7B1F2B] focus:outline-none @error('name') border-red-500 @else border-gray-300 @enderror"
                >
                @error('name')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="p-3 bg-gray-50 border border-gray-200 rounded-lg">
                <label class="flex items-center cursor-pointer">
                    <input type="hidden" name="is_active" value="0">
                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        {{ old('is_active', $editing->is_active ?? true) ? 'checked' : '' }}
                        class="rounded text-[#7B1F2B] focus:ring-[#7B1F2B] w-4 h-4"
                    >
                    <span class="ml-2 text-xs font-bold text-gray-800">Kategori aktif</span>
                </label>
                <p class="text-[11px] text-gray-400 mt-1">Kategori yang masih dipakai produk tidak dapat dinonaktifkan (FR-16).</p>
            </div>

            <div class="flex items-center space-x-2 pt-2 border-t border-gray-100">
                <button type="submit" class="px-4 py-2 bg-[#7B1F2B] hover:bg-[#5D1720] text-white text-xs font-semibold rounded-lg shadow transition">
                    {{ $editing ? 'Simpan Perubahan' : 'Tambah Kategori' }}
                </button>
                @if($editing)
                    <a href="{{ route('admin.categories.index') }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg transition">
                        Batal
                    </a>
                @endif
            </div>
        </form>
    </div>
</div>

<p class="mt-4 text-xs text-gray-500">
    Kategori awal sistem: Makanan, Minuman, Kerajinan, Pertanian, Lainnya. Kategori tidak dapat dihapus, hanya dinonaktifkan.
</p>
@endsection

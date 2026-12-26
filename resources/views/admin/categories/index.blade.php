@extends('layouts.admin')

@section('title', 'Kelola Kategori')

@section('content')
    <p class="font-body text-body-md text-light-on-surface-variant -mt-2">
        Tambah, ubah, dan nonaktifkan kategori produk. Total:
        <span class="font-label text-label-md text-light-on-surface">{{ $categories->count() }}</span> kategori.
    </p>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <!-- Tabel Kategori -->
        <div class="lg:col-span-2 w-full overflow-x-auto bg-light-surface border border-light-outline-variant rounded-lg shadow-sm">
            <table class="w-full text-left border-collapse">
                <thead class="bg-light-surface-container-low border-b border-light-outline-variant">
                    <tr>
                        <th scope="col" class="px-4 py-3.5 font-label text-label-md text-light-on-surface-variant">Nama Kategori</th>
                        <th scope="col" class="px-4 py-3.5 font-label text-label-md text-light-on-surface-variant text-center">Produk</th>
                        <th scope="col" class="px-4 py-3.5 font-label text-label-md text-light-on-surface-variant text-center">Status</th>
                        <th scope="col" class="px-4 py-3.5 font-label text-label-md text-light-on-surface-variant text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-light-outline-variant">
                    @forelse($categories as $category)
                        <tr class="hover:bg-light-surface-container-low {{ ($editing && $editing->id === $category->id) ? 'bg-light-primary-container' : '' }}">
                            <td class="px-4 py-3.5 font-label text-label-lg text-light-on-surface">{{ $category->name }}</td>
                            <td class="px-4 py-3.5 text-center">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-light-surface-container text-light-on-surface font-label text-label-md tabular-nums">
                                    {{ $category->products_count }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                @if($category->is_active)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-success-container text-on-success-container font-label text-label-md">Aktif</span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-light-error-container text-light-on-error-container font-label text-label-md">Nonaktif</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.categories.index', ['edit' => $category->id]) }}"
                                       class="px-3 py-1.5 rounded-md border border-light-outline-variant text-light-on-surface hover:bg-light-surface-container font-label text-label-md whitespace-nowrap">
                                        Ubah
                                    </a>

                                    <form action="{{ route('admin.categories.update', $category->id) }}" method="POST" class="inline"
                                          onsubmit="return confirm('Ubah status kategori ini?')">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="name" value="{{ $category->name }}">
                                        <input type="hidden" name="is_active" value="{{ $category->is_active ? 0 : 1 }}">
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded-md border font-label text-label-md whitespace-nowrap {{ $category->is_active ? 'border-light-error text-light-error hover:bg-light-error-container' : 'border-light-primary text-light-primary hover:bg-light-primary-container' }}">
                                            {{ $category->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-10 text-center font-body text-body-md text-light-on-surface-variant">
                                Belum ada kategori terdaftar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Form Tambah / Edit Kategori -->
        <div class="bg-light-surface border border-light-outline-variant rounded-lg p-6 shadow-sm flex flex-col gap-4">
            <h2 class="font-headline text-title-lg text-light-on-surface">
                {{ $editing ? 'Edit Kategori' : 'Tambah Kategori Baru' }}
            </h2>

            <form action="{{ $editing ? route('admin.categories.update', $editing->id) : route('admin.categories.store') }}"
                  method="POST"
                  class="flex flex-col gap-4">
                @csrf
                @if($editing)
                    @method('PUT')
                @endif

                <div class="flex flex-col gap-1.5">
                    <label for="name" class="font-label text-label-md text-light-on-surface">Nama Kategori *</label>
                    <input type="text" id="name" name="name" maxlength="50" required
                           value="{{ old('name', $editing->name ?? '') }}"
                           placeholder="Contoh: Makanan"
                           class="w-full rounded-md border bg-light-surface px-3.5 py-2.5 text-body-md text-light-on-surface placeholder:text-light-on-surface-variant focus:border-light-primary focus:ring-1 focus:ring-light-primary {{ $errors->has('name') ? 'border-red-500' : 'border-light-outline-variant' }}">
                    @error('name')
                        <p class="font-body text-body-md text-light-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="p-4 bg-light-surface-container-low border border-light-outline-variant rounded-md flex flex-col gap-1">
                    <label class="flex items-center gap-2.5 cursor-pointer">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1"
                               {{ old('is_active', $editing->is_active ?? true) ? 'checked' : '' }}
                               class="rounded text-light-primary focus:ring-light-primary w-4 h-4">
                        <span class="font-label text-label-lg text-light-on-surface">Kategori aktif</span>
                    </label>
                    <p class="font-body text-body-md text-light-on-surface-variant">
                        Kategori yang masih dipakai produk tidak dapat dinonaktifkan (FR-16).
                    </p>
                </div>

                <div class="flex items-center gap-2 pt-4 border-t border-light-outline-variant">
                    <button type="submit"
                            class="px-5 py-2.5 rounded-md bg-light-primary text-light-on-primary font-label text-label-lg hover:opacity-95 transition-opacity duration-state-change">
                        {{ $editing ? 'Simpan Perubahan' : 'Tambah Kategori' }}
                    </button>
                    @if($editing)
                        <a href="{{ route('admin.categories.index') }}"
                           class="px-5 py-2.5 rounded-md border border-light-outline-variant bg-light-surface text-light-on-surface font-label text-label-lg hover:bg-light-surface-container-low transition-colors duration-state-change">
                            Batal
                        </a>
                    @endif
                </div>
            </form>
        </div>

    </div>

    <p class="font-label text-label-md text-light-on-surface-variant">
        Kategori awal sistem: Makanan, Minuman, Kerajinan, Pertanian, Lainnya.
        Kategori tidak dapat dihapus, hanya dinonaktifkan.
    </p>
@endsection

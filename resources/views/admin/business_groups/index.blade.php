@extends('layouts.admin')

@section('title', 'Kelompok Usaha')

@section('content')
    <!-- Toolbar -->
    <section class="bg-light-surface border border-light-outline-variant rounded-lg p-4 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
        <p class="font-body text-body-md text-light-on-surface-variant">
            Kelola data kelompok usaha (UMKM) yang menaungi operator dan produk. Total:
            <span class="font-label text-label-md text-light-on-surface">{{ $businessGroups->count() }}</span> kelompok.
        </p>
        <a href="{{ route('admin.business-groups.create') }}"
           class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-md bg-light-primary text-light-on-primary font-label text-label-lg hover:opacity-95 transition-opacity duration-state-change whitespace-nowrap">
            <span class="material-symbols-outlined text-title-md" aria-hidden="true">add</span>
            <span>Tambah Kelompok Usaha</span>
        </a>
    </section>

    <!-- Tabel Kelompok Usaha -->
    <div class="w-full overflow-x-auto bg-light-surface border border-light-outline-variant rounded-lg shadow-sm">
        <table class="w-full text-left border-collapse">
            <thead class="bg-light-surface-container-low border-b border-light-outline-variant">
                <tr>
                    <th scope="col" class="px-4 py-3.5 font-label text-label-md text-light-on-surface-variant">Nama Kelompok</th>
                    <th scope="col" class="px-4 py-3.5 font-label text-label-md text-light-on-surface-variant">Kontak</th>
                    <th scope="col" class="px-4 py-3.5 font-label text-label-md text-light-on-surface-variant">Alamat</th>
                    <th scope="col" class="px-4 py-3.5 font-label text-label-md text-light-on-surface-variant text-center">Operator</th>
                    <th scope="col" class="px-4 py-3.5 font-label text-label-md text-light-on-surface-variant text-center">Produk</th>
                    <th scope="col" class="px-4 py-3.5 font-label text-label-md text-light-on-surface-variant text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-light-outline-variant">
                @forelse($businessGroups as $businessGroup)
                    <tr class="hover:bg-light-surface-container-low">
                        <td class="px-4 py-3.5">
                            <span class="block font-label text-label-lg text-light-on-surface">{{ $businessGroup->name }}</span>
                            @if($businessGroup->description)
                                <span class="block font-body text-body-md text-light-on-surface-variant">{{ Str::limit($businessGroup->description, 80) }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 font-body text-body-md text-light-on-surface-variant">{{ $businessGroup->contact ?: '-' }}</td>
                        <td class="px-4 py-3.5 font-body text-body-md text-light-on-surface-variant">{{ $businessGroup->address ? Str::limit($businessGroup->address, 60) : '-' }}</td>
                        <td class="px-4 py-3.5 text-center">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-light-primary-container text-light-on-primary-container font-label text-label-md tabular-nums">
                                {{ $businessGroup->users_count }}
                            </span>
                        </td>
                        <td class="px-4 py-3.5 text-center">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-light-surface-container text-light-on-surface font-label text-label-md tabular-nums">
                                {{ $businessGroup->products_count }}
                            </span>
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="flex items-center justify-end">
                                <a href="{{ route('admin.business-groups.edit', $businessGroup->id) }}"
                                   class="px-3 py-1.5 rounded-md border border-light-outline-variant text-light-on-surface hover:bg-light-surface-container font-label text-label-md whitespace-nowrap">
                                    Ubah
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center font-body text-body-md text-light-on-surface-variant">
                            Belum ada kelompok usaha terdaftar.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <p class="font-label text-label-md text-light-on-surface-variant">
        Kelompok usaha tidak dapat dihapus permanen karena terhubung ke akun operator dan riwayat produk (BR-04).
    </p>
@endsection

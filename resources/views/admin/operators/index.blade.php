@extends('layouts.admin')

@section('title', 'Manajemen Operator')

@section('content')
    <div class="flex flex-wrap items-center gap-3 -mt-2">
        <span class="px-2.5 py-0.5 rounded-full bg-accent-container text-on-accent-container font-label text-label-sm">Khusus Super Admin</span>
        <p class="font-body text-body-md text-light-on-surface-variant">
            Kelola akun operator desa yang dapat menambah dan memperbarui data produk UMKM. Total:
            <span class="font-label text-label-md text-light-on-surface">{{ $operators->count() }}</span> akun.
        </p>
    </div>

    <!-- Toolbar -->
    <section class="bg-light-surface border border-light-outline-variant rounded-lg p-4 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
        <p class="font-body text-body-md text-light-on-surface-variant">
            Akun yang dinonaktifkan tidak dapat login dan akan langsung dikeluarkan dari sesi admin pada request berikutnya.
        </p>
        <a href="{{ route('admin.operators.create') }}"
           class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-md bg-light-primary text-light-on-primary font-label text-label-lg hover:opacity-95 transition-opacity duration-state-change whitespace-nowrap">
            <span class="material-symbols-outlined text-title-md" aria-hidden="true">person_add</span>
            <span>Tambah Operator</span>
        </a>
    </section>

    <!-- Tabel Operator -->
    <div class="w-full overflow-x-auto bg-light-surface border border-light-outline-variant rounded-lg shadow-sm">
        <table class="w-full text-left border-collapse">
            <thead class="bg-light-surface-container-low border-b border-light-outline-variant">
                <tr>
                    <th scope="col" class="px-4 py-3.5 font-label text-label-md text-light-on-surface-variant">Nama Operator</th>
                    <th scope="col" class="px-4 py-3.5 font-label text-label-md text-light-on-surface-variant">Email</th>
                    <th scope="col" class="px-4 py-3.5 font-label text-label-md text-light-on-surface-variant">Peran</th>
                    <th scope="col" class="px-4 py-3.5 font-label text-label-md text-light-on-surface-variant">Status Akun</th>
                    <th scope="col" class="px-4 py-3.5 font-label text-label-md text-light-on-surface-variant text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-light-outline-variant">
                @forelse($operators as $operator)
                    <tr class="hover:bg-light-surface-container-low">
                        <td class="px-4 py-3.5">
                            <div class="flex flex-col gap-0.5">
                                <span class="font-label text-label-lg text-light-on-surface">{{ $operator->name }}</span>
                                <span class="font-body text-body-md text-light-on-surface-variant">
                                    @if($operator->businessGroup)
                                        {{ $operator->businessGroup->name }}
                                    @else
                                        Belum terhubung ke kelompok usaha
                                    @endif
                                </span>
                            </div>
                        </td>
                        <td class="px-4 py-3.5 font-body text-body-md text-light-on-surface-variant">{{ $operator->email }}</td>
                        <td class="px-4 py-3.5">
                            @if($operator->isSuperAdmin())
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-light-primary-container text-light-on-primary-container font-label text-label-md">Super Admin</span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-light-surface-container text-light-on-surface font-label text-label-md">Operator Desa</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5">
                            @if($operator->is_active)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-success-container text-on-success-container font-label text-label-md">Aktif</span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-light-error-container text-light-on-error-container font-label text-label-md">Nonaktif</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('admin.operators.edit', $operator->id) }}"
                                   class="px-3 py-1.5 rounded-md border border-light-outline-variant text-light-on-surface hover:bg-light-surface-container font-label text-label-md whitespace-nowrap">
                                    Ubah
                                </a>
                                <form action="{{ route('admin.operators.toggle', $operator->id) }}" method="POST" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    @if($operator->is_active)
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded-md border border-light-outline-variant text-light-error hover:bg-light-error-container font-label text-label-md whitespace-nowrap">
                                            Nonaktifkan
                                        </button>
                                    @else
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded-md border border-light-primary text-light-primary hover:bg-light-primary-container font-label text-label-md whitespace-nowrap">
                                            Aktifkan
                                        </button>
                                    @endif
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-center font-body text-body-md text-light-on-surface-variant">
                            Belum ada akun operator terdaftar.
                        </td>
                    </tr>
                @endforelse

            </tbody>
        </table>
    </div>
@endsection

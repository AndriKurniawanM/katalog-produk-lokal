@extends('layouts.admin')

@section('content')
<div class="flex items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[#7B1F2B]">Kelompok Usaha</h1>
        <p class="text-xs text-gray-500">
            Kelola data kelompok usaha (UMKM) yang menaungi operator dan produk. Total: <span class="font-semibold text-[#7B1F2B]">{{ $businessGroups->count() }}</span> kelompok.
        </p>
    </div>
    <a href="{{ route('admin.business-groups.create') }}" class="px-4 py-2.5 bg-[#7B1F2B] hover:bg-[#5D1720] text-white rounded-lg text-xs font-semibold shadow transition">
        + Tambah Kelompok Usaha
    </a>
</div>

<div class="bg-white border border-gray-200 rounded-xl overflow-hidden shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-[#FAF1F2] text-[#7B1F2B] text-xs uppercase font-bold border-b border-red-100">
                <tr>
                    <th class="px-4 py-3">Nama</th>
                    <th class="px-4 py-3">Kontak</th>
                    <th class="px-4 py-3">Alamat</th>
                    <th class="px-4 py-3 text-center">Operator</th>
                    <th class="px-4 py-3 text-center">Produk</th>
                    <th class="px-4 py-3 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($businessGroups as $businessGroup)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3">
                            <span class="font-semibold text-gray-900">{{ $businessGroup->name }}</span>
                            @if($businessGroup->description)
                                <p class="text-[11px] text-gray-400 mt-0.5">{{ Str::limit($businessGroup->description, 80) }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-gray-600">
                            {{ $businessGroup->contact ?: '-' }}
                        </td>
                        <td class="px-4 py-3 text-gray-600">
                            {{ $businessGroup->address ? Str::limit($businessGroup->address, 60) : '-' }}
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span class="text-[10px] bg-[#FAF1F2] text-[#7B1F2B] font-bold px-2 py-1 rounded">
                                {{ $businessGroup->users_count }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span class="text-[10px] bg-gray-100 text-gray-700 font-bold px-2 py-1 rounded">
                                {{ $businessGroup->products_count }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <a href="{{ route('admin.business-groups.edit', $businessGroup->id) }}" class="inline-block px-3 py-1.5 bg-[#FAF1F2] hover:bg-red-100 text-[#7B1F2B] border border-red-100 rounded-lg text-xs font-semibold transition">
                                Edit
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-sm text-gray-500">
                            Belum ada kelompok usaha terdaftar.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<p class="mt-4 text-xs text-gray-500">
    Kelompok usaha tidak dapat dihapus permanen karena terhubung ke akun operator dan riwayat produk (BR-04).
</p>
@endsection

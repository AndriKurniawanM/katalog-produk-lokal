@extends('layouts.admin')

@section('content')
<div class="flex items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[#7B1F2B]">Kelola Operator</h1>
        <p class="text-xs text-gray-500">
            Lihat, tambah, ubah, dan atur status akun Operator lokal. Total: <span class="font-semibold text-[#7B1F2B]">{{ $operators->count() }}</span> akun.
        </p>
    </div>
    <a href="{{ route('admin.operators.create') }}" class="px-4 py-2.5 bg-[#7B1F2B] hover:bg-[#5D1720] text-white rounded-lg text-xs font-semibold shadow transition">
        + Tambah Operator
    </a>
</div>

<div class="bg-white border border-gray-200 rounded-xl overflow-hidden shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-[#FAF1F2] text-[#7B1F2B] text-xs uppercase font-bold border-b border-red-100">
                <tr>
                    <th class="px-4 py-3">Nama</th>
                    <th class="px-4 py-3">Email</th>
                    <th class="px-4 py-3">Kelompok Usaha</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($operators as $operator)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 font-semibold text-gray-900">{{ $operator->name }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ $operator->email }}</td>
                        <td class="px-4 py-3 text-gray-600">
                            @if($operator->businessGroup)
                                {{ $operator->businessGroup->name }}
                            @else
                                <span class="text-[10px] bg-yellow-100 text-yellow-800 font-bold px-1.5 py-0.5 rounded uppercase">Belum terhubung</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if($operator->is_active)
                                <span class="text-[10px] bg-green-100 text-green-800 font-bold px-2 py-1 rounded uppercase">Aktif</span>
                            @else
                                <span class="text-[10px] bg-gray-200 text-gray-700 font-bold px-2 py-1 rounded uppercase">Nonaktif</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center">
                            <div class="flex items-center justify-center space-x-2">
                                <a href="{{ route('admin.operators.edit', $operator->id) }}" class="px-3 py-1.5 bg-[#FAF1F2] hover:bg-red-100 text-[#7B1F2B] border border-red-100 rounded-lg text-xs font-semibold transition">
                                    Edit
                                </a>
                                <form action="{{ route('admin.operators.toggle', $operator->id) }}" method="POST" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    @if($operator->is_active)
                                        <button type="submit" class="px-3 py-1.5 bg-gray-200 hover:bg-gray-300 text-gray-800 rounded-lg text-xs font-semibold transition">
                                            Nonaktifkan
                                        </button>
                                    @else
                                        <button type="submit" class="px-3 py-1.5 bg-[#7B1F2B] hover:bg-[#5D1720] text-white rounded-lg text-xs font-semibold transition">
                                            Aktifkan
                                        </button>
                                    @endif
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-center text-sm text-gray-500">
                            Belum ada akun operator terdaftar.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<p class="mt-4 text-xs text-gray-500">
    Akun yang dinonaktifkan tidak dapat login dan akan langsung dikeluarkan dari sesi admin pada request berikutnya.
</p>
@endsection

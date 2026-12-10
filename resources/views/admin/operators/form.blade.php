@extends('layouts.admin')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.operators.index') }}" class="text-xs font-semibold text-[#7B1F2B] hover:underline">&larr; Kembali ke Daftar Operator</a>
    <h1 class="text-2xl font-bold text-[#7B1F2B] mt-2">{{ isset($operator) ? 'Edit Operator' : 'Tambah Operator' }}</h1>
    <p class="text-xs text-gray-500">
        Akun operator selalu ber-role <span class="font-semibold text-[#7B1F2B]">operator</span> dan wajib terhubung ke satu kelompok usaha.
    </p>
</div>

<div class="bg-white border border-gray-200 rounded-2xl p-6 sm:p-8 max-w-3xl shadow-sm">
    <form
        action="{{ isset($operator) ? route('admin.operators.update', $operator->id) : route('admin.operators.store') }}"
        method="POST"
        class="space-y-6"
    >
        @csrf
        @if(isset($operator))
            @method('PUT')
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Nama -->
            <div>
                <label for="name" class="block text-xs font-bold text-gray-700 mb-1">Nama Lengkap *</label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name', $operator->name ?? '') }}"
                    placeholder="Siti Aminah"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-[#7B1F2B] focus:outline-none @error('name') border-red-500 @else border-gray-300 @enderror"
                >
                @error('name')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Email -->
            <div>
                <label for="email" class="block text-xs font-bold text-gray-700 mb-1">Email *</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email', $operator->email ?? '') }}"
                    placeholder="operator@kataloglokal.id"
                    autocomplete="off"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-[#7B1F2B] focus:outline-none @error('email') border-red-500 @else border-gray-300 @enderror"
                >
                <p class="text-[11px] text-gray-400 mt-1">Digunakan untuk login dan harus unik.</p>
                @error('email')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Password -->
            <div>
                <label for="password" class="block text-xs font-bold text-gray-700 mb-1">
                    Password {{ isset($operator) ? '(opsional saat edit)' : '*' }}
                </label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="{{ isset($operator) ? 'Kosongkan bila tidak diubah' : 'Minimal 8 karakter' }}"
                    autocomplete="new-password"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-[#7B1F2B] focus:outline-none @error('password') border-red-500 @else border-gray-300 @enderror"
                >
                @if(isset($operator))
                    <p class="text-[11px] text-gray-400 mt-1">Biarkan kosong agar password lama tetap dipakai.</p>
                @endif
                @error('password')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Konfirmasi Password -->
            <div>
                <label for="password_confirmation" class="block text-xs font-bold text-gray-700 mb-1">
                    Konfirmasi Password {{ isset($operator) ? '(opsional saat edit)' : '*' }}
                </label>
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    placeholder="Ulangi password"
                    autocomplete="new-password"
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-[#7B1F2B] focus:outline-none"
                >
            </div>

            <!-- Kelompok Usaha -->
            <div class="md:col-span-2">
                <label for="business_group_id" class="block text-xs font-bold text-gray-700 mb-1">Kelompok Usaha *</label>
                <select
                    id="business_group_id"
                    name="business_group_id"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-[#7B1F2B] focus:outline-none bg-white @error('business_group_id') border-red-500 @else border-gray-300 @enderror"
                >
                    <option value="">Pilih Kelompok Usaha...</option>
                    @foreach($businessGroups as $group)
                        <option value="{{ $group->id }}" {{ (string) old('business_group_id', $operator->business_group_id ?? '') === (string) $group->id ? 'selected' : '' }}>
                            {{ $group->name }}
                        </option>
                    @endforeach
                </select>
                <p class="text-[11px] text-gray-400 mt-1">Operator hanya dapat mengelola produk milik kelompok usaha ini (BR-04).</p>
                @error('business_group_id')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>

        @if(isset($operator))
            <div class="p-3 bg-gray-50 border border-gray-200 rounded-lg">
                <span class="text-[11px] text-gray-600">
                    Status akun saat ini:
                    @if($operator->is_active)
                        <span class="text-[10px] bg-green-100 text-green-800 font-bold px-2 py-1 rounded uppercase">Aktif</span>
                    @else
                        <span class="text-[10px] bg-gray-200 text-gray-700 font-bold px-2 py-1 rounded uppercase">Nonaktif</span>
                    @endif
                    &mdash; ubah status melalui tombol di halaman daftar operator.
                </span>
            </div>
        @endif

        <!-- Tombol Aksi -->
        <div class="flex items-center justify-end space-x-3 pt-6 border-t border-gray-100">
            <a href="{{ route('admin.operators.index') }}" class="px-5 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold text-xs rounded-lg transition">
                Batal
            </a>
            <button type="submit" class="px-6 py-2.5 bg-[#7B1F2B] hover:bg-[#5D1720] text-white font-semibold text-xs rounded-lg shadow transition">
                {{ isset($operator) ? 'Simpan Perubahan' : 'Simpan Operator' }}
            </button>
        </div>
    </form>
</div>
@endsection

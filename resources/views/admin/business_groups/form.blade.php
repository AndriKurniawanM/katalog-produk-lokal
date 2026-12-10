@extends('layouts.admin')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.business-groups.index') }}" class="text-xs font-semibold text-[#7B1F2B] hover:underline">&larr; Kembali ke Daftar Kelompok Usaha</a>
    <h1 class="text-2xl font-bold text-[#7B1F2B] mt-2">{{ isset($businessGroup) ? 'Edit Kelompok Usaha' : 'Tambah Kelompok Usaha' }}</h1>
    <p class="text-xs text-gray-500">
        Data kelompok usaha menjadi acuan pembatasan akses produk operator (BR-04). Nama wajib diisi dan tidak boleh ganda.
    </p>
</div>

<div class="bg-white border border-gray-200 rounded-2xl p-6 sm:p-8 max-w-3xl shadow-sm">
    <form
        action="{{ isset($businessGroup) ? route('admin.business-groups.update', $businessGroup->id) : route('admin.business-groups.store') }}"
        method="POST"
        class="space-y-6"
    >
        @csrf
        @if(isset($businessGroup))
            @method('PUT')
        @endif

        <!-- Nama -->
        <div>
            <label for="name" class="block text-xs font-bold text-gray-700 mb-1">Nama Kelompok Usaha *</label>
            <input
                type="text"
                id="name"
                name="name"
                value="{{ old('name', $businessGroup->name ?? '') }}"
                placeholder="KWT Melati Mandiri"
                class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-[#7B1F2B] focus:outline-none @error('name') border-red-500 @else border-gray-300 @enderror"
            >
            <p class="text-[11px] text-gray-400 mt-1">Maksimal 100 karakter dan harus unik.</p>
            @error('name')
                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- Deskripsi -->
        <div>
            <label for="description" class="block text-xs font-bold text-gray-700 mb-1">Deskripsi</label>
            <textarea
                id="description"
                name="description"
                rows="3"
                placeholder="Kelompok Wanita Tani pengolah makanan dan kerajinan lokal."
                class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-[#7B1F2B] focus:outline-none @error('description') border-red-500 @else border-gray-300 @enderror"
            >{{ old('description', $businessGroup->description ?? '') }}</textarea>
            <p class="text-[11px] text-gray-400 mt-1">Opsional, maksimal 1000 karakter.</p>
            @error('description')
                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- Kontak -->
        <div>
            <label for="contact" class="block text-xs font-bold text-gray-700 mb-1">Kontak</label>
            <input
                type="text"
                id="contact"
                name="contact"
                value="{{ old('contact', $businessGroup->contact ?? '') }}"
                placeholder="081234567890"
                class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-[#7B1F2B] focus:outline-none @error('contact') border-red-500 @else border-gray-300 @enderror"
            >
            <p class="text-[11px] text-gray-400 mt-1">Opsional, misalnya nomor WhatsApp atau telepon (maks. 50 karakter).</p>
            @error('contact')
                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- Alamat -->
        <div>
            <label for="address" class="block text-xs font-bold text-gray-700 mb-1">Alamat</label>
            <textarea
                id="address"
                name="address"
                rows="3"
                placeholder="Desa Sukamaju No. 12, Jawa Timur"
                class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-[#7B1F2B] focus:outline-none @error('address') border-red-500 @else border-gray-300 @enderror"
            >{{ old('address', $businessGroup->address ?? '') }}</textarea>
            <p class="text-[11px] text-gray-400 mt-1">Opsional, maksimal 255 karakter.</p>
            @error('address')
                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        @if(isset($businessGroup))
            <div class="p-3 bg-gray-50 border border-gray-200 rounded-lg text-[11px] text-gray-600">
                Kelompok ini menaungi
                <span class="font-semibold text-[#7B1F2B]">{{ $businessGroup->users()->count() }}</span> akun operator dan
                <span class="font-semibold text-[#7B1F2B]">{{ $businessGroup->products()->count() }}</span> produk.
                Perubahan nama langsung terlihat pada data operator &amp; produk terkait.
            </div>
        @endif

        <!-- Tombol Aksi -->
        <div class="flex items-center justify-end space-x-3 pt-6 border-t border-gray-100">
            <a href="{{ route('admin.business-groups.index') }}" class="px-5 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold text-xs rounded-lg transition">
                Batal
            </a>
            <button type="submit" class="px-6 py-2.5 bg-[#7B1F2B] hover:bg-[#5D1720] text-white font-semibold text-xs rounded-lg shadow transition">
                {{ isset($businessGroup) ? 'Simpan Perubahan' : 'Simpan Kelompok Usaha' }}
            </button>
        </div>
    </form>
</div>
@endsection

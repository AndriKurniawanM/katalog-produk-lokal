@extends('layouts.admin')

@section('title', isset($businessGroup) ? 'Edit Kelompok Usaha' : 'Tambah Kelompok Usaha')

@section('back')
    <a href="{{ route('admin.business-groups.index') }}"
       class="inline-flex items-center gap-1.5 text-light-on-surface-variant hover:text-light-on-surface font-label text-label-md whitespace-nowrap">
        <span class="material-symbols-outlined text-title-lg" aria-hidden="true">arrow_back</span>
        <span class="hidden sm:inline">Kembali ke Daftar Kelompok Usaha</span>
    </a>
@endsection

@section('content')
    @php
        $inputBase = 'w-full rounded-md border bg-light-surface px-3.5 py-2.5 text-body-md text-light-on-surface placeholder:text-light-on-surface-variant focus:border-light-primary focus:ring-1 focus:ring-light-primary';
        $borderIdle = 'border-light-outline-variant';
        $borderError = 'border-red-500';
    @endphp

    <p class="font-body text-body-md text-light-on-surface-variant -mt-2">
        Data kelompok usaha menjadi acuan pembatasan akses produk operator (BR-04).
        Nama wajib diisi dan tidak boleh ganda.
    </p>

    <form action="{{ isset($businessGroup) ? route('admin.business-groups.update', $businessGroup->id) : route('admin.business-groups.store') }}"
          method="POST"
          class="bg-light-surface border border-light-outline-variant rounded-lg p-6 sm:p-8 shadow-sm flex flex-col gap-6 max-w-3xl">
        @csrf
        @if(isset($businessGroup))
            @method('PUT')
        @endif

        <!-- Nama -->
        <div class="flex flex-col gap-1.5">
            <label for="name" class="font-label text-label-md text-light-on-surface">Nama Kelompok Usaha *</label>
            <input type="text" id="name" name="name"
                   value="{{ old('name', $businessGroup->name ?? '') }}"
                   placeholder="KWT Melati Mandiri"
                   class="{{ $inputBase }} {{ $errors->has('name') ? $borderError : $borderIdle }}">
            <p class="font-body text-body-md text-light-on-surface-variant">Maksimal 100 karakter dan harus unik.</p>
            @error('name')
                <p class="font-body text-body-md text-light-error">{{ $message }}</p>
            @enderror
        </div>

        <!-- Deskripsi -->
        <div class="flex flex-col gap-1.5">
            <label for="description" class="font-label text-label-md text-light-on-surface">Deskripsi</label>
            <textarea id="description" name="description" rows="3"
                      placeholder="Kelompok Wanita Tani pengolah makanan dan kerajinan lokal."
                      class="{{ $inputBase }} {{ $errors->has('description') ? $borderError : $borderIdle }}">{{ old('description', $businessGroup->description ?? '') }}</textarea>
            <p class="font-body text-body-md text-light-on-surface-variant">Opsional, maksimal 1000 karakter.</p>
            @error('description')
                <p class="font-body text-body-md text-light-error">{{ $message }}</p>
            @enderror
        </div>

        <!-- Kontak -->
        <div class="flex flex-col gap-1.5">
            <label for="contact" class="font-label text-label-md text-light-on-surface">Kontak</label>
            <input type="text" id="contact" name="contact"
                   value="{{ old('contact', $businessGroup->contact ?? '') }}"
                   placeholder="081234567890"
                   class="{{ $inputBase }} {{ $errors->has('contact') ? $borderError : $borderIdle }}">
            <p class="font-body text-body-md text-light-on-surface-variant">Opsional, misalnya nomor WhatsApp atau telepon (maks. 50 karakter).</p>
            @error('contact')
                <p class="font-body text-body-md text-light-error">{{ $message }}</p>
            @enderror
        </div>

        <!-- Alamat -->
        <div class="flex flex-col gap-1.5">
            <label for="address" class="font-label text-label-md text-light-on-surface">Alamat</label>
            <textarea id="address" name="address" rows="3"
                      placeholder="Desa Sukamaju No. 12, Jawa Timur"
                      class="{{ $inputBase }} {{ $errors->has('address') ? $borderError : $borderIdle }}">{{ old('address', $businessGroup->address ?? '') }}</textarea>
            <p class="font-body text-body-md text-light-on-surface-variant">Opsional, maksimal 255 karakter.</p>
            @error('address')
                <p class="font-body text-body-md text-light-error">{{ $message }}</p>
            @enderror
        </div>

        @if(isset($businessGroup))
            <div class="p-4 bg-light-surface-container-low border border-light-outline-variant rounded-md">
                <p class="font-body text-body-md text-light-on-surface-variant">
                    Kelompok ini menaungi
                    <span class="font-label text-label-md text-light-primary">{{ $businessGroup->users()->count() }}</span> akun operator dan
                    <span class="font-label text-label-md text-light-primary">{{ $businessGroup->products()->count() }}</span> produk.
                    Perubahan nama langsung terlihat pada data operator &amp; produk terkait.
                </p>
            </div>
        @endif

        <!-- Tombol Aksi -->
        <div class="border-t border-light-outline-variant pt-6 flex items-center justify-end gap-3">
            <a href="{{ route('admin.business-groups.index') }}"
               class="px-5 py-2.5 rounded-md border border-light-outline-variant bg-light-surface text-light-on-surface font-label text-label-lg hover:bg-light-surface-container-low transition-colors duration-state-change">
                Batal
            </a>
            <button type="submit"
                    class="px-5 py-2.5 rounded-md bg-light-primary text-light-on-primary font-label text-label-lg hover:opacity-95 transition-opacity duration-state-change">
                {{ isset($businessGroup) ? 'Simpan Perubahan' : 'Simpan Kelompok Usaha' }}
            </button>
        </div>

    </form>
@endsection

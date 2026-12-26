@extends('layouts.admin')

@section('title', isset($operator) ? 'Edit Operator' : 'Tambah Operator')

@section('back')
    <a href="{{ route('admin.operators.index') }}"
       class="inline-flex items-center gap-1.5 text-light-on-surface-variant hover:text-light-on-surface font-label text-label-md whitespace-nowrap">
        <span class="material-symbols-outlined text-title-lg" aria-hidden="true">arrow_back</span>
        <span class="hidden sm:inline">Kembali ke Daftar Operator</span>
    </a>
@endsection

@section('content')
    @php
        $inputBase = 'w-full rounded-md border bg-light-surface px-3.5 py-2.5 text-body-md text-light-on-surface placeholder:text-light-on-surface-variant focus:border-light-primary focus:ring-1 focus:ring-light-primary';
        $borderIdle = 'border-light-outline-variant';
        $borderError = 'border-red-500';
    @endphp

    <p class="font-body text-body-md text-light-on-surface-variant -mt-2">
        Akun operator selalu ber-role <span class="font-label text-label-md text-light-primary">operator</span>
        dan wajib terhubung ke satu kelompok usaha.
    </p>

    <form action="{{ isset($operator) ? route('admin.operators.update', $operator->id) : route('admin.operators.store') }}"
          method="POST"
          class="bg-light-surface border border-light-outline-variant rounded-lg p-6 sm:p-8 shadow-sm flex flex-col gap-6">
        @csrf
        @if(isset($operator))
            @method('PUT')
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Nama -->
            <div class="flex flex-col gap-1.5">
                <label for="name" class="font-label text-label-md text-light-on-surface">Nama Lengkap *</label>
                <input type="text" id="name" name="name"
                       value="{{ old('name', $operator->name ?? '') }}"
                       placeholder="Siti Aminah"
                       class="{{ $inputBase }} {{ $errors->has('name') ? $borderError : $borderIdle }}">
                @error('name')
                    <p class="font-body text-body-md text-light-error">{{ $message }}</p>
                @enderror
            </div>

            <!-- Email -->
            <div class="flex flex-col gap-1.5">
                <label for="email" class="font-label text-label-md text-light-on-surface">Email *</label>
                <input type="email" id="email" name="email"
                       value="{{ old('email', $operator->email ?? '') }}"
                       placeholder="operator@desa.id"
                       autocomplete="off"
                       class="{{ $inputBase }} {{ $errors->has('email') ? $borderError : $borderIdle }}">
                <p class="font-body text-body-md text-light-on-surface-variant">Digunakan untuk login dan harus unik.</p>
                @error('email')
                    <p class="font-body text-body-md text-light-error">{{ $message }}</p>
                @enderror
            </div>

            <!-- Password -->
            <div class="flex flex-col gap-1.5">
                <label for="password" class="font-label text-label-md text-light-on-surface">
                    Password {{ isset($operator) ? '(opsional saat edit)' : '*' }}
                </label>
                <input type="password" id="password" name="password"
                       placeholder="{{ isset($operator) ? 'Kosongkan bila tidak diubah' : 'Minimal 8 karakter' }}"
                       autocomplete="new-password"
                       class="{{ $inputBase }} {{ $errors->has('password') ? $borderError : $borderIdle }}">
                @if(isset($operator))
                    <p class="font-body text-body-md text-light-on-surface-variant">Biarkan kosong agar password lama tetap dipakai.</p>
                @endif
                @error('password')
                    <p class="font-body text-body-md text-light-error">{{ $message }}</p>
                @enderror
            </div>

            <!-- Konfirmasi Password -->
            <div class="flex flex-col gap-1.5">
                <label for="password_confirmation" class="font-label text-label-md text-light-on-surface">
                    Konfirmasi Password {{ isset($operator) ? '(opsional saat edit)' : '*' }}
                </label>
                <input type="password" id="password_confirmation" name="password_confirmation"
                       placeholder="Ulangi password"
                       autocomplete="new-password"
                       class="{{ $inputBase }} {{ $borderIdle }}">
            </div>

            <!-- Kelompok Usaha -->
            <div class="md:col-span-2 flex flex-col gap-1.5">
                <label for="business_group_id" class="font-label text-label-md text-light-on-surface">Kelompok Usaha *</label>
                <select id="business_group_id" name="business_group_id"
                        class="{{ $inputBase }} {{ $errors->has('business_group_id') ? $borderError : $borderIdle }}">
                    <option value="">Pilih Kelompok Usaha...</option>
                    @foreach($businessGroups as $group)
                        <option value="{{ $group->id }}" {{ (string) old('business_group_id', $operator->business_group_id ?? '') === (string) $group->id ? 'selected' : '' }}>
                            {{ $group->name }}
                        </option>
                    @endforeach
                </select>
                <p class="font-body text-body-md text-light-on-surface-variant">
                    Operator hanya dapat mengelola produk milik kelompok usaha ini (BR-04).
                </p>
                @error('business_group_id')
                    <p class="font-body text-body-md text-light-error">{{ $message }}</p>
                @enderror
            </div>
        </div>

        @if(isset($operator))
            <div class="p-4 bg-light-surface-container-low border border-light-outline-variant rounded-md flex flex-wrap items-center gap-2">
                <span class="font-body text-body-md text-light-on-surface-variant">Status akun saat ini:</span>
                @if($operator->is_active)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-success-container text-on-success-container font-label text-label-md">Aktif</span>
                @else
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-light-surface-container-high text-light-on-surface-variant font-label text-label-md">Nonaktif</span>
                @endif
                <span class="font-body text-body-md text-light-on-surface-variant">&mdash; ubah status melalui tombol di halaman daftar operator.</span>
            </div>
        @endif

        <!-- Tombol Aksi -->
        <div class="border-t border-light-outline-variant pt-6 flex items-center justify-end gap-3">
            <a href="{{ route('admin.operators.index') }}"
               class="px-5 py-2.5 rounded-md border border-light-outline-variant bg-light-surface text-light-on-surface font-label text-label-lg hover:bg-light-surface-container-low transition-colors duration-state-change">
                Batal
            </a>
            <button type="submit"
                    class="px-5 py-2.5 rounded-md bg-light-primary text-light-on-primary font-label text-label-lg hover:opacity-95 transition-opacity duration-state-change">
                {{ isset($operator) ? 'Simpan Perubahan' : 'Simpan Operator' }}
            </button>
        </div>
    </form>
@endsection


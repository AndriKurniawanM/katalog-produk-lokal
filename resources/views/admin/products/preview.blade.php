@extends('layouts.app')

@section('title', 'Pratinjau Produk')

@section('content')
    {{-- Halaman pratinjau FR-11: menampilkan data form yang BELUM disimpan.
         Tidak ada penulisan ke database, perubahan status, atau event view publik. --}}
    <div class="bg-warning-container border border-warning rounded-md p-4 flex items-start gap-3" role="status">
        <span class="material-symbols-outlined text-on-warning-container text-title-lg shrink-0" aria-hidden="true">visibility</span>
        <div class="flex flex-col gap-0.5">
            <p class="font-label text-label-lg text-on-warning-container">Mode Pratinjau</p>
            <p class="font-body text-body-md text-on-warning-container">
                Tampilan ini memakai data form saat ini dan <strong>belum disimpan</strong>.
                Tidak ada perubahan status, publikasi produk, atau pencatatan statistik kunjungan.
                Status yang dipilih: <span class="font-label text-label-md">{{ $data['status_label'] }}</span>.
            </p>
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-col gap-1">
            <h1 class="font-headline text-headline-sm sm:text-headline-md text-light-on-surface">Pratinjau Produk</h1>
            <p class="font-body text-body-md text-light-on-surface-variant">
                Ringkasan data yang akan tampil di halaman detail publik.
                @if($data['product_id'])
                    Pratinjau untuk produk #{{ $data['product_id'] }}.
                @else
                    Pratinjau untuk produk baru.
                @endif
            </p>
        </div>
        <button type="button" onclick="window.close()"
                class="px-4 py-2.5 rounded-md border border-light-outline-variant bg-light-surface text-light-on-surface font-label text-label-lg hover:bg-light-surface-container-low transition-colors duration-state-change">
            Tutup Pratinjau
        </button>
    </div>

    <section class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        {{-- Kolom Kiri: foto produk (hanya bila sedang mengedit produk berfoto) --}}
        <div class="lg:col-span-5 bg-light-surface-container-low border border-light-outline-variant rounded-lg overflow-hidden shadow-sm">
            <div class="aspect-[4/3] w-full bg-light-surface-container flex items-center justify-center overflow-hidden">
                @if($data['image_url'])
                    <img src="{{ $data['image_url'] }}" alt="{{ $data['name'] }}" class="w-full h-full object-cover">
                @else
                    <span class="material-symbols-outlined text-display-lg text-light-on-surface-variant" aria-hidden="true">image</span>
                @endif
            </div>
        </div>

        {{-- Kolom Kanan: nama, harga, kategori, deskripsi --}}
        <div class="lg:col-span-7 bg-light-surface-container-low border border-light-outline-variant rounded-lg p-6 sm:p-8 shadow-sm flex flex-col gap-6">
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="inline-flex items-center px-3 py-1 rounded-full bg-light-primary-container text-light-on-primary-container font-label text-label-md">
                    {{ $data['category_name'] }}
                </span>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-accent-container text-on-accent-container font-label text-label-md">
                    <span class="material-symbols-outlined text-label-lg" aria-hidden="true">groups</span>
                    <span>Kelompok Usaha: {{ $data['business_group_name'] }}</span>
                </span>
                <span class="inline-flex items-center px-3 py-1 rounded-full bg-light-surface-container-high text-on-surface-variant font-label text-label-md">
                    Status: {{ $data['status_label'] }}
                </span>
                @if($data['featured'])
                    <span class="inline-flex items-center px-3 py-1 rounded-full bg-accent-container text-on-accent-container font-label text-label-md">
                        Produk Unggulan
                    </span>
                @endif
            </div>

            <div class="flex flex-col gap-2">
                <h2 class="font-headline text-headline-md sm:text-headline-lg text-light-on-surface text-balance">
                    {{ $data['name'] !== '' ? $data['name'] : '(Nama produk belum diisi)' }}
                </h2>
                @if($data['price'] <= 0)
                    <span class="inline-flex self-start items-center px-3 py-1 rounded-full bg-accent-container text-on-accent-container font-label text-label-md">
                        Gratis
                    </span>
                @else
                    <p class="font-headline text-headline-md text-light-primary tabular-nums">
                        Rp{{ number_format($data['price'], 0, ',', '.') }}
                    </p>
                @endif
            </div>

            <div class="border-t border-light-outline-variant pt-5 flex flex-col gap-3">
                <h3 class="font-headline text-title-md text-light-on-surface">Deskripsi Produk</h3>
                <p class="font-body text-body-lg text-light-on-surface-variant text-pretty max-w-prose">
                    {{ $data['description'] ?: 'Tidak ada deskripsi tambahan untuk produk ini.' }}
                </p>
            </div>

            {{-- Tombol kanal tidak aktif pada mode pratinjau agar tidak ada klik tercatat --}}
            @if(!empty($data['whatsapp_number']) || !empty($data['shopee_url']))
                <div class="border-t border-light-outline-variant pt-6 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    @if(!empty($data['whatsapp_number']))
                        <span class="flex-1 inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-md bg-light-primary text-light-on-primary font-label text-label-lg opacity-70 cursor-default">
                            <span class="material-symbols-outlined text-title-md" aria-hidden="true">chat</span>
                            <span>Hubungi via WhatsApp</span>
                        </span>
                    @endif

                    @if(!empty($data['shopee_url']))
                        <span class="flex-1 inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-md bg-light-secondary text-light-on-secondary font-label text-label-lg opacity-70 cursor-default">
                            <span class="material-symbols-outlined text-title-md" aria-hidden="true">shopping_bag</span>
                            <span>Beli di Shopee</span>
                        </span>
                    @endif
                </div>
            @endif

            <div class="border-t border-light-outline-variant pt-5 flex flex-col gap-1">
                <h3 class="font-headline text-title-md text-light-on-surface">Catatan Pratinjau</h3>
                <p class="font-body text-body-md text-light-on-surface-variant">
                    Data di halaman ini hanya berasal dari form dan tidak tersimpan.
                    Klik <strong>Simpan Produk</strong> pada form untuk menerapkan perubahan.
                </p>
            </div>

        </div>
    </section>
@endsection

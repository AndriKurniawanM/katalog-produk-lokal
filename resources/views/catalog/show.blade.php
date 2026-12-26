@extends('layouts.app')

@section('title', $product->name)

@section('content')
    @php
        $bgContact = $product->businessGroup->contact ?? $product->businessGroup->contact_phone ?? null;
        $bgAddress = $product->businessGroup->address ?? null;
    @endphp

    <!-- Header Mobile -->
    <div class="lg:hidden flex items-center justify-between gap-2">
        <a href="{{ route('catalog.index') }}" class="inline-flex items-center gap-1.5 font-label text-label-lg text-light-on-surface">
            <span class="material-symbols-outlined text-title-lg" aria-hidden="true">arrow_back</span>
            <span>Kembali</span>
        </a>
        <span class="font-headline text-title-md text-light-on-surface">Detail Produk</span>
        <span class="w-16"></span>
    </div>

    <!-- Breadcrumb (Desktop) -->
    <nav aria-label="Breadcrumb" class="hidden lg:flex items-center gap-2 text-body-md text-light-on-surface-variant">
        <a href="{{ route('catalog.index') }}" class="font-body text-body-md hover:text-light-primary transition-colors duration-state-change">Beranda</a>
        <span class="material-symbols-outlined text-title-md" aria-hidden="true">chevron_right</span>
        <a href="{{ route('catalog.index', ['category' => $product->category_id]) }}" class="font-body text-body-md hover:text-light-primary transition-colors duration-state-change">
            {{ $product->category->name ?? 'Umum' }}
        </a>
        <span class="material-symbols-outlined text-title-md" aria-hidden="true">chevron_right</span>
        <span class="font-label text-label-lg text-light-on-surface">{{ $product->name }}</span>
    </nav>

    <!-- Two-Column Detail Layout -->
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <!-- Kiri: Foto Besar -->
        <div class="lg:col-span-6 bg-light-surface-container-low border border-light-outline-variant rounded-lg overflow-hidden shadow-sm">
            <div class="aspect-[4/3] w-full bg-light-surface-container flex items-center justify-center overflow-hidden">
                @if($product->image)
                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                @else
                    <span class="material-symbols-outlined text-display-lg text-light-on-surface-variant" aria-hidden="true">image</span>
                @endif
            </div>
        </div>

        <!-- Kanan: Detail Produk -->
        <div class="lg:col-span-6 bg-light-surface-container-low border border-light-outline-variant rounded-lg p-6 sm:p-8 shadow-sm flex flex-col gap-6">
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="inline-flex items-center px-3 py-1 rounded-full bg-light-primary-container text-light-on-primary-container font-label text-label-md">
                    {{ $product->category->name ?? 'Umum' }}
                </span>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-accent-container text-on-accent-container font-label text-label-md">
                    <span class="material-symbols-outlined text-label-lg" aria-hidden="true">groups</span>
                    <span>Kelompok Usaha: {{ $product->businessGroup->name ?? 'UMKM Mitra' }}</span>
                </span>
            </div>

            <div class="flex flex-col gap-2">
                <h1 class="font-headline text-headline-md sm:text-headline-lg text-light-on-surface text-balance">
                    {{ $product->name }}
                </h1>
                @if((float) $product->price === 0.0)
                    <span class="inline-flex self-start items-center px-3 py-1 rounded-full bg-accent-container text-on-accent-container font-label text-label-md">
                        Gratis
                    </span>
                @else
                    <p class="font-headline text-headline-md text-light-primary tabular-nums">
                        Rp{{ number_format($product->price, 0, ',', '.') }}
                    </p>
                @endif
            </div>

            <div class="border-t border-light-outline-variant pt-5 flex flex-col gap-3">
                <h2 class="font-headline text-title-md text-light-on-surface">Deskripsi Produk</h2>
                <p class="font-body text-body-lg text-light-on-surface-variant text-pretty max-w-prose">
                    {{ $product->description ?: 'Tidak ada deskripsi tambahan untuk produk ini.' }}
                </p>
            </div>

            <!-- Tombol Transaksi (FR-09: WhatsApp & Shopee saja, tanpa keranjang) -->
            @if(!empty($product->whatsapp_number) || !empty($product->shopee_url))
                <div class="border-t border-light-outline-variant pt-6 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    @if(!empty($product->whatsapp_number))
                        <a href="{{ route('catalog.purchase', ['slug' => $product->slug, 'channel' => 'whatsapp']) }}"
                           target="_blank" rel="noopener"
                           class="flex-1 inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-md bg-light-primary text-light-on-primary font-label text-label-lg hover:opacity-95 transition-opacity duration-state-change">
                            <span class="material-symbols-outlined text-title-md" aria-hidden="true">chat</span>
                            <span>Hubungi via WhatsApp</span>
                        </a>
                    @endif

                    @if(!empty($product->shopee_url))
                        <a href="{{ route('catalog.purchase', ['slug' => $product->slug, 'channel' => 'shopee']) }}"
                           target="_blank" rel="noopener"
                           class="flex-1 inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-md bg-light-secondary text-light-on-secondary font-label text-label-lg hover:opacity-95 transition-opacity duration-state-change">
                            <span class="material-symbols-outlined text-title-md" aria-hidden="true">shopping_bag</span>
                            <span>Beli di Shopee</span>
                        </a>
                    @endif
                </div>
            @endif

            <!-- Info Kelompok Usaha (FR-04) -->
            @if($bgContact || $bgAddress)
                <div class="border-t border-light-outline-variant pt-5 flex flex-col gap-1.5">
                    <h2 class="font-headline text-title-md text-light-on-surface">Informasi Kelompok Usaha</h2>
                    @if($bgContact)
                        <p class="font-body text-body-md text-light-on-surface-variant">
                            <span class="font-label text-label-md text-light-on-surface-variant">Kontak:</span> {{ $bgContact }}
                        </p>
                    @endif
                    @if($bgAddress)
                        <p class="font-body text-body-md text-light-on-surface-variant">
                            <span class="font-label text-label-md text-light-on-surface-variant">Alamat:</span> {{ $bgAddress }}
                        </p>
                    @endif
                </div>
            @endif

        </div>
    </section>
@endsection

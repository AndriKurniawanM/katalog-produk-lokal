@extends('layouts.app')

@section('title', 'Tentang Desa')

@section('content')
    <section class="max-w-3xl mx-auto w-full flex flex-col gap-6">
        <div class="flex flex-col gap-2">
            <h1 class="font-headline text-headline-md sm:text-headline-lg text-light-on-surface text-balance">
                Tentang Platform Katalog Digital Produk Lokal
            </h1>
            <p class="font-body text-body-lg text-light-on-surface-variant text-pretty">
                Wadah terpusat informasi dan promosi produk unggulan UMKM dan kelompok usaha lokal.
            </p>
        </div>

        <div class="bg-light-surface-container-low border border-light-outline-variant rounded-lg p-6 sm:p-8 flex flex-col gap-4">
            <p class="font-body text-body-lg text-light-on-surface-variant text-pretty">
                Platform Katalog Digital Produk Lokal Terintegrasi adalah wadah terpusat informasi dan promosi produk
                unggulan UMKM dan kelompok usaha lokal.
            </p>
            <p class="font-body text-body-lg text-light-on-surface-variant text-pretty">
                Website ini berfungsi sebagai katalog digital dan penghubung pemasaran langsung ke kanal transaksi
                penjual (WhatsApp dan Shopee), memudahkan masyarakat menemukan produk lokal berkualitas langsung dari
                produsen aslinya.
            </p>

            <div class="border-t border-light-outline-variant pt-5 flex flex-col gap-3">
                <h2 class="font-headline text-title-lg text-light-on-surface">Prinsip Platform</h2>
                <ul class="flex flex-col gap-2">
                    <li class="flex items-start gap-2 font-body text-body-md text-light-on-surface-variant">
                        <span class="material-symbols-outlined text-title-md text-light-primary shrink-0" aria-hidden="true">check_circle</span>
                        <span>Katalog digital dan penghubung eksternal, bukan e-commerce dengan keranjang internal.</span>
                    </li>
                    <li class="flex items-start gap-2 font-body text-body-md text-light-on-surface-variant">
                        <span class="material-symbols-outlined text-title-md text-light-primary shrink-0" aria-hidden="true">check_circle</span>
                        <span>Masyarakat dapat menjelajahi seluruh produk aktif tanpa harus mendaftar akun.</span>
                    </li>
                    <li class="flex items-start gap-2 font-body text-body-md text-light-on-surface-variant">
                        <span class="material-symbols-outlined text-title-md text-light-primary shrink-0" aria-hidden="true">check_circle</span>
                        <span>Transaksi dilakukan langsung melalui WhatsApp penjual atau listing resmi di Shopee.</span>
                    </li>
                </ul>
            </div>
        </div>

        <div>
            <a href="{{ route('catalog.index') }}"
               class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-md bg-light-primary text-light-on-primary font-label text-label-lg hover:opacity-95 transition-opacity duration-state-change">
                <span class="material-symbols-outlined text-title-md" aria-hidden="true">storefront</span>
                <span>Lihat Katalog Produk</span>
            </a>
        </div>
    </section>
@endsection

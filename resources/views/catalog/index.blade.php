@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
    @php
        $activeCategory = (string) request('category', '');
        $totalActive = $totalActive ?? $products->count();
    @endphp

    <!-- Hero & Pencarian -->
    <section class="bg-light-surface-container-low border border-light-outline-variant rounded-lg p-6 sm:p-8 flex flex-col gap-6">
        <div class="max-w-2xl flex flex-col gap-2">
            <h1 class="font-headline text-display-lg-mobile sm:text-display-lg text-light-on-surface text-balance">
                Temukan Karya &amp; Produk Asli UMKM Desa
            </h1>
            <p class="font-body text-body-lg text-light-on-surface-variant text-pretty">
                Jelajahi hasil olahan pangan, kerajinan tangan, dan produk pertanian dari kelompok usaha warga desa.
                Hubungi perajin langsung melalui WhatsApp atau Shopee.
            </p>
        </div>

        <!-- Form Pencarian & Urutan -->
        <form action="{{ route('catalog.index') }}" method="GET"
              class="flex flex-col md:flex-row items-stretch md:items-center gap-3 max-w-3xl">
            <label class="relative flex-1 flex items-center">
                <span class="sr-only">Cari produk lokal</span>
                <span class="material-symbols-outlined absolute left-3.5 text-light-on-surface-variant text-title-md pointer-events-none" aria-hidden="true">search</span>
                <input type="search" name="q" value="{{ request('q') }}"
                       placeholder="Cari nama produk atau kelompok usaha..."
                       class="w-full rounded-md border border-light-outline-variant bg-light-surface pl-10 pr-4 py-3 text-body-md text-light-on-surface placeholder:text-light-on-surface-variant focus:border-light-primary focus:ring-1 focus:ring-light-primary">
            </label>

            @if($activeCategory !== '')
                <input type="hidden" name="category" value="{{ $activeCategory }}">
            @endif

            <select name="sort" onchange="this.form.submit()" aria-label="Urutkan produk"
                    class="rounded-md border border-light-outline-variant bg-light-surface px-3.5 py-3 text-body-md text-light-on-surface focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                <option value="newest" @selected(request('sort', 'newest') === 'newest')>Urut: Terbaru</option>
                <option value="price_asc" @selected(request('sort') === 'price_asc')>Urut: Harga Terendah</option>
                <option value="price_desc" @selected(request('sort') === 'price_desc')>Urut: Harga Tertinggi</option>
            </select>

            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-md bg-light-primary text-light-on-primary font-label text-label-lg hover:opacity-95 transition-opacity duration-state-change whitespace-nowrap">
                Cari
            </button>
        </form>

        <!-- Filter Kategori Horizontal -->
        <div class="flex items-center gap-2.5 overflow-x-auto pb-1" role="tablist" aria-label="Filter kategori produk">
            <a href="{{ route('catalog.index', array_filter(['q' => request('q'), 'sort' => request('sort')])) }}"
               class="px-4 py-2 rounded-full font-label text-label-lg whitespace-nowrap transition-colors duration-state-change {{ $activeCategory === '' ? 'bg-light-primary text-light-on-primary' : 'bg-light-surface border border-light-outline-variant text-light-on-surface hover:bg-light-primary-container hover:text-light-on-primary-container' }}">
                Semua
            </a>
            @foreach($categories as $category)
                <a href="{{ route('catalog.index', array_filter(['q' => request('q'), 'sort' => request('sort'), 'category' => $category->id])) }}"
                   class="px-4 py-2 rounded-full font-label text-label-lg whitespace-nowrap transition-colors duration-state-change {{ $activeCategory === (string) $category->id ? 'bg-light-primary text-light-on-primary' : 'bg-light-surface border border-light-outline-variant text-light-on-surface hover:bg-light-primary-container hover:text-light-on-primary-container' }}">
                    {{ $category->name }}
                </a>
            @endforeach
        </div>
    </section>

    <!-- Produk Unggulan -->
    @if($featuredProducts->isNotEmpty())
        <section class="flex flex-col gap-6">
            <div class="flex items-center justify-between gap-4">
                <h2 class="font-headline text-headline-sm text-light-on-surface">Produk Unggulan</h2>
                <span class="font-body text-body-md text-light-on-surface-variant tabular-nums">
                    {{ $featuredProducts->count() }} produk pilihan
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6 items-stretch">
                @foreach($featuredProducts as $item)
                    @include('catalog.partials.product-card', ['product' => $item])
                @endforeach
            </div>
        </section>
    @endif

    <!-- Semua Produk -->
    <section class="flex flex-col gap-6">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-headline text-headline-sm text-light-on-surface">Semua Produk</h2>
            <span class="font-body text-body-md text-light-on-surface-variant tabular-nums">
                Menampilkan {{ $products->count() }} dari {{ $totalActive }} produk
            </span>
        </div>

        @if($products->isEmpty())
            <!-- Empty State -->
            <div class="bg-light-surface-container-low border border-light-outline-variant rounded-lg p-12 flex flex-col items-center justify-center text-center gap-4">
                <div class="w-14 h-14 rounded-full bg-light-surface-container flex items-center justify-center text-light-on-surface-variant">
                    <span class="material-symbols-outlined text-headline-lg" aria-hidden="true">search_off</span>
                </div>
                <div class="flex flex-col gap-1">
                    <h3 class="font-headline text-headline-sm text-light-on-surface">Produk tidak ditemukan</h3>
                    <p class="font-body text-body-md text-light-on-surface-variant max-w-md">
                        Tidak ada produk yang sesuai dengan kriteria pencarian Anda.
                        Coba gunakan kata kunci lain atau pilih kategori &#34;Semua&#34; untuk melihat seluruh produk UMKM desa.
                    </p>
                </div>
                <a href="{{ route('catalog.index') }}"
                   class="px-5 py-2.5 rounded-md bg-light-primary text-light-on-primary font-label text-label-lg hover:opacity-95 transition-opacity duration-state-change">
                    Tampilkan Semua Produk
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6 items-stretch">
                @foreach($products as $product)
                    @include('catalog.partials.product-card', ['product' => $product, 'showFeaturedBadge' => true])
                @endforeach
            </div>

            <p class="font-label text-label-md text-light-on-surface-variant">
                Produk Draft/Arsip tidak ditampilkan di katalog publik.
            </p>
        @endif
    </section>
@endsection

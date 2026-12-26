@extends('layouts.app')

@section('content')
<div class="mb-8">
    <h1 class="text-3xl font-extrabold text-gray-900 tracking-tight">Temukan Produk Lokal Favoritmu</h1>
    <p class="text-sm text-gray-500 mt-1">Produk publik berstatus Aktif dari kelompok usaha lokal.</p>
</div>

<!-- Form Pencarian & Filter -->
<form action="{{ route('catalog.index') }}" method="GET" class="mb-10 bg-white p-4 rounded-xl border border-gray-200 shadow-sm flex flex-col md:flex-row items-center gap-3">
    <div class="flex-1 w-full flex gap-2">
        <input 
            type="text" 
            name="q" 
            value="{{ request('q') }}" 
            placeholder="Cari nama produk..." 
            class="w-full px-4 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#7B1F2B] focus:border-[#7B1F2B]"
        >
        <button type="submit" class="bg-[#7B1F2B] hover:bg-[#5D1720] text-white px-6 py-2 rounded-lg text-sm font-semibold transition">
            Cari
        </button>
    </div>

    <div class="flex items-center gap-3 w-full md:w-auto">
        <!-- Filter Kategori -->
        <select name="category" onchange="this.form.submit()" class="w-full md:w-48 px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:ring-2 focus:ring-[#7B1F2B] focus:outline-none">
            <option value="">Kategori: Semua</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" {{ request('category') == $category->id ? 'selected' : '' }}>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>

        <!-- Urutan -->
        <select name="sort" onchange="this.form.submit()" class="w-full md:w-48 px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:ring-2 focus:ring-[#7B1F2B] focus:outline-none">
            <option value="newest" {{ request('sort', 'newest') == 'newest' ? 'selected' : '' }}>Urut: Terbaru</option>
            <option value="price_asc" {{ request('sort') == 'price_asc' ? 'selected' : '' }}>Urut: Harga Terendah</option>
            <option value="price_desc" {{ request('sort') == 'price_desc' ? 'selected' : '' }}>Urut: Harga Tertinggi</option>
        </select>
    </div>
</form>

<!-- Section 1: Produk Unggulan -->
@if($featuredProducts->isNotEmpty())
    <div class="mb-12">
        <h2 class="text-xl font-bold text-[#7B1F2B] mb-4">Produk Unggulan</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
            @foreach($featuredProducts as $item)
                <div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm hover:shadow transition flex flex-col">
                    <div class="relative w-full h-48 bg-gray-100 flex items-center justify-center">
                        <span class="absolute top-3 left-3 bg-[#E9B949] text-gray-900 text-xs font-bold px-2 py-0.5 rounded shadow z-10">
                            UNGGULAN
                        </span>
                        @if($item->image)
                            <img src="{{ $item->image_url }}" alt="{{ $item->name }}" class="w-full h-full object-cover">
                        @else
                            <div class="text-gray-400 font-semibold tracking-wider text-xs uppercase">FOTO PRODUK</div>
                        @endif
                    </div>
                    <div class="p-4 flex-1 flex flex-col justify-between">
                        <div>
                            <h3 class="font-bold text-gray-900 text-base line-clamp-1">{{ $item->name }}</h3>
                            <p class="text-[#7B1F2B] font-bold text-lg mt-1">
                                @if((float) $item->price === 0.0)
                                    Gratis
                                @else
                                    Rp{{ number_format($item->price, 0, ',', '.') }}
                                @endif
                            </p>
                            <p class="text-xs text-gray-500 mt-1">{{ $item->category->name ?? 'Kategori' }}</p>
                        </div>
                        <a href="{{ route('catalog.show', $item->slug) }}" class="mt-4 block text-center py-2 px-4 bg-gray-100 hover:bg-gray-200 text-gray-800 text-xs font-semibold rounded-lg transition">
                            Lihat Detail &rarr;
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif

<!-- Section 2: Semua Produk -->
<div>
    <h2 class="text-xl font-bold text-[#7B1F2B] mb-4">Semua Produk</h2>
    @if($products->isEmpty())
        <div class="bg-white p-8 text-center rounded-xl border border-gray-200 text-gray-500">
            Tidak ada produk yang sesuai dengan kriteria pencarian Anda.
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
            @foreach($products as $product)
                <div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm hover:shadow transition flex flex-col">
                    <div class="relative w-full h-48 bg-gray-100 flex items-center justify-center">
                        @if($product->featured)
                            <span class="absolute top-3 left-3 bg-[#E9B949] text-gray-900 text-xs font-bold px-2 py-0.5 rounded shadow z-10">
                                UNGGULAN
                            </span>
                        @endif
                        @if($product->image)
                            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                        @else
                            <div class="text-gray-400 font-semibold tracking-wider text-xs uppercase">FOTO PRODUK</div>
                        @endif
                    </div>
                    <div class="p-4 flex-1 flex flex-col justify-between">
                        <div>
                            <h3 class="font-bold text-gray-900 text-base line-clamp-1">{{ $product->name }}</h3>
                            <p class="text-[#7B1F2B] font-bold text-lg mt-1">
                                @if((float) $product->price === 0.0)
                                    Gratis
                                @else
                                    Rp{{ number_format($product->price, 0, ',', '.') }}
                                @endif
                            </p>
                            <p class="text-xs text-gray-500 mt-1">{{ $product->category->name ?? 'Kategori' }}</p>
                        </div>
                        <a href="{{ route('catalog.show', $product->slug) }}" class="mt-4 block text-center py-2 px-4 bg-gray-100 hover:bg-gray-200 text-gray-800 text-xs font-semibold rounded-lg transition">
                            Lihat Detail &rarr;
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
        <p class="text-xs text-gray-400 mt-6 text-center">Produk Draft/Arsip tidak ditampilkan. Tombol detail berada di setiap kartu.</p>
    @endif
</div>
@endsection

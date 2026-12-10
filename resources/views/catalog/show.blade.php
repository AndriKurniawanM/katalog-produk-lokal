@extends('layouts.app')

@section('content')
<div class="mb-6">
    <a href="{{ route('catalog.index') }}" class="text-sm font-semibold text-[#7B1F2B] hover:underline">&larr; Kembali ke Katalog</a>
    <h1 class="text-2xl font-bold text-gray-900 mt-2">Detail Produk</h1>
    <p class="text-xs text-gray-500">Produk Aktif • kategori, deskripsi bila diisi, dan informasi produsen.</p>
</div>

<div class="grid grid-cols-1 md:grid-cols-12 gap-8 bg-white p-6 md:p-8 rounded-2xl border border-gray-200 shadow-sm">
    <!-- Kolom Kiri: Foto Besar (image) -->
    <div class="md:col-span-5">
        <div class="w-full h-80 md:h-96 rounded-xl bg-gray-100 border border-gray-200 flex items-center justify-center overflow-hidden">
            @if($product->image)
                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
            @else
                <span class="text-gray-400 font-semibold tracking-widest text-sm uppercase">FOTO PRODUK</span>
            @endif
        </div>
    </div>

    <!-- Kolom Kanan: Detail & Aksi Pembelian -->
    <div class="md:col-span-7 flex flex-col justify-between">
        <div>
            <h2 class="text-2xl md:text-3xl font-bold text-gray-900">{{ $product->name }}</h2>
            <div class="text-2xl font-bold text-[#7B1F2B] mt-2">
                @if((float) $product->price === 0.0)
                    Gratis
                @else
                    Rp{{ number_format($product->price, 0, ',', '.') }}
                @endif
            </div>
            <p class="text-sm text-gray-600 mt-2">
                <span class="font-medium text-gray-500">Kategori:</span> {{ $product->category->name ?? 'Umum' }}
            </p>

            <!-- Tombol Transaksi / CTA (WhatsApp & Shopee sesuai FR-09 & Allowlist) -->
            <div class="flex flex-wrap gap-3 mt-6">
                @if(!empty($product->whatsapp_number))
                    <a 
                        href="{{ route('catalog.purchase', ['slug' => $product->slug, 'channel' => 'whatsapp']) }}" 
                        target="_blank" 
                        class="px-5 py-2.5 bg-emerald-100 hover:bg-emerald-200 text-emerald-800 text-sm font-semibold rounded-lg transition inline-flex items-center"
                    >
                        Hubungi via WhatsApp
                    </a>
                @endif

                @if(!empty($product->shopee_url))
                    <a 
                        href="{{ route('catalog.purchase', ['slug' => $product->slug, 'channel' => 'shopee']) }}" 
                        target="_blank" 
                        class="px-5 py-2.5 bg-[#7B1F2B] hover:bg-[#5D1720] text-white text-sm font-semibold rounded-lg transition inline-flex items-center"
                    >
                        Beli di Shopee
                    </a>
                @endif
            </div>

            <!-- Deskripsi Produk -->
            <div class="mt-8">
                <h3 class="text-base font-bold text-[#7B1F2B]">Deskripsi Produk</h3>
                <div class="text-sm text-gray-700 mt-2 leading-relaxed">
                    {{ $product->description ?: 'Tidak ada deskripsi tambahan untuk produk ini.' }}
                </div>
            </div>
        </div>

        <!-- Info Kelompok Usaha (FR-04) -->
        <div class="mt-8 p-5 bg-[#FAF1F2] border border-red-100 rounded-xl">
            <h4 class="text-sm font-bold text-gray-900">
                Kelompok Usaha: {{ $product->businessGroup->name ?? 'UMKM Mitra' }}
            </h4>
            @php
                $bgContact = $product->businessGroup->contact ?? $product->businessGroup->contact_phone ?? null;
            @endphp
            @if(!empty($bgContact))
                <p class="text-xs text-gray-600 mt-1">Kontak: {{ $bgContact }}</p>
            @endif
            @if(!empty($product->businessGroup->address))
                <p class="text-xs text-gray-600 mt-0.5">Alamat: {{ $product->businessGroup->address }}</p>
            @endif
        </div>
    </div>
</div>
@endsection

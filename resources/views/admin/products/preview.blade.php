@extends('layouts.app')

@section('title', 'Pratinjau Produk')

@section('content')
    {{-- Halaman pratinjau FR-11: menampilkan data form yang BELUM disimpan.
         Tidak ada penulisan ke database, perubahan status, atau event view publik. --}}
    <div class="mb-6 p-4 bg-amber-50 border-l-4 border-amber-500 text-amber-900 rounded">
        <p class="font-bold text-sm">Mode Pratinjau</p>
        <p class="text-xs mt-1">
            Tampilan ini memakai data form saat ini dan <strong>belum disimpan</strong>.
            Tidak ada perubahan status, publikasi produk, atau pencatatan statistik kunjungan.
            Status yang dipilih: <span class="font-semibold">{{ $data['status_label'] }}</span>.
        </p>
    </div>

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Pratinjau Produk</h1>
            <p class="text-xs text-gray-500">
                Ringkasan data yang akan tampil di halaman detail publik.
                @if($data['product_id'])
                    Pratinjau untuk produk #{{ $data['product_id'] }}.
                @else
                    Pratinjau untuk produk baru.
                @endif
            </p>
        </div>
        <button
            type="button"
            onclick="window.close()"
            class="px-4 py-2 bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 font-semibold text-xs rounded-lg shadow-sm transition"
        >
            Tutup Pratinjau
        </button>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-12 gap-8 bg-white p-6 md:p-8 rounded-2xl border border-gray-200 shadow-sm">
        {{-- Kolom Kiri: foto produk (hanya bila sedang mengedit produk berfoto) --}}
        <div class="md:col-span-5">
            <div class="w-full h-80 md:h-96 rounded-xl bg-gray-100 border border-gray-200 flex items-center justify-center overflow-hidden">
                @if($data['image_url'])
                    <img src="{{ $data['image_url'] }}" alt="{{ $data['name'] }}" class="w-full h-full object-cover">
                @else
                    <span class="text-gray-400 font-semibold tracking-widest text-sm uppercase">FOTO PRODUK</span>
                @endif
            </div>
        </div>

        {{-- Kolom Kanan: nama, harga, kategori, deskripsi --}}
        <div class="md:col-span-7 flex flex-col justify-between">
            <div>
                <h2 class="text-2xl md:text-3xl font-bold text-gray-900">
                    {{ $data['name'] !== '' ? $data['name'] : '(Nama produk belum diisi)' }}
                </h2>

                <div class="text-2xl font-bold text-[#7B1F2B] mt-2">
                    @if($data['price'] <= 0)
                        Gratis
                    @else
                        Rp{{ number_format($data['price'], 0, ',', '.') }}
                    @endif
                </div>

                <p class="text-sm text-gray-600 mt-2">
                    <span class="font-medium text-gray-500">Kategori:</span> {{ $data['category_name'] }}
                </p>

                <p class="text-sm text-gray-600 mt-1">
                    <span class="font-medium text-gray-500">Kelompok Usaha:</span> {{ $data['business_group_name'] }}
                </p>

                <p class="text-sm text-gray-600 mt-1">
                    <span class="font-medium text-gray-500">Status:</span> {{ $data['status_label'] }}
                    @if($data['featured'])
                        <span class="ml-2 px-2 py-0.5 bg-[#FAF1F2] text-[#7B1F2B] text-[11px] font-semibold rounded">
                            Produk Unggulan
                        </span>
                    @endif
                </p>

                {{-- Tombol kanal tidak aktif pada mode pratinjau agar tidak ada klik tercatat --}}
                <div class="flex flex-wrap gap-3 mt-6">
                    @if(!empty($data['whatsapp_number']))
                        <span class="px-5 py-2.5 bg-emerald-100 text-emerald-800 text-sm font-semibold rounded-lg inline-flex items-center cursor-default">
                            Hubungi via WhatsApp
                        </span>
                    @endif

                    @if(!empty($data['shopee_url']))
                        <span class="px-5 py-2.5 bg-[#7B1F2B] text-white text-sm font-semibold rounded-lg inline-flex items-center cursor-default">
                            Beli di Shopee
                        </span>
                    @endif
                </div>

                <div class="mt-8">
                    <h3 class="text-base font-bold text-[#7B1F2B]">Deskripsi Produk</h3>
                    <div class="text-sm text-gray-700 mt-2 leading-relaxed">
                        {{ $data['description'] ?: 'Tidak ada deskripsi tambahan untuk produk ini.' }}
                    </div>
                </div>
            </div>

            <div class="mt-8 p-5 bg-[#FAF1F2] border border-red-100 rounded-xl">
                <h4 class="text-sm font-bold text-gray-900">Catatan Pratinjau</h4>
                <p class="text-xs text-gray-600 mt-1">
                    Data di halaman ini hanya berasal dari form dan tidak tersimpan.
                    Klik <strong>Simpan Produk</strong> pada form untuk menerapkan perubahan.
                </p>
            </div>
        </div>
    </div>
@endsection

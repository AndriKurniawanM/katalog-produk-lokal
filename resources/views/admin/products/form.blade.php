@extends('layouts.admin')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.products.index') }}" class="text-xs font-semibold text-[#7B1F2B] hover:underline">&larr; Kembali ke Daftar Produk</a>
    <h1 class="text-2xl font-bold text-gray-900 mt-2">{{ isset($product) ? 'Edit Produk' : 'Tambah Produk' }}</h1>
    <p class="text-xs text-gray-500">Draft cukup nama/harga/kategori; untuk Aktif wajib foto dan minimal satu kanal valid (BR-11).</p>
</div>

<div class="bg-white border border-gray-200 rounded-2xl p-6 sm:p-8 max-w-4xl shadow-sm">
    <form 
        action="{{ isset($product) ? route('admin.products.update', $product->id) : route('admin.products.store') }}" 
        method="POST" 
        enctype="multipart/form-data" 
        class="space-y-6"
        id="product-form"
    >
        @csrf
        @if(isset($product))
            @method('PUT')
            <input type="hidden" name="product_id" value="{{ $product->id }}">
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Nama Produk -->
            <div>
                <label for="name" class="block text-xs font-bold text-gray-700 mb-1">Nama Produk *</label>
                <input 
                    type="text" 
                    id="name" 
                    name="name" 
                    value="{{ old('name', $product->name ?? '') }}" 
                    placeholder="Keripik Singkong Original" 
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-[#7B1F2B] focus:outline-none @error('name') border-red-500 @else border-gray-300 @enderror"
                >
                @error('name')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Harga (Rp) -->
            <div>
                <label for="price" class="block text-xs font-bold text-gray-700 mb-1">Harga (Rp) *</label>
                <input 
                    type="number" 
                    id="price" 
                    name="price" 
                    value="{{ old('price', isset($product) ? (float) $product->price : '') }}" 
                    placeholder="15000" 
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-[#7B1F2B] focus:outline-none @error('price') border-red-500 @else border-gray-300 @enderror"
                >
                @error('price')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Kategori -->
            <div>
                <label for="category_id" class="block text-xs font-bold text-gray-700 mb-1">Kategori *</label>
                <select 
                    id="category_id" 
                    name="category_id" 
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-[#7B1F2B] focus:outline-none bg-white @error('category_id') border-red-500 @else border-gray-300 @enderror"
                >
                    <option value="">Pilih Kategori...</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ old('category_id', $product->category_id ?? '') == $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
                @error('category_id')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Nomor WhatsApp (Opsional) -->
            <div>
                <label for="whatsapp_number" class="block text-xs font-bold text-gray-700 mb-1">Nomor WhatsApp (opsional)</label>
                <input 
                    type="text" 
                    id="whatsapp_number" 
                    name="whatsapp_number" 
                    value="{{ old('whatsapp_number', $product->whatsapp_number ?? '') }}" 
                    placeholder="081234567890 atau 6281234567890" 
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-[#7B1F2B] focus:outline-none @error('whatsapp_number') border-red-500 @else border-gray-300 @enderror"
                >
                @error('whatsapp_number')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Deskripsi (Opsional) -->
            <div class="md:col-span-1">
                <label for="description" class="block text-xs font-bold text-gray-700 mb-1">Deskripsi (opsional)</label>
                <textarea 
                    id="description" 
                    name="description" 
                    rows="4" 
                    placeholder="Keripik renyah dari bahan lokal..." 
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-[#7B1F2B] focus:outline-none @error('description') border-red-500 @else border-gray-300 @enderror"
                >{{ old('description', $product->description ?? '') }}</textarea>
                @error('description')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Tautan Shopee & Kelompok Usaha -->
            <div class="space-y-4">
                <div>
                    <label for="shopee_url" class="block text-xs font-bold text-gray-700 mb-1">Tautan Shopee (opsional)</label>
                    <input 
                        type="url" 
                        id="shopee_url" 
                        name="shopee_url" 
                        value="{{ old('shopee_url', $product->shopee_url ?? '') }}" 
                        placeholder="https://shopee.co.id/..." 
                        class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-[#7B1F2B] focus:outline-none @error('shopee_url') border-red-500 @else border-gray-300 @enderror"
                    >
                    @error('shopee_url')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Kelompok Usaha</label>
                    @if(Auth::user() && Auth::user()->isSuperAdmin())
                        <select name="business_group_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:ring-2 focus:ring-[#7B1F2B]">
                            @foreach($businessGroups as $bg)
                                <option value="{{ $bg->id }}" {{ old('business_group_id', $product->business_group_id ?? '') == $bg->id ? 'selected' : '' }}>
                                    {{ $bg->name }}
                                </option>
                            @endforeach
                        </select>
                    @else
                        <input 
                            type="text" 
                            disabled 
                            value="{{ Auth::user()->businessGroup->name ?? 'Kelompok Usaha Saya' }}" 
                            class="w-full px-3 py-2 bg-gray-100 border border-gray-200 rounded-lg text-sm text-gray-600 cursor-not-allowed"
                        >
                        <input type="hidden" name="business_group_id" value="{{ Auth::user()->business_group_id ?? '' }}">
                    @endif
                </div>
            </div>

            <!-- Upload Foto (image) -->
            <div class="md:col-span-1">
                <label for="image" class="block text-xs font-bold text-gray-700 mb-1">Foto (JPG / PNG / WEBP; maks. 5 MB)</label>
                <input 
                    type="file" 
                    id="image" 
                    name="image" 
                    accept="image/jpeg,image/png,image/webp" 
                    data-max-size="{{ 5 * 1024 * 1024 }}"
                    class="w-full text-xs text-gray-500 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-gray-100 file:text-gray-700 hover:file:bg-gray-200 border border-gray-300 rounded-lg p-1"
                >
                <p id="image-size-error" class="hidden text-xs text-red-600 mt-1">
                    Ukuran foto melebihi 5 MB. Perkecil atau kompres foto terlebih dahulu sebelum menyimpan.
                </p>
                @if(isset($product) && $product->image)
                    <div class="mt-2 flex items-center space-x-2">
                        <img src="{{ $product->image_url }}" class="w-12 h-12 object-cover rounded border" alt="{{ $product->name }}">
                        <span class="text-xs text-gray-400">Foto saat ini</span>
                    </div>
                @endif
                @error('image')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Status & Unggulan -->
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-2">Status Produk *</label>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3" id="status-options">
                        @php
                            $currentStatus = old('status', $product->status ?? 'draft');
                            $statusOptions = [
                                [
                                    'value' => 'draft',
                                    'label' => 'Draft',
                                    'desc' => 'Belum dipublikasikan. Cukup nama, harga, dan kategori — foto serta kanal boleh kosong.',
                                    'dot' => 'bg-amber-500',
                                    'active_class' => 'border-amber-500 ring-2 ring-amber-200 bg-amber-50',
                                    'idle_class' => 'border-gray-200 bg-white hover:border-amber-300',
                                ],
                                [
                                    'value' => 'active',
                                    'label' => 'Aktif',
                                    'desc' => 'Tampil di katalog publik. Wajib punya foto dan minimal satu kanal pembelian valid.',
                                    'dot' => 'bg-green-600',
                                    'active_class' => 'border-green-500 ring-2 ring-green-200 bg-green-50',
                                    'idle_class' => 'border-gray-200 bg-white hover:border-green-300',
                                ],
                                [
                                    'value' => 'archived',
                                    'label' => 'Arsip',
                                    'desc' => 'Disembunyikan dari publik dan tidak bisa dihapus permanen; riwayat kunjungan & klik tetap tersimpan.',
                                    'dot' => 'bg-red-600',
                                    'active_class' => 'border-red-500 ring-2 ring-red-200 bg-red-50',
                                    'idle_class' => 'border-gray-200 bg-white hover:border-red-300',
                                ],
                            ];
                        @endphp

                        @foreach($statusOptions as $option)
                            <label
                                data-status-option="{{ $option['value'] }}"
                                data-active-class="{{ $option['active_class'] }}"
                                data-idle-class="{{ $option['idle_class'] }}"
                                class="cursor-pointer rounded-xl border p-3 transition {{ $currentStatus === $option['value'] ? $option['active_class'] : $option['idle_class'] }}"
                            >
                                <span class="flex items-center gap-2">
                                    <input
                                        type="radio"
                                        name="status"
                                        value="{{ $option['value'] }}"
                                        {{ $currentStatus === $option['value'] ? 'checked' : '' }}
                                        class="text-[#7B1F2B] focus:ring-[#7B1F2B]"
                                    >
                                    <span class="text-sm font-bold text-gray-800">{{ $option['label'] }}</span>
                                    <span class="ml-auto w-2 h-2 rounded-full {{ $option['dot'] }}"></span>
                                </span>
                                <span class="block mt-1 text-[11px] leading-snug text-gray-500">{{ $option['desc'] }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('status')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="p-3 bg-gray-50 border border-gray-200 rounded-lg">
                    <label class="flex items-center cursor-pointer">
                        <input 
                            type="checkbox" 
                            name="featured" 
                            value="1" 
                            {{ old('featured', $product->featured ?? false) ? 'checked' : '' }} 
                            class="rounded text-[#7B1F2B] focus:ring-[#7B1F2B] w-4 h-4"
                        >
                        <span class="ml-2 text-xs font-bold text-gray-800">Tandai sebagai produk unggulan</span>
                    </label>
                    <p class="text-[11px] text-gray-400 mt-1">Tampil di bagian 'Produk Unggulan' hanya saat status Aktif.</p>
                </div>
            </div>
        </div>

        <!-- Tombol Aksi Simpan & Preview (FR-11) -->
        <div class="flex flex-wrap items-center justify-end gap-3 pt-6 border-t border-gray-100">
            <p class="mr-auto text-[11px] text-gray-400">
                Preview menampilkan data form saat ini tanpa menyimpan, mengubah status, atau memublikasikan produk.
            </p>
            {{-- Preview (FR-11): submit native ke route preview pada jendela terpisah,
                 sehingga isian form saat ini ikut terkirim tanpa menyimpan apa pun. --}}
            <button
                type="submit"
                id="preview-product-btn"
                formaction="{{ route('admin.products.preview') }}"
                formmethod="POST"
                formtarget="pratinjauProduk"
                formnovalidate
                class="px-6 py-2.5 bg-white border border-[#7B1F2B] text-[#7B1F2B] hover:bg-[#FAF1F2] font-semibold text-xs rounded-lg shadow-sm transition"
            >
                Preview
            </button>
            <button type="submit" class="px-6 py-2.5 bg-[#7B1F2B] hover:bg-[#5D1720] text-white font-semibold text-xs rounded-lg shadow transition">
                Simpan Produk
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Kartu pilihan status (Draft/Aktif/Arsip): sorot kartu yang sedang dipilih
        // agar perbedaan ketiga status terlihat jelas saat mengisi form.
        var statusCards = document.querySelectorAll('[data-status-option]');

        function syncStatusCards() {
            var selected = document.querySelector('input[name="status"]:checked');
            var selectedValue = selected ? selected.value : '';

            Array.prototype.forEach.call(statusCards, function (card) {
                var isActive = card.getAttribute('data-status-option') === selectedValue;
                var activeClasses = (card.getAttribute('data-active-class') || '').split(' ').filter(Boolean);
                var idleClasses = (card.getAttribute('data-idle-class') || '').split(' ').filter(Boolean);

                Array.prototype.forEach.call(isActive ? idleClasses : activeClasses, function (className) {
                    card.classList.remove(className);
                });

                Array.prototype.forEach.call(isActive ? activeClasses : idleClasses, function (className) {
                    card.classList.add(className);
                });
            });
        }

        Array.prototype.forEach.call(statusCards, function (card) {
            var statusInput = card.querySelector('input[name="status"]');

            if (statusInput) {
                statusInput.addEventListener('change', syncStatusCards);
            }
        });

        // Penjaga ukuran foto di sisi browser: berkas di atas 5 MB (batas validasi
        // server `max:5120` KB) dihentikan sebelum dikirim agar tidak memicu error
        // 413 "Content Too Large" dari batas post_max_size server.
        var productForm = document.getElementById('product-form');
        var imageInput = document.getElementById('image');
        var imageSizeError = document.getElementById('image-size-error');
        var previewButton = document.getElementById('preview-product-btn');

        function setImageSizeError(visible) {
            if (!imageSizeError) {
                return;
            }

            if (visible) {
                imageSizeError.classList.remove('hidden');
            } else {
                imageSizeError.classList.add('hidden');
            }
        }

        function isImageTooLarge() {
            if (!imageInput) {
                return false;
            }

            var maxBytes = parseInt(imageInput.getAttribute('data-max-size') || '0', 10);
            var file = imageInput.files && imageInput.files[0];

            return Boolean(file) && maxBytes > 0 && file.size > maxBytes;
        }

        if (imageInput) {
            imageInput.addEventListener('change', function () {
                setImageSizeError(isImageTooLarge());
            });
        }

        if (productForm) {
            productForm.addEventListener('submit', function (event) {
                // Tombol Preview menonaktifkan input berkas sehingga foto tidak ikut
                // terkirim; pemeriksaan ukuran hanya berlaku untuk "Simpan Produk".
                if (event.submitter === previewButton) {
                    return;
                }

                if (isImageTooLarge()) {
                    event.preventDefault();
                    setImageSizeError(true);
                }
            });
        }

        if (!previewButton || !productForm) {
            return;
        }

        // Form edit memuat hidden input `_method=PUT` dari @method('PUT'). Nilai itu
        // HARUS tidak ikut terkirim saat Preview: bila ikut, Laravel melakukan method
        // spoofing sehingga request menjadi `PUT /admin/products/preview`, lalu cocok
        // ke route admin.products.update dengan {product}="preview" → route model
        // binding gagal dan halaman menampilkan 404 Not Found.
        //
        // Input berkas juga dinonaktifkan agar pratinjau tidak mengunggah foto, dan
        // form harus kembali normal supaya "Simpan Produk" tetap memakai PUT/PATCH.
        function toggleInputs(disabled) {
            var methodInput = productForm.querySelector('input[name="_method"]');
            var fileInputs = productForm.querySelectorAll('input[type="file"]');

            if (methodInput) {
                methodInput.disabled = disabled;
            }

            Array.prototype.forEach.call(fileInputs, function (input) {
                input.disabled = disabled;
            });
        }

        previewButton.addEventListener('click', function () {
            toggleInputs(true);

            // Submit native berjalan sinkron pada task ini, jadi timeout 0 ms selalu
            // dieksekusi setelah data form terkirim (atau setelah validasi membatalkan
            // submit) — form edit kembali memakai PUT/PATCH.
            window.setTimeout(function () {
                toggleInputs(false);
            }, 0);
        });
    });
</script>
@endpush

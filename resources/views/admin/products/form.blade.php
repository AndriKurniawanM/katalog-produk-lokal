@extends('layouts.admin')

@section('title', isset($product) ? 'Edit Produk' : 'Tambah Produk')

@section('back')
    <a href="{{ route('admin.products.index') }}"
       class="inline-flex items-center gap-1.5 text-light-on-surface-variant hover:text-light-on-surface font-label text-label-md whitespace-nowrap">
        <span class="material-symbols-outlined text-title-lg" aria-hidden="true">arrow_back</span>
        <span class="hidden sm:inline">Kembali ke Daftar Produk</span>
    </a>
@endsection

@section('content')
    @php
        $inputBase = 'w-full rounded-md border bg-light-surface px-3.5 py-2.5 text-body-md text-light-on-surface placeholder:text-light-on-surface-variant focus:border-light-primary focus:ring-1 focus:ring-light-primary';
        $borderIdle = 'border-light-outline-variant';
        $borderError = 'border-red-500';
    @endphp

    <p class="font-body text-body-md text-light-on-surface-variant -mt-2">
        Draft cukup nama/harga/kategori; untuk Aktif wajib foto dan minimal satu kanal valid (BR-11).
    </p>

    <form action="{{ isset($product) ? route('admin.products.update', $product->id) : route('admin.products.store') }}"
          method="POST"
          enctype="multipart/form-data"
          id="product-form"
          class="bg-light-surface border border-light-outline-variant rounded-lg p-6 sm:p-8 shadow-sm flex flex-col gap-6">
        @csrf
        @if(isset($product))
            @method('PUT')
            <input type="hidden" name="product_id" value="{{ $product->id }}">
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Nama Produk -->
            <div class="md:col-span-2 flex flex-col gap-1.5">
                <label for="name" class="font-label text-label-md text-light-on-surface">Nama Produk *</label>
                <input type="text" id="name" name="name"
                       value="{{ old('name', $product->name ?? '') }}"
                       placeholder="Keripik Singkong Original"
                       class="{{ $inputBase }} {{ $errors->has('name') ? $borderError : $borderIdle }}">
                @error('name')
                    <p class="font-body text-body-md text-light-error">{{ $message }}</p>
                @enderror
            </div>

            <!-- Kategori -->
            <div class="flex flex-col gap-1.5">
                <label for="category_id" class="font-label text-label-md text-light-on-surface">Kategori *</label>
                <select id="category_id" name="category_id"
                        class="{{ $inputBase }} {{ $errors->has('category_id') ? $borderError : $borderIdle }}">
                    <option value="">Pilih Kategori...</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ old('category_id', $product->category_id ?? '') == $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
                @error('category_id')
                    <p class="font-body text-body-md text-light-error">{{ $message }}</p>
                @enderror
            </div>

            <!-- Kelompok Usaha -->
            <div class="flex flex-col gap-1.5">
                <label for="business_group_id" class="font-label text-label-md text-light-on-surface">Kelompok Usaha</label>
                @if(Auth::user() && Auth::user()->isSuperAdmin())
                    <select id="business_group_id" name="business_group_id" class="{{ $inputBase }} {{ $borderIdle }}">
                        @foreach($businessGroups as $bg)
                            <option value="{{ $bg->id }}" {{ old('business_group_id', $product->business_group_id ?? '') == $bg->id ? 'selected' : '' }}>
                                {{ $bg->name }}
                            </option>
                        @endforeach
                    </select>
                @else
                    <input type="text" disabled
                           value="{{ Auth::user()->businessGroup->name ?? 'Kelompok Usaha Saya' }}"
                           class="w-full rounded-md border border-light-outline-variant bg-light-surface-container px-3.5 py-2.5 text-body-md text-light-on-surface-variant cursor-not-allowed">
                    <input type="hidden" name="business_group_id" value="{{ Auth::user()->business_group_id ?? '' }}">
                @endif
                @error('business_group_id')
                    <p class="font-body text-body-md text-light-error">{{ $message }}</p>
                @enderror
            </div>

            <!-- Harga -->
            <div class="flex flex-col gap-1.5">
                <label for="price" class="font-label text-label-md text-light-on-surface">Harga (Rp) *</label>
                <input type="number" id="price" name="price"
                       value="{{ old('price', isset($product) ? (float) $product->price : '') }}"
                       placeholder="0"
                       class="{{ $inputBase }} tabular-nums {{ $errors->has('price') ? $borderError : $borderIdle }}">
                <span class="font-body text-body-md text-light-on-surface-variant">Isi 0 untuk Gratis</span>
                @error('price')
                    <p class="font-body text-body-md text-light-error">{{ $message }}</p>
                @enderror
            </div>

            <!-- Nomor WhatsApp -->
            <div class="flex flex-col gap-1.5">
                <label for="whatsapp_number" class="font-label text-label-md text-light-on-surface">Nomor WhatsApp (opsional)</label>
                <input type="text" id="whatsapp_number" name="whatsapp_number"
                       value="{{ old('whatsapp_number', $product->whatsapp_number ?? '') }}"
                       placeholder="081234567890 atau 6281234567890"
                       class="{{ $inputBase }} {{ $errors->has('whatsapp_number') ? $borderError : $borderIdle }}">
                @error('whatsapp_number')
                    <p class="font-body text-body-md text-light-error">{{ $message }}</p>
                @enderror
            </div>

            <!-- Tautan Shopee -->
            <div class="md:col-span-2 flex flex-col gap-1.5">
                <label for="shopee_url" class="font-label text-label-md text-light-on-surface">Tautan Shopee (opsional)</label>
                <input type="url" id="shopee_url" name="shopee_url"
                       value="{{ old('shopee_url', $product->shopee_url ?? '') }}"
                       placeholder="https://shopee.co.id/..."
                       class="{{ $inputBase }} {{ $errors->has('shopee_url') ? $borderError : $borderIdle }}">
                @error('shopee_url')
                    <p class="font-body text-body-md text-light-error">{{ $message }}</p>
                @enderror
            </div>

            <!-- Deskripsi -->
            <div class="md:col-span-2 flex flex-col gap-1.5">
                <label for="description" class="font-label text-label-md text-light-on-surface">Deskripsi Produk (opsional)</label>
                <textarea id="description" name="description" rows="4"
                          placeholder="Jelaskan bahan, keunggulan, berat bersih, dan asal kelompok usaha..."
                          class="{{ $inputBase }} {{ $errors->has('description') ? $borderError : $borderIdle }}">{{ old('description', $product->description ?? '') }}</textarea>
                @error('description')
                    <p class="font-body text-body-md text-light-error">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <!-- Status Produk -->
        <div class="flex flex-col gap-3">
            <span class="font-label text-label-md text-light-on-surface">Status Produk *</span>
            @php
                $currentStatus = old('status', $product->status ?? 'draft');
                $statusOptions = [
                    [
                        'value' => 'draft',
                        'label' => 'Draft',
                        'desc' => 'Belum dipublikasikan. Cukup nama, harga, dan kategori — foto serta kanal boleh kosong.',
                        'dot' => 'bg-warning',
                        'active_class' => 'border-warning bg-warning-container ring-1 ring-warning',
                        'idle_class' => 'border-light-outline-variant bg-light-surface hover:border-warning',
                    ],
                    [
                        'value' => 'active',
                        'label' => 'Aktif',
                        'desc' => 'Tampil di katalog publik. Wajib punya foto dan minimal satu kanal pembelian valid.',
                        'dot' => 'bg-success',
                        'active_class' => 'border-success bg-success-container ring-1 ring-success',
                        'idle_class' => 'border-light-outline-variant bg-light-surface hover:border-success',
                    ],
                    [
                        'value' => 'archived',
                        'label' => 'Arsip',
                        'desc' => 'Disembunyikan dari publik dan tidak bisa dihapus permanen; riwayat kunjungan & klik tetap tersimpan.',
                        'dot' => 'bg-light-error',
                        'active_class' => 'border-light-error bg-light-error-container ring-1 ring-light-error',
                        'idle_class' => 'border-light-outline-variant bg-light-surface hover:border-light-error',
                    ],
                ];
            @endphp

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3" id="status-options">
                @foreach($statusOptions as $option)
                    <label data-status-option="{{ $option['value'] }}"
                           data-active-class="{{ $option['active_class'] }}"
                           data-idle-class="{{ $option['idle_class'] }}"
                           class="cursor-pointer rounded-md border p-4 transition-colors duration-state-change {{ $currentStatus === $option['value'] ? $option['active_class'] : $option['idle_class'] }}">
                        <span class="flex items-center gap-2">
                            <input type="radio" name="status" value="{{ $option['value'] }}"
                                   {{ $currentStatus === $option['value'] ? 'checked' : '' }}
                                   class="text-light-primary focus:ring-light-primary">
                            <span class="font-label text-label-lg text-light-on-surface">{{ $option['label'] }}</span>
                            <span class="ml-auto w-2 h-2 rounded-full {{ $option['dot'] }}"></span>
                        </span>
                        <span class="block mt-1.5 font-body text-body-md text-light-on-surface-variant">{{ $option['desc'] }}</span>
                    </label>
                @endforeach
            </div>

            @error('status')
                <p class="font-body text-body-md text-light-error">{{ $message }}</p>
            @enderror
        </div>

        <!-- Foto Produk -->
        <div class="flex flex-col gap-3">
            <span class="font-label text-label-md text-light-on-surface">Foto Produk</span>

            <label id="image-dropzone"
                   class="border-2 border-dashed border-light-outline-variant bg-light-surface-container-low rounded-lg p-6 flex flex-col items-center justify-center text-center gap-2 cursor-pointer hover:border-light-primary transition-colors duration-state-change">
                <span class="material-symbols-outlined text-headline-lg text-light-primary" aria-hidden="true">cloud_upload</span>
                <span class="font-label text-label-lg text-light-on-surface">Seret foto ke sini atau klik untuk memilih file</span>
                <span class="font-body text-body-md text-light-on-surface-variant">Maksimal 5 MB, format JPG/PNG/WEBP</span>
                <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp"
                       data-max-size="{{ 5 * 1024 * 1024 }}" class="sr-only">
            </label>

            <p id="image-filename" class="hidden font-body text-body-md text-light-on-surface-variant"></p>

            <!-- Peringatan ukuran berkas (melebihi 5 MB / Error 413) -->
            <div id="image-size-error" class="hidden" role="alert">
                <div class="bg-light-error-container border border-light-error rounded-md p-4 flex items-start gap-3">
                    <span class="material-symbols-outlined text-light-on-error-container text-title-lg shrink-0" aria-hidden="true">warning</span>
                    <div class="flex flex-col gap-0.5">
                        <p class="font-label text-label-lg text-light-on-error-container">Ukuran file terlalu besar (Error 413)</p>
                        <p class="font-body text-body-md text-light-on-error-container">
                            Ukuran foto melebihi 5 MB. Perkecil atau kompres foto terlebih dahulu sebelum menyimpan.
                        </p>
                    </div>
                </div>
            </div>

            @if(isset($product) && $product->image)
                <div class="flex items-center gap-3 p-3 bg-light-surface-container-low border border-light-outline-variant rounded-md">
                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}"
                         class="w-12 h-12 object-cover rounded-md border border-light-outline-variant">
                    <span class="font-label text-label-md text-light-on-surface-variant">Foto saat ini — unggah foto baru untuk mengganti</span>
                </div>
            @endif

            @error('image')
                <p class="font-body text-body-md text-light-error">{{ $message }}</p>
            @enderror
        </div>

        <!-- Produk Unggulan -->
        <div class="p-4 bg-light-surface-container-low border border-light-outline-variant rounded-md flex flex-col gap-1">
            <label class="flex items-center gap-2.5 cursor-pointer">
                <input type="checkbox" name="featured" value="1"
                       {{ old('featured', $product->featured ?? false) ? 'checked' : '' }}
                       class="rounded text-light-primary focus:ring-light-primary w-4 h-4">
                <span class="font-label text-label-lg text-light-on-surface">Tandai sebagai produk unggulan</span>
            </label>
            <p class="font-body text-body-md text-light-on-surface-variant">
                Tampil di bagian 'Produk Unggulan' hanya saat status Aktif.
            </p>
        </div>

        <!-- Tombol Aksi -->
        <div class="border-t border-light-outline-variant pt-6 flex flex-col sm:flex-row sm:items-center gap-3">
            <p class="sm:mr-auto font-label text-label-md text-light-on-surface-variant">
                Preview menampilkan data form saat ini tanpa menyimpan, mengubah status, atau memublikasikan produk.
            </p>
            <div class="flex flex-wrap items-center justify-end gap-3">
                <a href="{{ route('admin.products.index') }}"
                   class="px-5 py-2.5 rounded-md border border-light-outline-variant bg-light-surface text-light-on-surface font-label text-label-lg hover:bg-light-surface-container-low transition-colors duration-state-change">
                    Batal
                </a>
                {{-- Preview (FR-11): submit native ke route preview pada jendela terpisah,
                     sehingga isian form saat ini ikut terkirim tanpa menyimpan apa pun. --}}
                <button type="submit"
                        id="preview-product-btn"
                        formaction="{{ route('admin.products.preview') }}"
                        formmethod="POST"
                        formtarget="pratinjauProduk"
                        formnovalidate
                        class="px-5 py-2.5 rounded-md border border-light-primary bg-light-surface text-light-primary hover:bg-light-primary-container font-label text-label-lg transition-colors duration-state-change">
                    Preview
                </button>
                <button type="submit"
                        class="px-5 py-2.5 rounded-md bg-light-primary text-light-on-primary font-label text-label-lg hover:opacity-95 transition-opacity duration-state-change">
                    Simpan Produk
                </button>
            </div>
        </div>
    </form>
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
            var imageFilename = document.getElementById('image-filename');
            var dropzone = document.getElementById('image-dropzone');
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

            function formatMegabytes(bytes) {
                return (bytes / (1024 * 1024)).toFixed(1).replace('.', ',') + ' MB';
            }

            function refreshImageFeedback() {
                var file = imageInput && imageInput.files && imageInput.files[0];

                if (imageFilename) {
                    if (file) {
                        imageFilename.textContent = 'Berkas dipilih: ' + file.name + ' (' + formatMegabytes(file.size) + ')';
                        imageFilename.classList.remove('hidden');
                    } else {
                        imageFilename.textContent = '';
                        imageFilename.classList.add('hidden');
                    }
                }

                setImageSizeError(isImageTooLarge());
            }

            if (imageInput) {
                imageInput.addEventListener('change', refreshImageFeedback);
            }

            // Dukungan seret & lepas berkas pada area unggah.
            if (dropzone && imageInput) {
                ['dragenter', 'dragover'].forEach(function (eventName) {
                    dropzone.addEventListener(eventName, function (event) {
                        event.preventDefault();
                        dropzone.classList.add('border-light-primary');
                    });
                });

                ['dragleave', 'drop'].forEach(function (eventName) {
                    dropzone.addEventListener(eventName, function (event) {
                        event.preventDefault();
                        dropzone.classList.remove('border-light-primary');
                    });
                });

                dropzone.addEventListener('drop', function (event) {
                    var dropped = event.dataTransfer && event.dataTransfer.files;

                    if (!dropped || dropped.length === 0) {
                        return;
                    }

                    imageInput.files = dropped;
                    refreshImageFeedback();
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






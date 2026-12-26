@extends('layouts.admin')

@section('title', 'Daftar Produk')

@section('content')
    <!-- Toolbar -->
    <form action="{{ route('admin.products.index') }}" method="GET"
          class="bg-light-surface border border-light-outline-variant rounded-lg p-4 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 flex-1">
            <label class="relative flex-1 max-w-sm flex items-center">
                <span class="sr-only">Cari produk</span>
                <span class="material-symbols-outlined absolute left-3 text-light-on-surface-variant text-title-md pointer-events-none" aria-hidden="true">search</span>
                <input type="search" name="q" value="{{ $search ?? '' }}"
                       placeholder="Cari nama produk..."
                       class="w-full rounded-md border border-light-outline-variant bg-light-surface pl-10 pr-4 py-2 text-body-md text-light-on-surface placeholder:text-light-on-surface-variant focus:border-light-primary focus:ring-1 focus:ring-light-primary">
            </label>

            <select name="status" onchange="this.form.submit()" aria-label="Filter status produk"
                    class="rounded-md border border-light-outline-variant bg-light-surface px-3.5 py-2 text-body-md text-light-on-surface focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                <option value="" @selected($statusFilter === '')>Semua Status ({{ $statusCounts['all'] ?? 0 }})</option>
                <option value="active" @selected($statusFilter === 'active')>Aktif ({{ $statusCounts['active'] ?? 0 }})</option>
                <option value="draft" @selected($statusFilter === 'draft')>Draft ({{ $statusCounts['draft'] ?? 0 }})</option>
                <option value="archived" @selected($statusFilter === 'archived')>Arsip ({{ $statusCounts['archived'] ?? 0 }})</option>
            </select>

            <button type="submit"
                    class="px-4 py-2 rounded-md border border-light-outline-variant bg-light-surface text-light-on-surface font-label text-label-lg hover:bg-light-surface-container-low transition-colors duration-state-change whitespace-nowrap">
                Cari
            </button>
        </div>

        <a href="{{ route('admin.products.create') }}"
           class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-md bg-light-primary text-light-on-primary font-label text-label-lg hover:opacity-95 transition-opacity duration-state-change whitespace-nowrap">
            <span class="material-symbols-outlined text-title-md" aria-hidden="true">add</span>
            <span>Tambah Produk</span>
        </a>
    </form>

    <p class="font-label text-label-md text-light-on-surface-variant -mt-3">
        Draft &amp; Arsip tidak tampil di katalog publik.
    </p>

    <!-- Tabel Produk -->
    <div class="w-full overflow-x-auto bg-light-surface border border-light-outline-variant rounded-lg shadow-sm">
        <table class="w-full text-left border-collapse">
            <thead class="bg-light-surface-container-low border-b border-light-outline-variant">
                <tr>
                    <th scope="col" class="px-4 py-3.5 font-label text-label-md text-light-on-surface-variant">Produk</th>
                    <th scope="col" class="px-4 py-3.5 font-label text-label-md text-light-on-surface-variant">Kategori</th>
                    <th scope="col" class="px-4 py-3.5 font-label text-label-md text-light-on-surface-variant">Kelompok Usaha</th>
                    <th scope="col" class="px-4 py-3.5 font-label text-label-md text-light-on-surface-variant">Harga</th>
                    <th scope="col" class="px-4 py-3.5 font-label text-label-md text-light-on-surface-variant">Status</th>
                    <th scope="col" class="px-4 py-3.5 font-label text-label-md text-light-on-surface-variant text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-light-outline-variant">
                @forelse($products as $product)
                    <tr class="hover:bg-light-surface-container-low">
                        <td class="px-4 py-3.5">
                            <div class="flex items-center gap-3">
                                @if($product->image)
                                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}"
                                         class="w-11 h-11 rounded-md object-cover shrink-0 border border-light-outline-variant">
                                @else
                                    <span class="w-11 h-11 rounded-md bg-light-surface-container border border-light-outline-variant flex items-center justify-center shrink-0 text-light-on-surface-variant">
                                        <span class="material-symbols-outlined text-title-md" aria-hidden="true">image</span>
                                    </span>
                                @endif
                                <span class="flex flex-col gap-1">
                                    <span class="font-label text-label-lg text-light-on-surface">{{ $product->name }}</span>
                                    @if($product->featured)
                                        <span class="inline-flex self-start items-center px-2 py-0.5 rounded-full bg-accent-container text-on-accent-container font-label text-label-sm">Unggulan</span>
                                    @endif
                                </span>
                            </div>
                        </td>
                        <td class="px-4 py-3.5 font-body text-body-md text-light-on-surface-variant">{{ $product->category->name ?? '-' }}</td>
                        <td class="px-4 py-3.5 font-body text-body-md text-light-on-surface-variant">{{ $product->businessGroup->name ?? '-' }}</td>
                        <td class="px-4 py-3.5">
                            @if((float) $product->price === 0.0)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-accent-container text-on-accent-container font-label text-label-md">Gratis</span>
                            @else
                                <span class="font-body text-body-md text-light-on-surface tabular-nums">Rp{{ number_format($product->price, 0, ',', '.') }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5">
                            @if($product->status === 'active')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-success-container text-on-success-container font-label text-label-md whitespace-nowrap">
                                    Aktif &middot; Tampil di katalog
                                </span>
                            @elseif($product->status === 'draft')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-warning-container text-on-warning-container font-label text-label-md whitespace-nowrap">
                                    Draft &middot; Belum terbit
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-light-surface-container-high text-on-surface-variant font-label text-label-md whitespace-nowrap">
                                    Arsip &middot; Ditarik
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="flex items-center justify-end gap-1.5">
                                <a href="{{ route('admin.products.edit', $product->id) }}"
                                   class="px-2.5 py-1.5 rounded-md border border-light-outline-variant text-light-on-surface hover:bg-light-surface-container font-label text-label-md whitespace-nowrap">
                                    Ubah
                                </a>

                                @if($product->isActive())
                                    <a href="{{ route('catalog.show', $product->slug) }}" target="_blank" rel="noopener"
                                       class="px-2.5 py-1.5 rounded-md border border-light-outline-variant text-light-on-surface hover:bg-light-surface-container font-label text-label-md whitespace-nowrap">
                                        Pratinjau
                                    </a>
                                    {{-- FR-13: QR hanya tersedia untuk produk berstatus Aktif --}}
                                    <button type="button"
                                            class="qr-trigger px-2.5 py-1.5 rounded-md border border-light-outline-variant text-light-on-surface hover:bg-light-surface-container font-label text-label-md whitespace-nowrap"
                                            data-qr-url="{{ route('admin.products.qr', $product->id) }}"
                                            data-qr-name="{{ $product->name }}">
                                        QR Code
                                    </button>
                                @else
                                    <span class="px-2.5 py-1.5 rounded-md border border-light-outline-variant text-light-on-surface-variant opacity-50 font-label text-label-md whitespace-nowrap">
                                        Pratinjau
                                    </span>
                                @endif

                                @if($product->isArchived())
                                    {{-- Produk Arsip tidak perlu diarsipkan ulang; sediakan jalur pulih ke Draft --}}
                                    <form action="{{ route('admin.products.draft', $product->id) }}" method="POST" class="inline"
                                          onsubmit="return confirm('Pulihkan produk ini dari Arsip menjadi Draft?')">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1.5 rounded-md border border-light-primary text-light-primary hover:bg-light-primary-container font-label text-label-md whitespace-nowrap">
                                            Pulihkan ke Draft
                                        </button>
                                    </form>
                                @else
                                    <form action="{{ route('admin.products.archive', $product->id) }}" method="POST" class="inline"
                                          onsubmit="return confirm('Arsipkan produk ini?')">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1.5 rounded-md border border-light-outline-variant text-light-on-surface-variant hover:bg-light-surface-container font-label text-label-md whitespace-nowrap">
                                            Arsipkan
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center font-body text-body-md text-light-on-surface-variant">
                            @if($statusFilter === 'active')
                                Belum ada produk berstatus Aktif.
                            @elseif($statusFilter === 'draft')
                                Belum ada produk berstatus Draft.
                            @elseif($statusFilter === 'archived')
                                Belum ada produk berstatus Arsip.
                            @else
                                Belum ada produk yang ditambahkan.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Modal QR Code Produk (SRS FR-13) -->
    <div id="qr-modal" class="hidden fixed inset-0 z-50 bg-black/50 p-4 flex items-center justify-center">
        <div class="bg-light-surface border border-light-outline-variant rounded-lg shadow-lg w-full max-w-sm p-6 text-center flex flex-col gap-3">
            <h3 class="font-headline text-title-lg text-light-on-surface">QR Code Produk</h3>
            <p id="qr-modal-name" class="font-body text-body-md text-light-on-surface-variant">&nbsp;</p>

            <img id="qr-modal-image" src="" alt="QR Code produk"
                 class="w-64 h-64 mx-auto border border-light-outline-variant rounded-md bg-light-surface-container-low">

            <p class="font-label text-label-md text-light-on-surface-variant">
                Arahkan kamera ke QR untuk membuka halaman detail produk.
            </p>

            <div class="flex items-center justify-center gap-2 pt-2">
                <a id="qr-modal-download" href="#"
                   class="px-4 py-2 rounded-md bg-light-primary text-light-on-primary font-label text-label-lg hover:opacity-95 transition-opacity duration-state-change">
                    Unduh PNG
                </a>
                <button type="button" id="qr-modal-close"
                        class="px-4 py-2 rounded-md border border-light-outline-variant bg-light-surface text-light-on-surface font-label text-label-lg hover:bg-light-surface-container-low">
                    Tutup
                </button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var modal = document.getElementById('qr-modal');
            var image = document.getElementById('qr-modal-image');
            var nameLabel = document.getElementById('qr-modal-name');
            var downloadLink = document.getElementById('qr-modal-download');
            var closeButton = document.getElementById('qr-modal-close');

            if (!modal || !image || !downloadLink) {
                return;
            }

            function closeModal() {
                modal.classList.add('hidden');
                image.removeAttribute('src');
            }

            document.querySelectorAll('.qr-trigger').forEach(function (trigger) {
                trigger.addEventListener('click', function () {
                    var url = trigger.getAttribute('data-qr-url');

                    image.src = url;
                    nameLabel.textContent = trigger.getAttribute('data-qr-name') || '';
                    downloadLink.href = url + (url.indexOf('?') === -1 ? '?' : '&') + 'download=1';

                    modal.classList.remove('hidden');
                });
            });

            if (closeButton) {
                closeButton.addEventListener('click', closeModal);
            }

            modal.addEventListener('click', function (event) {
                if (event.target === modal) {
                    closeModal();
                }
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                    closeModal();
                }
            });
        });
    </script>
@endpush




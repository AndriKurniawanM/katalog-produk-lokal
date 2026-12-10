@extends('layouts.admin')

@section('content')
<div class="flex items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-[#7B1F2B]">Daftar Produk</h1>
        <p class="text-xs text-gray-500">Kelola dan pantau seluruh produk kelompok usaha Anda.</p>
    </div>
    <a href="{{ route('admin.products.create') }}" class="px-4 py-2 bg-[#7B1F2B] hover:bg-[#5D1720] text-white rounded-lg text-sm font-semibold transition flex items-center gap-1">
        <span>+</span> Tambah Produk
    </a>
</div>

<div class="bg-white border border-gray-200 rounded-xl overflow-hidden shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-[#FAF1F2] text-[#7B1F2B] text-xs uppercase font-bold border-b border-red-100">
                <tr>
                    <th class="px-4 py-3">Foto</th>
                    <th class="px-4 py-3">Nama Produk</th>
                    <th class="px-4 py-3">Kategori</th>
                    <th class="px-4 py-3">Harga</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($products as $product)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3">
                            <div class="w-12 h-12 rounded-lg bg-gray-100 overflow-hidden flex items-center justify-center border border-gray-200">
                                @if($product->image)
                                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                                @else
                                    <span class="text-[10px] text-gray-400 font-bold">N/A</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-4 py-3 font-semibold text-gray-900">
                            {{ $product->name }}
                            @if($product->featured)
                                <span class="ml-1 text-[10px] bg-yellow-100 text-yellow-800 font-bold px-1.5 py-0.5 rounded">Featured</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-gray-600">{{ $product->category->name ?? '-' }}</td>
                        <td class="px-4 py-3 font-medium text-gray-900">
                            @if((float) $product->price === 0.0)
                                Gratis
                            @else
                                Rp{{ number_format($product->price, 0, ',', '.') }}
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if($product->status === 'active')
                                <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-green-100 text-green-800">Aktif</span>
                            @elseif($product->status === 'draft')
                                <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-gray-100 text-gray-700">Draft</span>
                            @else
                                <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-red-100 text-red-800">Arsip</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center">
                            <div class="flex items-center justify-center space-x-2 text-xs">
                                <a href="{{ route('admin.products.edit', $product->id) }}" class="font-semibold text-blue-600 hover:underline">Edit</a>

                                @if($product->isActive())
                                    <span class="text-gray-300">|</span>
                                    {{-- FR-13: QR hanya tersedia untuk produk berstatus Aktif --}}
                                    <button
                                        type="button"
                                        class="qr-trigger font-semibold text-[#7B1F2B] hover:underline"
                                        data-qr-url="{{ route('admin.products.qr', $product->id) }}"
                                        data-qr-name="{{ $product->name }}"
                                    >QR</button>
                                @endif

                                <span class="text-gray-300">|</span>
                                <form action="{{ route('admin.products.archive', $product->id) }}" method="POST" class="inline" onsubmit="return confirm('Arsipkan produk ini?')">
                                    @csrf
                                    <button type="submit" class="font-semibold text-red-600 hover:underline">Arsip</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-gray-400">Belum ada produk yang ditambahkan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Modal QR Code Produk (SRS FR-13): tampilkan & unduh PNG --}}
<div id="qr-modal" class="hidden fixed inset-0 z-50 bg-black/50 p-4 flex items-center justify-center">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-sm p-6 text-center">
        <h3 class="text-sm font-bold text-[#7B1F2B] mb-1">QR Code Produk</h3>
        <p id="qr-modal-name" class="text-xs text-gray-500 mb-3">&nbsp;</p>

        <img id="qr-modal-image" src="" alt="QR Code produk" class="w-64 h-64 mx-auto border border-gray-200 rounded-lg bg-gray-50">

        <p class="text-[11px] text-gray-400 mt-3">Arahkan kamera ke QR untuk membuka halaman detail produk.</p>

        <div class="flex items-center justify-center gap-2 mt-4">
            <a id="qr-modal-download" href="#" class="px-4 py-2 bg-[#7B1F2B] hover:bg-[#5D1720] text-white text-xs font-semibold rounded-lg transition">
                Unduh PNG
            </a>
            <button type="button" id="qr-modal-close" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg transition">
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

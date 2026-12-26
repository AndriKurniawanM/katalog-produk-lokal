@extends('layouts.admin')

@section('content')
<div class="mb-6">
    @if(Auth::user() && Auth::user()->isSuperAdmin())
        <h1 class="text-2xl font-bold text-gray-900">Monitoring Program</h1>
        <p class="text-xs text-gray-500">Periode default: seluruh waktu • filter periode belum tersedia (v1.4).</p>
    @else
        <h1 class="text-2xl font-bold text-gray-900">Ringkasan Kelompok Saya</h1>
        <p class="text-xs text-gray-500">Statistik produk hanya untuk kelompok usaha operator.</p>
    @endif
</div>

<!-- Statistik Cards -->
<div class="grid grid-cols-2 md:grid-cols-4 xl:grid-cols-5 gap-4 mb-8">
    @if(Auth::user() && Auth::user()->isSuperAdmin())
        <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
            <div class="text-xs text-gray-500 font-medium">Kelompok Usaha</div>
            <div class="text-2xl font-bold text-[#7B1F2B] mt-1">{{ $stats['business_groups'] ?? 0 }}</div>
        </div>
    @endif

    <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
        <div class="text-xs text-gray-500 font-medium">Total Produk</div>
        <div class="text-2xl font-bold text-[#7B1F2B] mt-1">{{ $stats['total_products'] ?? 0 }}</div>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
        <div class="text-xs text-gray-500 font-medium">Aktif</div>
        <div class="text-2xl font-bold text-green-700 mt-1">{{ $stats['active_products'] ?? 0 }}</div>
        <div class="text-[11px] text-gray-400 mt-1">Tampil di katalog publik</div>
    </div>

    <div class="bg-white border border-amber-200 rounded-xl p-4 shadow-sm">
        <div class="text-xs text-gray-500 font-medium">Draft</div>
        <div class="text-2xl font-bold text-amber-600 mt-1">{{ $stats['draft_products'] ?? 0 }}</div>
        <div class="text-[11px] text-gray-400 mt-1">Belum dipublikasikan</div>
    </div>

    <div class="bg-white border border-red-200 rounded-xl p-4 shadow-sm">
        <div class="text-xs text-gray-500 font-medium">Arsip</div>
        <div class="text-2xl font-bold text-red-700 mt-1">{{ $stats['archived_products'] ?? 0 }}</div>
        <div class="text-[11px] text-gray-400 mt-1">Disembunyikan, riwayat tetap ada</div>
    </div>

    @if(Auth::user() && Auth::user()->isSuperAdmin())
        <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
            <div class="text-xs text-gray-500 font-medium">Operator</div>
            <div class="text-2xl font-bold text-[#7B1F2B] mt-1">{{ $stats['operators'] ?? 0 }}</div>
        </div>
        <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
            <div class="text-xs text-gray-500 font-medium">Interaksi</div>
            <div class="text-2xl font-bold text-[#7B1F2B] mt-1">{{ number_format($stats['interactions'] ?? 0, 0, ',', '.') }}</div>
        </div>
    @endif

    <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
        <div class="text-xs text-gray-500 font-medium">Tampilan</div>
        <div class="text-2xl font-bold text-[#7B1F2B] mt-1">{{ number_format($stats['views'] ?? 0, 0, ',', '.') }}</div>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
        <div class="text-xs text-gray-500 font-medium">Klik WhatsApp</div>
        <div class="text-2xl font-bold text-[#7B1F2B] mt-1">{{ number_format($stats['wa_clicks'] ?? 0, 0, ',', '.') }}</div>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">
        <div class="text-xs text-gray-500 font-medium">Klik Shopee</div>
        <div class="text-2xl font-bold text-[#7B1F2B] mt-1">{{ number_format($stats['shopee_clicks'] ?? 0, 0, ',', '.') }}</div>
    </div>
</div>

@if(Auth::user() && Auth::user()->isSuperAdmin())
    <!-- Diagram Komposisi & Produk Tertinggi (Gambar 15.6) -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
            <h3 class="font-bold text-base text-[#7B1F2B] mb-4">Komposisi Interaksi</h3>
            <div class="space-y-4 text-xs">
                <div>
                    <div class="flex justify-between mb-1 font-semibold text-gray-700">
                        <span>Tampilan</span>
                        <span>{{ $stats['views'] ?? 0 }} • {{ $percentages['views'] ?? '0' }}%</span>
                    </div>
                    <div class="w-full bg-gray-100 rounded-full h-2">
                        <div class="bg-teal-700 h-2 rounded-full" style="width: {{ $percentages['views'] ?? 0 }}%"></div>
                    </div>
                </div>
                <div>
                    <div class="flex justify-between mb-1 font-semibold text-gray-700">
                        <span>Klik WhatsApp</span>
                        <span>{{ $stats['wa_clicks'] ?? 0 }} • {{ $percentages['wa'] ?? '0' }}%</span>
                    </div>
                    <div class="w-full bg-gray-100 rounded-full h-2">
                        <div class="bg-[#7B1F2B] h-2 rounded-full" style="width: {{ $percentages['wa'] ?? 0 }}%"></div>
                    </div>
                </div>
                <div>
                    <div class="flex justify-between mb-1 font-semibold text-gray-700">
                        <span>Klik Shopee</span>
                        <span>{{ $stats['shopee_clicks'] ?? 0 }} • {{ $percentages['shopee'] ?? '0' }}%</span>
                    </div>
                    <div class="w-full bg-gray-100 rounded-full h-2">
                        <div class="bg-amber-600 h-2 rounded-full" style="width: {{ $percentages['shopee'] ?? 0 }}%"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
            <h3 class="font-bold text-base text-[#7B1F2B] mb-4">Produk Interaksi Tertinggi</h3>
            <div class="space-y-3 text-sm">
                @forelse($topProducts ?? [] as $tp)
                    <div class="flex justify-between border-b border-gray-100 pb-2">
                        <span class="font-medium text-gray-800">{{ $tp->name }}</span>
                        <span class="text-xs text-gray-500 font-semibold">{{ ($tp->views_count ?? 0) + ($tp->purchase_clicks_count ?? 0) }} event</span>
                    </div>
                @empty
                    <p class="text-xs text-gray-400">Belum ada data interaksi tercatat.</p>
                @endforelse
            </div>
            <p class="text-xs text-gray-400 mt-4">Interaksi = view + WA + Shopee</p>
        </div>
    </div>
@endif
@endsection

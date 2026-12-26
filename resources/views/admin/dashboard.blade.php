@extends('layouts.admin')

@php
    $isSuperAdmin = Auth::user() && Auth::user()->isSuperAdmin();
@endphp

@section('title', $isSuperAdmin ? 'Monitoring Program' : 'Ringkasan Kelompok Saya')

@section('content')
    <p class="font-body text-body-md text-light-on-surface-variant -mt-2">
        @if($isSuperAdmin)
            Periode default: seluruh waktu &bull; filter periode belum tersedia (v1.4).
        @else
            Statistik produk hanya untuk kelompok usaha operator.
        @endif
    </p>

    <!-- Kartu Metrik Utama -->
    <section class="grid grid-cols-1 md:grid-cols-3 gap-6 items-stretch" aria-label="Ringkasan Metrik Utama">
        <article class="bg-light-surface border border-light-outline-variant rounded-lg p-6 shadow-sm flex flex-col gap-3">
            <header class="flex items-center justify-between gap-3">
                <h2 class="font-label text-label-md text-light-on-surface-variant">Total Produk</h2>
                <span class="material-symbols-outlined text-light-primary text-headline-sm" aria-hidden="true">inventory_2</span>
            </header>
            <div>
                <p class="font-headline text-headline-lg text-light-on-surface tabular-nums">{{ $stats['total_products'] ?? 0 }}</p>
                <p class="font-body text-body-md text-light-on-surface-variant">
                    {{ $stats['active_products'] ?? 0 }} aktif &middot; {{ $stats['draft_products'] ?? 0 }} Draft &middot; {{ $stats['archived_products'] ?? 0 }} Arsip
                </p>
            </div>
        </article>

        <article class="bg-light-surface border border-light-outline-variant rounded-lg p-6 shadow-sm flex flex-col gap-3">
            <header class="flex items-center justify-between gap-3">
                <h2 class="font-label text-label-md text-light-on-surface-variant">Total Dilihat (Views)</h2>
                <span class="material-symbols-outlined text-light-primary text-headline-sm" aria-hidden="true">visibility</span>
            </header>
            <div>
                <p class="font-headline text-headline-lg text-light-on-surface tabular-nums">{{ number_format($stats['views'] ?? 0, 0, ',', '.') }}</p>
                <p class="font-body text-body-md text-light-on-surface-variant">Tampilan halaman detail produk</p>
            </div>
        </article>

        <article class="bg-light-surface border border-light-outline-variant rounded-lg p-6 shadow-sm flex flex-col gap-3">
            <header class="flex items-center justify-between gap-3">
                <h2 class="font-label text-label-md text-light-on-surface-variant">Total Klik Pembelian</h2>
                <span class="material-symbols-outlined text-light-secondary text-headline-sm" aria-hidden="true">ads_click</span>
            </header>
            <div>
                <p class="font-headline text-headline-lg text-light-on-surface tabular-nums">{{ number_format(($stats['wa_clicks'] ?? 0) + ($stats['shopee_clicks'] ?? 0), 0, ',', '.') }}</p>
                <p class="font-body text-body-md text-light-on-surface-variant">
                    WhatsApp {{ number_format($stats['wa_clicks'] ?? 0, 0, ',', '.') }} &middot; Shopee {{ number_format($stats['shopee_clicks'] ?? 0, 0, ',', '.') }}
                </p>
            </div>
        </article>

        @if($isSuperAdmin)
            <article class="bg-light-surface border border-light-outline-variant rounded-lg p-6 shadow-sm flex flex-col gap-3">
                <header class="flex items-center justify-between gap-3">
                    <h2 class="font-label text-label-md text-light-on-surface-variant">Kelompok Usaha</h2>
                    <span class="material-symbols-outlined text-light-primary text-headline-sm" aria-hidden="true">diversity_3</span>
                </header>
                <div>
                    <p class="font-headline text-headline-lg text-light-on-surface tabular-nums">{{ $stats['business_groups'] ?? 0 }}</p>
                    <p class="font-body text-body-md text-light-on-surface-variant">Kelompok usaha terdaftar</p>
                </div>
            </article>

            <article class="bg-light-surface border border-light-outline-variant rounded-lg p-6 shadow-sm flex flex-col gap-3">
                <header class="flex items-center justify-between gap-3">
                    <h2 class="font-label text-label-md text-light-on-surface-variant">Operator</h2>
                    <span class="material-symbols-outlined text-light-primary text-headline-sm" aria-hidden="true">manage_accounts</span>
                </header>
                <div>
                    <p class="font-headline text-headline-lg text-light-on-surface tabular-nums">{{ $stats['operators'] ?? 0 }}</p>
                    <p class="font-body text-body-md text-light-on-surface-variant">Akun operator lokal</p>
                </div>
            </article>
        @endif
    </section>

    @php
        $composition = [
            ['label' => 'Tampilan', 'value' => $stats['views'] ?? 0, 'pct' => $percentages['views'] ?? 0, 'bar' => 'bg-light-primary'],
            ['label' => 'Klik WhatsApp', 'value' => $stats['wa_clicks'] ?? 0, 'pct' => $percentages['wa'] ?? 0, 'bar' => 'bg-light-secondary'],
            ['label' => 'Klik Shopee', 'value' => $stats['shopee_clicks'] ?? 0, 'pct' => $percentages['shopee'] ?? 0, 'bar' => 'bg-accent'],
        ];
    @endphp

    <section class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">

        <!-- Diagram Komposisi Interaksi -->
        <article class="lg:col-span-7 bg-light-surface border border-light-outline-variant rounded-lg p-6 shadow-sm flex flex-col gap-5">
            <header class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-col gap-0.5">
                    <h2 class="font-headline text-title-lg text-light-on-surface">Komposisi Interaksi</h2>
                    <p class="font-body text-body-md text-light-on-surface-variant">
                        Seluruh waktu &middot; total {{ number_format($stats['interactions'] ?? 0, 0, ',', '.') }} interaksi
                    </p>
                </div>
                <div class="flex items-center gap-4">
                    @foreach($composition as $item)
                        <span class="inline-flex items-center gap-1.5 font-label text-label-md text-light-on-surface">
                            <span class="w-3 h-3 rounded-sm {{ $item['bar'] }} inline-block"></span>
                            <span>{{ $item['label'] }}</span>
                        </span>
                    @endforeach
                </div>
            </header>

            <div class="flex-1 flex items-end justify-around gap-4 pt-4 min-h-[220px] border-b border-light-outline-variant pb-3">
                @foreach($composition as $item)
                    <div class="flex-1 flex flex-col items-center gap-2">
                        <div class="w-full flex items-end justify-center gap-1.5 h-44">
                            <div class="w-10 max-w-full {{ $item['bar'] }} rounded-t-sm"
                                 style="height: {{ max((float) $item['pct'], 2) }}%"
                                 title="{{ $item['label'] }}: {{ $item['value'] }} ({{ $item['pct'] }}%)"></div>
                        </div>
                        <span class="font-label text-label-sm text-light-on-surface-variant">{{ $item['label'] }}</span>
                        <span class="font-mono text-mono-md text-light-on-surface tabular-nums whitespace-nowrap">
                            {{ number_format((float) $item['value'], 0, ',', '.') }} &middot; {{ $item['pct'] }}%
                        </span>
                    </div>
                @endforeach
            </div>
        </article>

        <!-- Daftar Produk Interaksi Tertinggi -->
        <article class="lg:col-span-5 bg-light-surface border border-light-outline-variant rounded-lg p-6 shadow-sm flex flex-col gap-4">
            <header class="flex items-center justify-between gap-2">
                <h2 class="font-headline text-title-lg text-light-on-surface">Produk Interaksi Tertinggi</h2>
            </header>

            <ol class="flex flex-col divide-y divide-light-outline-variant">
                @forelse($topProducts ?? [] as $topProduct)
                    <li class="py-3 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-6 h-6 rounded-full {{ $loop->first ? 'bg-light-primary text-light-on-primary' : 'bg-light-surface-container-high text-light-on-surface' }} font-label text-label-sm flex items-center justify-center shrink-0 tabular-nums">
                                {{ $loop->iteration }}
                            </span>
                            <div class="min-w-0">
                                <p class="font-label text-label-lg text-light-on-surface truncate">{{ $topProduct->name }}</p>
                                <p class="font-body text-body-md text-light-on-surface-variant">
                                    {{ number_format($topProduct->views_count ?? 0, 0, ',', '.') }} dilihat &middot;
                                    {{ number_format($topProduct->purchase_clicks_count ?? 0, 0, ',', '.') }} klik
                                </p>
                            </div>
                        </div>
                        <span class="font-label text-label-md text-light-primary tabular-nums shrink-0">
                            {{ number_format(($topProduct->views_count ?? 0) + ($topProduct->purchase_clicks_count ?? 0), 0, ',', '.') }} event
                        </span>
                    </li>
                @empty
                    <li class="py-6 text-center font-body text-body-md text-light-on-surface-variant">
                        Belum ada data interaksi tercatat.
                    </li>
                @endforelse
            </ol>

            <p class="font-label text-label-md text-light-on-surface-variant">Interaksi = view + WA + Shopee</p>
        </article>
    </section>

@endsection

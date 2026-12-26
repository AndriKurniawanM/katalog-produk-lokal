<!DOCTYPE html>
<html lang="id">
<head>
    <title>@yield('title', 'Katalog Digital Produk Lokal') — Katalog Digital Produk Lokal</title>
    @include('layouts.partials.design-head')
</head>
<body class="bg-light-background text-light-on-background font-body min-h-screen flex flex-col">

    <!-- Header Publik -->
    <header class="sticky top-0 z-30 bg-light-surface border-b border-light-outline-variant">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('catalog.index') }}" class="flex items-center gap-3 shrink-0 focus-visible:outline focus-visible:outline-2 focus-visible:outline-light-primary rounded-md">
                <span class="w-9 h-9 rounded-md bg-light-primary text-light-on-primary flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-title-lg" aria-hidden="true">storefront</span>
                </span>
                <span class="flex flex-col">
                    <span class="font-headline text-title-md text-light-on-surface leading-tight">Katalog Digital Produk Lokal</span>
                    <span class="font-label text-label-sm text-light-on-surface-variant">Produk Unggulan UMKM Desa</span>
                </span>
            </a>

            <nav class="flex items-center gap-2 sm:gap-6">
                <a href="{{ route('catalog.index') }}"
                   class="hidden sm:inline font-label text-label-lg text-light-on-surface-variant hover:text-light-primary transition-colors duration-state-change">
                    Katalog
                </a>
                <a href="{{ route('about') }}"
                   class="hidden sm:inline font-label text-label-lg text-light-on-surface-variant hover:text-light-primary transition-colors duration-state-change">
                    Tentang Desa
                </a>
                @auth
                    <a href="{{ route('admin.dashboard') }}"
                       class="font-label text-label-lg text-light-on-surface-variant hover:text-light-primary inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md hover:bg-light-surface-container-low transition-colors duration-state-change">
                        <span class="material-symbols-outlined text-title-md" aria-hidden="true">admin_panel_settings</span>
                        <span class="hidden sm:inline">Panel Admin</span>
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="font-label text-label-lg text-light-on-surface-variant hover:text-light-primary inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md hover:bg-light-surface-container-low transition-colors duration-state-change">
                        <span class="material-symbols-outlined text-title-md" aria-hidden="true">admin_panel_settings</span>
                        <span class="hidden sm:inline">Login Admin</span>
                    </a>
                @endauth
            </nav>
        </div>
    </header>

    <!-- Konten Utama -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 py-8 flex flex-col gap-8">
        @if(session('success'))
            <div class="p-4 bg-success-container text-on-success-container border border-success rounded-md font-body text-body-md">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="p-4 bg-light-error-container text-light-on-error-container border border-light-error rounded-md font-body text-body-md">
                {{ session('error') }}
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-light-surface-container-low border-t border-light-outline-variant mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8 flex flex-col sm:flex-row items-center justify-between gap-4">
            <p class="font-body text-body-md text-light-on-surface-variant text-center sm:text-left">
                &copy; {{ date('Y') }} Katalog Digital Produk Lokal &middot; Pemerintah Desa
            </p>
            @auth
                <a href="{{ route('admin.dashboard') }}" class="font-label text-label-md text-light-on-surface-variant hover:text-light-primary transition-colors duration-state-change">Panel Admin</a>
            @else
                <a href="{{ route('login') }}" class="font-label text-label-md text-light-on-surface-variant hover:text-light-primary transition-colors duration-state-change">Login Admin</a>
            @endauth
        </div>
    </footer>
</body>
</html>

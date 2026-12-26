<!DOCTYPE html>
<html lang="id">
<head>
    <title>@yield('title', 'Panel Admin') — Katalog Digital Produk Lokal</title>
    @include('layouts.partials.design-head')
</head>
<body class="bg-light-surface-container-low text-light-on-background font-body min-h-screen flex">

    @php
        $user = Auth::user();
        $isSuperAdmin = $user && $user->isSuperAdmin();

        $adminMenu = [
            ['route' => route('admin.dashboard'), 'active' => request()->routeIs('admin.dashboard'), 'icon' => 'dashboard', 'label' => 'Dashboard', 'super' => false],
            ['route' => route('admin.products.index'), 'active' => request()->routeIs('admin.products.index') || request()->routeIs('admin.products.edit'), 'icon' => 'inventory_2', 'label' => 'Kelola Produk', 'super' => false],
            ['route' => route('admin.products.create'), 'active' => request()->routeIs('admin.products.create'), 'icon' => 'add_box', 'label' => 'Tambah Produk', 'super' => false],
            ['route' => route('admin.operators.index'), 'active' => request()->routeIs('admin.operators.*'), 'icon' => 'manage_accounts', 'label' => 'Kelola Operator', 'super' => true],
            ['route' => route('admin.business-groups.index'), 'active' => request()->routeIs('admin.business-groups.*'), 'icon' => 'store', 'label' => 'Kelompok Usaha', 'super' => true],
            ['route' => route('admin.categories.index'), 'active' => request()->routeIs('admin.categories.*'), 'icon' => 'category', 'label' => 'Kategori', 'super' => true],
            ['route' => route('admin.backup.download'), 'active' => request()->routeIs('admin.backup.*'), 'icon' => 'database', 'label' => 'Backup Data', 'super' => true],
        ];
        $adminMenu = array_values(array_filter($adminMenu, fn ($item) => ! $item['super'] || $isSuperAdmin));
    @endphp

    <!-- Sidebar Admin (dapat diciutkan) -->
    <aside id="admin-sidebar"
           class="hidden lg:flex w-64 shrink-0 bg-light-surface border-r border-light-outline-variant min-h-screen flex-col justify-between transition-all duration-surface-enter">
        <div class="flex flex-col gap-6 p-4">
            <div class="flex items-center justify-between gap-2 px-2 pt-1">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 overflow-hidden">
                    <span class="w-9 h-9 rounded-md bg-light-primary text-light-on-primary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-title-lg" aria-hidden="true">storefront</span>
                    </span>
                    <span class="sidebar-label flex flex-col">
                        <span class="font-headline text-label-lg text-light-on-surface leading-tight">Produk Lokal</span>
                        <span class="font-label text-label-sm text-light-on-surface-variant">Panel Admin</span>
                    </span>
                </a>
                <button id="sidebar-toggle" type="button" aria-label="Ciutkan sidebar"
                        class="w-8 h-8 rounded-md hover:bg-light-surface-container-low text-light-on-surface-variant flex items-center justify-center">
                    <span class="material-symbols-outlined text-title-md" aria-hidden="true">menu_open</span>
                </button>
            </div>

            <nav aria-label="Menu Admin" class="flex flex-col gap-1">
                @foreach($adminMenu as $item)
                    <a href="{{ $item['route'] }}"
                       @if($item['active']) aria-current="page" @endif
                       class="flex items-center gap-3 px-3 py-2.5 rounded-md font-label text-label-lg transition-colors duration-state-change {{ $item['active'] ? 'bg-light-primary-container text-light-on-primary-container' : 'text-light-on-surface-variant hover:bg-light-surface-container-low hover:text-light-on-surface' }}">
                        <span class="material-symbols-outlined text-title-lg shrink-0" aria-hidden="true">{{ $item['icon'] }}</span>
                        <span class="sidebar-label">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>
        </div>

        <div class="p-4 border-t border-light-outline-variant flex flex-col gap-1">
            <a href="{{ route('catalog.index') }}" target="_blank" rel="noopener"
               class="flex items-center gap-3 px-3 py-2 rounded-md text-light-on-surface-variant hover:bg-light-surface-container-low font-label text-label-md">
                <span class="material-symbols-outlined text-title-md shrink-0" aria-hidden="true">open_in_new</span>
                <span class="sidebar-label">Lihat Katalog Publik</span>
            </a>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit"
                        class="w-full flex items-center gap-3 px-3 py-2 rounded-md text-light-error hover:bg-light-error-container font-label text-label-md transition-colors duration-state-change">
                    <span class="material-symbols-outlined text-title-md shrink-0" aria-hidden="true">logout</span>
                    <span class="sidebar-label">Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Area Kerja -->
    <div class="flex-1 flex flex-col min-w-0">
        <header class="bg-light-surface border-b border-light-outline-variant px-4 sm:px-8 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                @yield('back')
                <h1 class="font-headline text-headline-sm text-light-on-surface truncate">@yield('title', 'Panel Admin')</h1>
            </div>
            <div class="flex items-center gap-3 shrink-0">
                <span class="px-3 py-1 rounded-full bg-light-primary-container text-light-on-primary-container font-label text-label-md whitespace-nowrap">
                    {{ $isSuperAdmin ? 'Super Admin' : 'Operator Desa' }}
                </span>
                <span class="font-body text-body-md text-light-on-surface-variant hidden sm:inline">
                    {{ $user->name ?? 'Akun Pengelola' }}
                </span>
            </div>
        </header>

        <!-- Navigasi ringkas untuk layar kecil -->
        <nav aria-label="Menu Admin Ringkas" class="lg:hidden bg-light-surface border-b border-light-outline-variant px-4 py-2 flex items-center gap-2 overflow-x-auto">
            @foreach($adminMenu as $item)
                <a href="{{ $item['route'] }}"
                   class="px-3 py-1.5 rounded-full font-label text-label-md whitespace-nowrap {{ $item['active'] ? 'bg-light-primary-container text-light-on-primary-container' : 'bg-light-surface-container-low text-light-on-surface-variant' }}">
                    {{ $item['label'] }}
                </a>
            @endforeach
            <form action="{{ route('logout') }}" method="POST" class="shrink-0">
                @csrf
                <button type="submit" class="px-3 py-1.5 rounded-full font-label text-label-md whitespace-nowrap bg-light-error-container text-light-on-error-container">Keluar</button>
            </form>
        </nav>

        <main class="p-4 sm:p-8 flex flex-col gap-6 w-full max-w-6xl">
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
    </div>

    @stack('scripts')

    <script>
        (function () {
            var btn = document.getElementById('sidebar-toggle');
            var sidebar = document.getElementById('admin-sidebar');
            var labels = document.querySelectorAll('.sidebar-label');

            if (!btn || !sidebar) {
                return;
            }

            var collapsed = false;

            btn.addEventListener('click', function () {
                collapsed = !collapsed;

                sidebar.classList.toggle('w-64', !collapsed);
                sidebar.classList.toggle('w-20', collapsed);

                Array.prototype.forEach.call(labels, function (el) {
                    el.hidden = collapsed;
                });
            });
        })();
    </script>

</body>
</html>

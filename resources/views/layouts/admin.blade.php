<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Dashboard' }} - Katalog Lokal Administrasi</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        maroon: {
                            DEFAULT: '#7B1F2B',
                            dark: '#5D1720',
                            light: '#972937',
                            soft: '#FAF1F2'
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-gray-100 text-gray-800 min-h-screen flex flex-col">
    <!-- Top Header Bar -->
    <header class="bg-[#7B1F2B] text-white px-6 py-3 flex items-center justify-between shadow">
        <div class="flex items-center space-x-3">
            <span class="font-bold tracking-wide uppercase text-sm sm:text-base">
                KATALOG LOKAL <span class="opacity-60 font-normal">/</span> {{ Auth::user() && Auth::user()->isSuperAdmin() ? 'SUPER ADMIN' : 'DASHBOARD OPERATOR' }}
            </span>
        </div>
        <div class="flex items-center space-x-4 text-sm">
            <span class="text-red-100 font-medium">{{ Auth::user()->name ?? 'Akun Pengelola' }}</span>
        </div>
    </header>

    <div class="flex flex-1">
        <!-- Sidebar Kiri -->
        <aside class="w-64 bg-[#FAF1F2] border-r border-red-100 py-6 px-4 flex flex-col justify-between shrink-0">
            <nav class="space-y-1">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center px-4 py-2.5 rounded-lg text-sm font-semibold {{ request()->routeIs('admin.dashboard') ? 'bg-[#7B1F2B] text-white' : 'text-[#7B1F2B] hover:bg-red-50' }}">
                    Dashboard
                </a>
                <a href="{{ route('admin.products.index') }}" class="flex items-center px-4 py-2.5 rounded-lg text-sm font-semibold {{ request()->routeIs('admin.products.*') ? 'bg-[#7B1F2B] text-white' : 'text-gray-700 hover:text-[#7B1F2B] hover:bg-red-50' }}">
                    Kelola Produk
                </a>
                @if(Auth::user() && Auth::user()->isSuperAdmin())
                    <a href="{{ route('admin.operators.index') }}" class="flex items-center px-4 py-2.5 rounded-lg text-sm font-semibold {{ request()->routeIs('admin.operators.*') ? 'bg-[#7B1F2B] text-white' : 'text-gray-700 hover:text-[#7B1F2B] hover:bg-red-50' }}">
                        Kelola Operator
                    </a>
                    <a href="{{ route('admin.business-groups.index') }}" class="flex items-center px-4 py-2.5 rounded-lg text-sm font-semibold {{ request()->routeIs('admin.business-groups.*') ? 'bg-[#7B1F2B] text-white' : 'text-gray-700 hover:text-[#7B1F2B] hover:bg-red-50' }}">
                        Kelompok Usaha
                    </a>
                    <a href="{{ route('admin.categories.index') }}" class="flex items-center px-4 py-2.5 rounded-lg text-sm font-semibold {{ request()->routeIs('admin.categories.*') ? 'bg-[#7B1F2B] text-white' : 'text-gray-700 hover:text-[#7B1F2B] hover:bg-red-50' }}">
                        Kategori
                    </a>
                    <a href="{{ route('admin.backup.download') }}" class="flex items-center px-4 py-2.5 rounded-lg text-sm font-semibold {{ request()->routeIs('admin.backup.*') ? 'bg-[#7B1F2B] text-white' : 'text-gray-700 hover:text-[#7B1F2B] hover:bg-red-50' }}">
                        Backup Data
                    </a>
                @endif
            </nav>

            <div class="pt-4 border-t border-red-200">
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full text-left px-4 py-2 text-sm font-semibold text-gray-600 hover:text-[#7B1F2B] hover:bg-red-50 rounded-lg transition">
                        Keluar
                    </button>
                </form>
            </div>
        </aside>

        <!-- Area Konten Utama -->
        <main class="flex-1 p-8 bg-white overflow-y-auto">
            @if(session('success'))
                <div class="mb-6 p-4 bg-green-50 border-l-4 border-green-600 text-green-800 rounded text-sm">
                    {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="mb-6 p-4 bg-red-50 border-l-4 border-[#7B1F2B] text-[#7B1F2B] rounded text-sm">
                    {{ session('error') }}
                </div>
            @endif

            @yield('content')
        </main>
    </div>
    @stack('scripts')
</body>
</html>

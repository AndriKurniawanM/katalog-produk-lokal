<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Katalog Lokal' }} - Direktori Produk UMKM</title>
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
                            bg: '#FCF8F8'
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-gray-50 text-gray-800 flex flex-col min-h-screen">
    <!-- Header Publik -->
    <header class="bg-[#7B1F2B] text-white shadow-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <a href="{{ url('/') }}" class="text-xl font-bold tracking-wider uppercase hover:opacity-90 transition">
                    KATALOG LOKAL
                </a>
            </div>
            <nav class="flex items-center space-x-6 text-sm font-medium">
                <a href="{{ url('/') }}" class="hover:text-red-200 transition">Beranda</a>
                <a href="{{ route('catalog.index') }}" class="hover:text-red-200 transition">Produk</a>
                <a href="{{ url('/tentang') }}" class="hover:text-red-200 transition">Tentang</a>
                @auth
                    <a href="{{ route('admin.dashboard') }}" class="bg-white/10 px-3 py-1.5 rounded hover:bg-white/20 transition">Panel Admin</a>
                @else
                    <a href="{{ route('login') }}" class="bg-white/10 px-3 py-1.5 rounded hover:bg-white/20 transition">Login Admin</a>
                @endauth
            </nav>
        </div>
    </header>

    <!-- Konten Utama -->
    <main class="flex-grow max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-8">
        @if(session('success'))
            <div class="mb-6 p-4 bg-green-50 border-l-4 border-green-600 text-green-800 rounded">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="mb-6 p-4 bg-red-50 border-l-4 border-[#7B1F2B] text-[#7B1F2B] rounded">
                {{ session('error') }}
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-gray-200 py-6 text-center text-sm text-gray-500">
        <p>&copy; {{ date('Y') }} Katalog Lokal. Seluruh hak cipta dilindungi.</p>
    </footer>
</body>
</html>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Pengelola - Katalog Lokal Administrasi</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 text-gray-800 min-h-screen flex flex-col">

    <!-- Header Tipis (Marun) -->
    <header class="bg-[#7B1F2B] text-white px-6 py-3 shadow">
        <div class="max-w-6xl mx-auto">
            <span class="font-bold tracking-wide uppercase text-sm sm:text-base">
                KATALOG LOKAL <span class="opacity-60 font-normal">&mdash;</span> ADMINISTRASI
            </span>
        </div>
    </header>

    <!-- Area Form Login -->
    <main class="flex-1 flex items-center justify-center px-4 py-10">
        <div class="w-full max-w-md">
            <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-8">

                <div class="mb-6">
                    <h1 class="text-2xl font-bold text-gray-900">Login Pengelola</h1>
                    <p class="text-sm text-gray-500 mt-1">Masuk untuk mengelola katalog produk</p>
                </div>

                <!-- Pesan Error Validasi / Kredensial Salah -->
                @if ($errors->any())
                    <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3">
                        <ul class="text-xs text-red-600 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>Password atau Email Anda Salah</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}" class="space-y-4">
                    @csrf

                    <!-- Email -->
                    <div>
                        <label for="email" class="block text-xs font-bold text-gray-700 mb-1">Email</label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            autocomplete="username"
                            placeholder="nama@kataloglokal.id"
                            class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-[#7B1F2B] focus:outline-none @error('email') border-red-500 @else border-gray-300 @enderror"
                        >
                    </div>

                    <!-- Password -->
                    <div>
                        <label for="password" class="block text-xs font-bold text-gray-700 mb-1">Password</label>
                        <input
                            id="password"
                            type="password"
                            name="password"
                            required
                            autocomplete="current-password"
                            placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;"
                            class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-[#7B1F2B] focus:outline-none @error('password') border-red-500 @else border-gray-300 @enderror"
                        >
                    </div>

                    <!-- Remember Me -->
                    <div class="flex items-center">
                        <input
                            id="remember_me"
                            type="checkbox"
                            name="remember"
                            class="rounded border-gray-300 text-[#7B1F2B] focus:ring-[#7B1F2B] w-4 h-4"
                        >
                        <label for="remember_me" class="ml-2 text-xs text-gray-600">Ingat saya</label>
                    </div>

                    <!-- Tombol Login Full-Width -->
                    <button
                        type="submit"
                        class="w-full py-2.5 bg-[#7B1F2B] hover:bg-[#5D1720] text-white text-sm font-semibold rounded-lg shadow transition"
                    >
                        Login
                    </button>
                </form>

                <p class="text-[11px] text-gray-400 text-center mt-6 leading-relaxed">
                    Akses hanya untuk operator lokal dan Super Admin.
                </p>
            </div>

            <p class="text-center mt-6">
                <a href="{{ route('catalog.index') }}" class="text-xs font-semibold text-[#7B1F2B] hover:underline">&larr; Kembali ke Katalog Publik</a>
            </p>
        </div>
    </main>
</body>
</html>

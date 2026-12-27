<!DOCTYPE html>
<html lang="id">
<head>
    <title>Lupa Password - Katalog Lokal Administrasi</title>
    @include('layouts.partials.design-head')
</head>
<body class="bg-light-surface-container-low text-light-on-background font-body min-h-screen flex flex-col items-center justify-center p-4 sm:p-6">

    <main class="w-full max-w-md flex flex-col gap-6">
        <!-- Brand Header -->
        <div class="flex flex-col items-center text-center gap-3">
            <span class="w-12 h-12 rounded-lg bg-light-primary text-light-on-primary flex items-center justify-center shadow-sm">
                <span class="material-symbols-outlined text-headline-md" aria-hidden="true">storefront</span>
            </span>
            <div class="flex flex-col gap-1">
                <span class="font-label text-label-md text-light-primary">Katalog Digital Produk Lokal</span>
                <h1 class="font-headline text-headline-md text-light-on-surface">Lupa Password</h1>
                <p class="font-body text-body-md text-light-on-surface-variant">Masukkan email akun Anda untuk menerima tautan atur ulang kata sandi</p>
            </div>
        </div>

        <!-- Kartu Lupa Password -->
        <section class="bg-light-surface border border-light-outline-variant rounded-lg p-6 sm:p-8 shadow-sm flex flex-col gap-6">
            @if (session('status'))
                <div id="forgot-password-status-alert" role="status"
                     class="bg-success-container border border-success rounded-md p-4 flex items-start gap-3">
                    <span class="material-symbols-outlined text-on-success-container text-title-lg shrink-0" aria-hidden="true">check_circle</span>
                    <div class="flex flex-col gap-0.5">
                        <p class="font-label text-label-lg text-on-success-container">Tautan Terkirim</p>
                        <p class="font-body text-body-md text-on-success-container">{{ session('status') }}</p>
                    </div>
                </div>
            @endif

            @if ($errors->any())
                <div id="forgot-password-error-alert" role="alert"
                     class="bg-light-error-container border border-light-error rounded-md p-4 flex items-start gap-3">
                    <span class="material-symbols-outlined text-light-on-error-container text-title-lg shrink-0" aria-hidden="true">error</span>
                    <div class="flex flex-col gap-0.5">
                        <p class="font-label text-label-lg text-light-on-error-container">Gagal Mengirim Tautan</p>
                        <div class="font-body text-body-md text-light-on-error-container">
                            @foreach ($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-5">
                @csrf

                <!-- Email -->
                <label for="email" class="flex flex-col gap-1.5">
                    <span class="font-label text-label-md text-light-on-surface">Email</span>
                    <span class="relative flex items-center">
                        <span class="material-symbols-outlined absolute left-3.5 text-light-on-surface-variant text-title-md pointer-events-none" aria-hidden="true">mail</span>
                        <input id="email" type="email" name="email" value="{{ old('email') }}"
                               required autofocus autocomplete="username"
                               placeholder="nama@desa.id"
                               class="w-full rounded-md border bg-light-surface pl-10 pr-4 py-2.5 text-body-md text-light-on-surface placeholder:text-light-on-surface-variant focus:border-light-primary focus:ring-1 focus:ring-light-primary {{ $errors->has('email') ? 'border-red-500' : 'border-light-outline-variant' }}">
                    </span>
                </label>

                <!-- Tombol Kirim Tautan -->
                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 px-5 py-3 rounded-md bg-light-primary text-light-on-primary font-label text-label-lg hover:opacity-95 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-light-primary transition-opacity duration-state-change">
                    <span class="material-symbols-outlined text-title-md" aria-hidden="true">send</span>
                    <span>Kirim Tautan Reset Password</span>
                </button>
            </form>

            <p class="font-body text-body-md text-light-on-surface-variant text-center">
                Tautan atur ulang hanya dikirim ke email yang terdaftar sebagai akun pengelola.
            </p>
        </section>

        <div class="text-center flex flex-col gap-2">
            <a href="{{ route('login') }}"
               class="inline-flex items-center justify-center gap-1.5 font-label text-label-lg text-light-primary hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-light-primary rounded-md">
                <span class="material-symbols-outlined text-title-md" aria-hidden="true">arrow_back</span>
                <span>Kembali ke Halaman Login</span>
            </a>
            <a href="{{ route('catalog.index') }}"
               class="inline-flex items-center justify-center gap-1.5 font-label text-label-lg text-light-on-surface-variant hover:text-light-primary transition-colors duration-state-change">
                <span>Kembali ke Katalog Publik</span>
            </a>
        </div>
    </main>
</body>
</html>

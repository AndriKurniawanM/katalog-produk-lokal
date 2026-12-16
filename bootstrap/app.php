<?php

use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Render (dan platform PaaS lain) meneruskan trafik lewat reverse proxy
        // internal yang mengirim header X-Forwarded-*. Tanpa mempercayai proxy
        // tersebut Laravel mengira skema permintaan selalu http sehingga URL QR
        // Code, tombol WhatsApp, dan tautan Shopee bisa ikut tertulis http.
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'active_user' => EnsureUserIsActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // /health sengaja didaftarkan di luar middleware web. Middleware web
        // memakai sesi berbasis database; saat database mati endpoint akan
        // error 500, padahal kita justru ingin balasan 503 yang terkontrol.
        then: function () {
            \Illuminate\Support\Facades\Route::get('/health', \App\Http\Controllers\HealthController::class);
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Aplikasi ini API-only. Tamu tidak boleh diarahkan ke route login web
        // yang tidak ada; biarkan exception handler mengembalikan 401 JSON.
        $middleware->redirectGuestsTo(fn () => null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, Throwable $e) => $request->is('api/*') || $request->expectsJson()
        );
    })->create();

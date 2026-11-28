<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Rodam antes de tudo: valida o cabeçalho Host (host header poisoning)
        // e remove o X-Powered-By até de respostas de erro abortadas cedo.
        $middleware->prepend([
            \App\Http\Middleware\RemovePoweredBy::class,
            \App\Http\Middleware\AllowedHosts::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();

<?php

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
        $middleware->trustProxies(at: '*');

        // Alias utilisés dans routes/web.php : menu:code et admin
        $middleware->alias([
            'menu'  => \App\Http\Middleware\CheckMenuAccess::class,
            'admin' => \App\Http\Middleware\AdminOnly::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Les appels AJAX des versements et billetages reçoivent les erreurs en JSON
        $exceptions->shouldRenderJsonWhen(function (Request $request, \Throwable $e) {
            return $request->expectsJson()
                || $request->is('finances/versements/*', 'finances/billetages/*');
        });
    })->create();
<?php

use App\Http\Middleware\ApplySystemSettings;
use App\Http\Middleware\Check2FA;
use App\Http\Middleware\PreventBackHistory;
use App\Http\Middleware\RoleMiddleware;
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
        $middleware->web(append: [
            ApplySystemSettings::class,
        ]);

        // Trust all proxy headers to recognize ngrok HTTPS protocol
        $middleware->trustProxies(at: '*');

        // Register custom alias
        $middleware->alias([
            'role' => RoleMiddleware::class,
            '2fa' => Check2FA::class,
            'prevent-back-history' => PreventBackHistory::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();

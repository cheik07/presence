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
        // Faire confiance au proxy Cloudflare Tunnel (et tout reverse-proxy)
        // getenv() est fiable ici — le conteneur n'est pas encore bootstrappé
        // ⚠️ Retirer cette ligne si déployé en production sur un vrai serveur
        $appEnv = getenv('APP_ENV') ?: ($_SERVER['APP_ENV'] ?? 'production');
        if ($appEnv === 'local' || $appEnv === 'testing') {
            $middleware->trustProxies(at: '*');
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

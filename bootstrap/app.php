<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\TrackLastSeen;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    // Autorización de canales de Reverb (ADR-0008): sesión web, con AuthenticateSession (jetstream.auth_session; config() aún no existe aquí) y verified como las rutas autenticadas. Guard `web` y no `sanctum`: AuthenticateSession falla (500) con el guard de Sanctum. GAP-040.
    ->withBroadcasting(__DIR__.'/../routes/channels.php', ['middleware' => ['web', 'auth:web', AuthenticateSession::class, 'verified']])
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            TrackLastSeen::class,
        ]);

        // Detrás de Cloudflare Tunnel el navegador usa https pero llega a la web por http (CAP17-F01-AC03).
        // Sin TRUSTED_PROXIES (desarrollo, tests) no se confía en ningún proxy. El ConfigMap de producción
        // lo fija a '*': la única entrada a la web es cloudflared (NetworkPolicy), nunca una conexión directa.
        // Solo se creen la IP y el esquema: Cloudflare no limpia X-Forwarded-Host/Port/Prefix, y fiarse de ellos
        // permitiría envenenar el host de los enlaces (por ejemplo, el de restablecer la contraseña).
        $middleware->trustProxies(
            at: env('TRUSTED_PROXIES') ?: null,
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO,
        );

        $middleware->alias([
            'admin' => EnsureAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();

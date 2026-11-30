<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Solicitudes de amistad: 20 por minuto y jugador (v0.1/20), para no inundar de notificaciones.
        RateLimiter::for('friend-requests', fn (Request $request) => Limit::perMinute(20)->by($request->user()?->id ?: $request->ip()));
        // Mensajes privados: 20 por minuto y jugador (v0.1/24).
        RateLimiter::for('messages', fn (Request $request) => Limit::perMinute(20)->by($request->user()?->id ?: $request->ip()));
        // Registro de partidas: 30 peticiones por minuto y jugador (v0.1/19).
        RateLimiter::for('match', fn (Request $request) => Limit::perMinute(30)->by($request->user()?->id ?: $request->ip()));
        // Acciones de partida: 120 por minuto y jugador (OT-007).
        RateLimiter::for('match-actions', fn (Request $request) => Limit::perMinute(120)->by($request->user()?->id ?: $request->ip()));
    }
}

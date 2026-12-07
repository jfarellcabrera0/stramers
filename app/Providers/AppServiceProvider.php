<?php

namespace App\Providers;

use App\Policies\InvitationPolicy;
use App\Policies\ProfilePolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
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
        // Búsqueda de perfiles por nick: 60 por minuto y jugador (v0.2/14).
        RateLimiter::for('profiles', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));
        // Visibilidad del perfil público (OQ-016): ProfilePolicy, sin registrarla sobre User.
        Gate::define('view-profile', [ProfilePolicy::class, 'view']);
        // Invitaciones a partidas entre amigos: 10 por minuto y jugador (v0.3/04, GAP-040).
        RateLimiter::for('invitations', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));
        Gate::define('invite-friend', [InvitationPolicy::class, 'invite']);
        // Responder a una invitación: solo el invitado acepta o rechaza y solo quien invitó cancela; para otro, 404.
        Gate::define('respond-invitation', [InvitationPolicy::class, 'respond']);
        Gate::define('cancel-invitation', [InvitationPolicy::class, 'cancel']);
        RateLimiter::for('invitation-responses', fn (Request $request) => Limit::perMinute(30)->by($request->user()?->id ?: $request->ip()));
        // Acciones de partida: 120 por minuto y jugador (OT-007).
        RateLimiter::for('match-actions', fn (Request $request) => Limit::perMinute(120)->by($request->user()?->id ?: $request->ip()));
        // Latidos de presencia (CAP18-F02-AC06): uno cada 15 s por pestaña; 20 por minuto y jugador deja margen para dos pestañas.
        RateLimiter::for('match-heartbeat', fn (Request $request) => Limit::perMinute(20)->by($request->user()?->id ?: $request->ip()));
        // Consulta de respaldo del seq (CAP18-F02-AC08): una cada 10 s son 6 por minuto; 12 dejan margen al volver de segundo plano.
        // Contador propio (no suma al del latido, 15 s). Solo limita las peticiones `?seq=`: abrir la pantalla no pasa por aquí.
        RateLimiter::for('match-poll', fn (Request $request) => $request->query->has('seq')
            ? Limit::perMinute(12)->by($request->user()?->id ?: $request->ip())
            : Limit::none());
    }
}

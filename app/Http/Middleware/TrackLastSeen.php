<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Guarda la última actividad del jugador (v0.6/48), como mucho una vez cada `presence.seen_throttle_seconds`. */
class TrackLastSeen
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $throttle = (int) config('stramers.presence.seen_throttle_seconds');

        if ($user && ($user->last_seen_at === null || $user->last_seen_at->lt(now()->subSeconds($throttle)))) {
            // UPDATE directo: no toca `updated_at` ni dispara eventos del modelo.
            User::whereKey($user->id)->update(['last_seen_at' => now()]);
            $user->last_seen_at = now();
        }

        return $next($request);
    }
}

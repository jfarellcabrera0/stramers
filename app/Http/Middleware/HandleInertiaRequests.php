<?php

namespace App\Http\Middleware;

use App\Services\Invitations;
use App\Services\PackGifts;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return array_merge(parent::share($request), [
            // Aviso de una sola vez (por ejemplo, «Elige un mazo» al redirigir al menú).
            'flash' => fn () => ['warning' => $request->session()->get('warning'), 'status' => $request->session()->get('status')],
            // Notificaciones sin leer del jugador, para el icono del menú (CAP10-F01-AC01).
            'notifications' => fn () => $request->user() ? ['unread' => $request->user()->unreadNotifications()->count()] : null,
            // Invitaciones pendientes recibidas y enviada, para que el aviso salga también al cargar la página (GAP-039).
            'invitations' => fn () => $request->user() ? app(Invitations::class)->pendingFor($request->user()) : null,
            // Saldo de monedas del jugador, siempre leído de la base (CAP04-F02-AC01).
            // Sobres regalados sin abrir: recuento y lista por tipo (v0.6/17).
            'unopenedPacks' => fn () => $request->user() ? app(PackGifts::class)->unopenedFor($request->user()) : null,
            'coins' => fn () => $request->user()?->fresh()?->coins,
        ]);
    }
}

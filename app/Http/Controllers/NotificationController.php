<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class NotificationController extends Controller
{
    /** Máximo de notificaciones que muestra el panel. */
    private const LIMIT = 50;

    /**
     * Panel de notificaciones: las más recientes primero, y al abrirlo todas pasan a leídas.
     * La respuesta describe el estado de antes de leerlas, para poder resaltar las nuevas.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $unread = $user->unreadNotifications()->count();

        // Consulta periódica del contador: no devuelve la lista y no marca nada como leído.
        if ($request->boolean('count')) {
            return response()->json(['unread' => $unread]);
        }

        $items = $user->notifications()->reorder('created_at', 'desc')->limit(self::LIMIT)->get()
            ->map(fn ($n) => [
                'id' => $n->id,
                'kind' => $n->data['kind'] ?? null,
                'text' => $n->data['text'] ?? '',
                'url' => $n->data['url'] ?? null,
                'read_at' => $n->read_at?->toIso8601String(),
                'created_at' => $n->created_at->toIso8601String(),
            ])->values();

        $user->unreadNotifications()->update(['read_at' => now()]);

        return response()->json(['unread' => $unread, 'items' => $items]);
    }

    /** Borra una notificación propia; la de otro jugador (o inexistente) da 404. */
    public function destroy(Request $request, string $id): Response
    {
        $request->user()->notifications()->whereKey($id)->firstOrFail()->delete();

        return response()->noContent();
    }
}

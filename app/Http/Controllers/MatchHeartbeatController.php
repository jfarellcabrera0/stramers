<?php

namespace App\Http\Controllers;

use App\Enums\MatchStatus;
use App\Models\GameMatch;
use App\Services\MatchPresence;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Latido del navegador en una partida entre amigos (CAP18-F02-AC06, GAP-056). Solo lo envía un jugador de esa partida (404 a
 * cualquier otro y a las partidas contra la IA); el canal sale del servidor, nunca de la petición, y la respuesta no lleva nada
 * de la partida ni del rival: solo si sigue en curso y si el jugador acaba de volver.
 */
class MatchHeartbeatController extends Controller
{
    public function __invoke(Request $request, GameMatch $match, MatchPresence $presence): JsonResponse
    {
        Gate::forUser($request->user())->authorize('play', $match);
        abort_unless($match->isFriend(), 404);

        $active = $match->status === MatchStatus::Started;
        $returned = $active && $presence->seen($match, $match->channelOf($request->user()));

        return response()->json(['active' => $active, 'returned' => $returned]);
    }
}

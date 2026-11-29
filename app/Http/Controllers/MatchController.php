<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMatchRequest;
use App\Models\Card;
use App\Models\GameMatch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * La partida se juega en el navegador (ADR-0002): el servidor solo entrega el catálogo, el mazo y la semilla.
 */
class MatchController extends Controller
{
    public function play(Request $request): Response|RedirectResponse
    {
        // El mazo sale siempre del mazo seleccionado del jugador de la sesión, nunca de la petición.
        $deck = $request->user()->selectedDeck;

        if (! $deck) {
            return redirect()->route('menu')->with('warning', 'Elige un mazo');
        }

        return Inertia::render('Match/Play', [
            // El catálogo completo, con invocaciones: el motor lo necesita para invocar y para el mazo de la IA.
            'cards' => Card::orderBy('id')->get()->map(fn (Card $card) => $card->toCatalogArray())->values(),
            // Las 20 cartas del mazo seleccionado (slugs); el motor las baraja con la semilla.
            'deck' => $deck->cards()->orderBy('cards.id')->pluck('slug')->values(),
            'seed' => random_int(1, 2 ** 31 - 1),
            // Mazo usado, para el historial de la partida.
            'deckId' => $deck->id,
        ]);
    }

    /**
     * Registra una partida terminada. El resultado lo envía el cliente y no se valida (ADR-0002).
     * El mazo debe ser del jugador de la sesión; si no, 404.
     */
    public function store(StoreMatchRequest $request): JsonResponse
    {
        $user = $request->user();
        $deck = $user->decks()->findOrFail($request->validated('deck_id'));

        // Reenviar la misma partida no la duplica.
        $existing = $user->matches()->where('seed', $request->validated('seed'))->first();
        if ($existing) {
            return response()->json(['id' => $existing->id]);
        }

        $match = new GameMatch($request->safe()->only(['result', 'turns', 'seed']));
        $match->user_id = $user->id;
        $match->deck_id = $deck->id;
        $match->save();

        return response()->json(['id' => $match->id], 201);
    }
}

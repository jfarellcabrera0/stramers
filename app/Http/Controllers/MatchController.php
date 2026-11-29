<?php

namespace App\Http\Controllers;

use App\Models\Card;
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
        ]);
    }
}

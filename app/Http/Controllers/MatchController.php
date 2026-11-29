<?php

namespace App\Http\Controllers;

use App\Models\Card;
use Inertia\Inertia;
use Inertia\Response;

/**
 * La partida se juega en el navegador (ADR-0002): el servidor solo entrega el catálogo, el mazo y la semilla.
 */
class MatchController extends Controller
{
    public function play(): Response
    {
        return Inertia::render('Match/Play', [
            // El catálogo completo, con invocaciones: el motor lo necesita para invocar y para el mazo de la IA.
            'cards' => Card::orderBy('id')->get()->map(fn (Card $card) => $card->toCatalogArray())->values(),
            // Mazo del jugador (slugs). Hasta v0.1/17 los dos mazos son aleatorios, como en el prototipo.
            'deck' => null,
            'seed' => random_int(1, 2 ** 31 - 1),
        ]);
    }
}

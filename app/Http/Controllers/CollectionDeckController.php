<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Services\DeckCardAdder;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CollectionDeckController extends Controller
{
    /** AÑADIR AL MAZO de la ficha: siempre al mazo seleccionado del jugador de la sesión. */
    public function store(Request $request, Card $card, DeckCardAdder $adder): RedirectResponse
    {
        $deck = $request->user()->selectedDeck;
        if (! $deck) {
            return back()->withErrors(['deck' => 'No tienes un mazo seleccionado.']);
        }

        try {
            $adder->add($request->user(), $deck, $card);
        } catch (DomainException $e) {
            return back()->withErrors(['deck' => $e->getMessage()]);
        }

        return back();
    }
}

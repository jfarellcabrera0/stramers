<?php

namespace App\Services;

use App\Models\Deck;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Crea mazos. Las reglas de construcción (20 cartas distintas de la colección, sin invocaciones)
 * las valida DeckRequest; aquí solo se guarda, de forma atómica, para el jugador recibido.
 */
class DeckBuilder
{
    /** @param  array<int, int>  $cardIds */
    public function create(User $user, string $name, array $cardIds): Deck
    {
        return DB::transaction(function () use ($user, $name, $cardIds) {
            $deck = $user->decks()->create(['name' => $name]);
            $deck->cards()->attach($cardIds);

            return $deck;
        });
    }
}

<?php

namespace App\Services;

use App\Models\Deck;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Crea mazos. Las reglas de construcción (20 cartas de la colección, con hasta 2 copias (1 si es legendaria), sin invocaciones)
 * las valida DeckRequest; aquí solo se guarda, de forma atómica, para el jugador recibido.
 */
class DeckBuilder
{
    /** @param  array<int, int>  $cardIds */
    public function create(User $user, string $name, array $cardIds): Deck
    {
        return DB::transaction(function () use ($user, $name, $cardIds) {
            $deck = $user->decks()->create(['name' => $name]);
            $deck->cards()->attach($this->copies($cardIds));

            return $deck;
        });
    }

    /**
     * Cambia el nombre y las cartas de un mazo, de forma atómica: si algo falla, el mazo queda como estaba.
     *
     * @param  array<int, int>  $cardIds
     */
    public function update(Deck $deck, string $name, array $cardIds): Deck
    {
        return DB::transaction(function () use ($deck, $name, $cardIds) {
            $deck->update(['name' => $name]);
            $deck->cards()->sync($this->copies($cardIds));

            return $deck;
        });
    }

    /**
     * Ids con repeticiones -> [id => ['copies' => n]] para el pivote.
     *
     * @param  array<int, int>  $cardIds
     * @return array<int, array{copies: int}>
     */
    private function copies(array $cardIds): array
    {
        return array_map(fn (int $n) => ['copies' => $n], array_count_values($cardIds));
    }
}

<?php

namespace App\Services;

use App\Models\Deck;
use App\Models\User;
use InvalidArgumentException;

/**
 * Elige el mazo seleccionado de un jugador: el único con el que entra en partida (CAP06-F03-AC01).
 * Solo se puede seleccionar un mazo propio.
 */
class DeckSelector
{
    public function select(User $user, Deck $deck): void
    {
        if ($deck->user_id !== $user->id) {
            throw new InvalidArgumentException('Solo se puede seleccionar un mazo propio.');
        }

        // selected_deck_id no es asignable en masa: solo se escribe aquí.
        $user->forceFill(['selected_deck_id' => $deck->id])->save();
    }
}

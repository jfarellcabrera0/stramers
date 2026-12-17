<?php

namespace App\Services;

use App\Models\Card;
use App\Models\Deck;
use App\Models\User;
use DomainException;

/**
 * Añade una carta al mazo seleccionado desde la ficha de la colección (CAP23, GAP-095).
 * Respeta las reglas de mazo vigentes: cartas de la colección del jugador, sin invocaciones,
 * sin repetir y hasta Deck::SIZE.
 */
class DeckCardAdder
{
    public function add(User $user, Deck $deck, Card $card): void
    {
        if ($deck->user_id !== $user->id) {
            throw new DomainException('Solo se puede cambiar un mazo propio.');
        }
        if ($card->is_token || ! $user->cards()->whereKey($card->id)->exists()) {
            throw new DomainException('Solo puedes añadir cartas que tienes.');
        }
        if ($deck->cards()->whereKey($card->id)->exists()) {
            throw new DomainException('Esa carta ya está en el mazo.');
        }
        if ($deck->cards()->count() >= Deck::SIZE) {
            throw new DomainException('El mazo ya tiene '.Deck::SIZE.' cartas.');
        }

        $deck->cards()->attach($card->id);
    }
}

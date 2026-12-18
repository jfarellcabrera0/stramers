<?php

namespace App\Services;

use App\Models\Card;
use App\Models\Deck;
use App\Models\User;
use DomainException;

/**
 * Añade una copia de una carta al mazo seleccionado desde la ficha de la colección (CAP23, GAP-095).
 * Respeta las reglas de mazo vigentes: cartas de la colección del jugador, sin invocaciones, hasta las
 * copias que tiene y el máximo por rareza (`stramers.max_copies`, v0.6/43), y hasta Deck::SIZE cartas.
 */
class DeckCardAdder
{
    public function add(User $user, Deck $deck, Card $card): void
    {
        if ($deck->user_id !== $user->id) {
            throw new DomainException('Solo se puede cambiar un mazo propio.');
        }
        $owned = $card->is_token ? null : $user->cards()->whereKey($card->id)->first();
        if (! $owned) {
            throw new DomainException('Solo puedes añadir cartas que tienes.');
        }
        $inDeck = $deck->cards()->whereKey($card->id)->first();
        $current = (int) ($inDeck?->pivot->copies ?? 0);
        $limit = min(max(1, (int) $owned->pivot->copies), Card::maxCopies($card->rarity));
        if ($current >= $limit) {
            throw new DomainException($limit === 1 ? 'Esa carta ya está en el mazo.' : "Ya llevas {$limit} copias de esa carta en el mazo.");
        }
        if ((int) $deck->cards()->sum('card_deck.copies') >= Deck::SIZE) {
            throw new DomainException('El mazo ya tiene '.Deck::SIZE.' cartas.');
        }

        if ($inDeck) {
            $deck->cards()->updateExistingPivot($card->id, ['copies' => $current + 1]);
        } else {
            $deck->cards()->attach($card->id, ['copies' => 1]);
        }
    }
}

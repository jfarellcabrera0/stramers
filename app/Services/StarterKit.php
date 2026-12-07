<?php

namespace App\Services;

use App\Models\Card;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Kit inicial: las cartas que recibe un jugador al registrarse y un mazo de inicio ya montado con ellas y seleccionado (OQ-003, opción C).
 * Las cartas salen de config('stramers.starter_kit'), por slug.
 */
class StarterKit
{
    public const DECK_NAME = 'Mazo inicial';

    public function __construct(
        private readonly DeckBuilder $decks,
        private readonly DeckSelector $selector,
    ) {}

    /**
     * Entrega el kit. Es idempotente: no repite las cartas que el jugador ya tiene ni el mazo de inicio.
     *
     * @throws RuntimeException si algún slug del kit no está en el catálogo (catálogo sin sembrar).
     */
    public function grant(User $user): void
    {
        $ids = $this->catalogIds();

        DB::transaction(function () use ($user, $ids) {
            $user->cards()->syncWithoutDetaching($ids->all());

            // OQ-003 (opción C): además de las cartas, un mazo de inicio ya montado. Una sola vez.
            if (! $user->decks()->exists()) {
                $deck = $this->decks->create($user, self::DECK_NAME, $ids->all());
                $this->selector->select($user, $deck);
            }
        });
    }

    /**
     * Ids de las cartas del kit en el catálogo. Comprobación compartida con el reinicio (v0.4/11), también en su simulacro.
     *
     * @return Collection<int, int>
     *
     * @throws RuntimeException si algún slug del kit no está en el catálogo (catálogo sin sembrar).
     */
    public function catalogIds(): Collection
    {
        $slugs = config('stramers.starter_kit');
        $ids = Card::whereIn('slug', $slugs)->where('is_token', false)->pluck('id');

        if ($ids->count() !== count($slugs)) {
            throw new RuntimeException('El catálogo no contiene todas las cartas del kit inicial. ¿Se ha ejecutado la siembra?');
        }

        return $ids;
    }
}

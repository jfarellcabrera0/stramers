<?php

namespace App\Services;

use App\Models\Card;
use App\Models\User;
use RuntimeException;

/**
 * Kit inicial: las cartas que recibe un jugador al registrarse para poder montar un mazo de 20 (OQ-003).
 * Las cartas salen de config('stramers.starter_kit'), por slug.
 */
class StarterKit
{
    /**
     * Entrega el kit. Es idempotente: no repite las cartas que el jugador ya tiene.
     *
     * @throws RuntimeException si algún slug del kit no está en el catálogo (catálogo sin sembrar).
     */
    public function grant(User $user): void
    {
        $slugs = config('stramers.starter_kit');
        $ids = Card::whereIn('slug', $slugs)->where('is_token', false)->pluck('id');

        if ($ids->count() !== count($slugs)) {
            throw new RuntimeException('El catálogo no contiene todas las cartas del kit inicial. ¿Se ha ejecutado la siembra?');
        }

        $user->cards()->syncWithoutDetaching($ids->all());
    }
}

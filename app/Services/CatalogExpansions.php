<?php

namespace App\Services;

use App\Models\Card;

/**
 * Expansiones que existen de verdad (v0.6/55). El catálogo aún no distingue expansiones: todas sus cartas son de la base, «directo».
 * Las demás solo existen como datos de presentación en el cliente y no se anuncian como disponibles.
 */
class CatalogExpansions
{
    public const BASE = 'directo';

    /** @return list<string> */
    public function ids(): array
    {
        return Card::query()->exists() ? [self::BASE] : [];
    }
}

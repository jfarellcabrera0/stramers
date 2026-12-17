<?php

namespace App\Services;

use App\Models\Card;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Cartas favoritas del perfil (v0.6/33, GAP-095): hasta 3 de las que el jugador tiene, en el orden elegido. */
class FavoriteCards
{
    public const MAX = 3;

    /** @return list<array<string, mixed>> cartas en el formato de catálogo, por posición */
    public function for(User $user): array
    {
        return Card::query()
            ->join('favorite_cards', 'favorite_cards.card_id', '=', 'cards.id')
            ->where('favorite_cards.user_id', $user->getKey())
            ->orderBy('favorite_cards.position')
            ->select('cards.*')->get()
            ->map(fn (Card $c) => $c->toCatalogArray())->all();
    }

    /**
     * Sustituye las favoritas. Ignora las que el jugador no tiene y las repetidas; se queda con las 3 primeras.
     *
     * @param  list<string>  $slugs
     */
    public function replace(User $user, array $slugs): void
    {
        $owned = $user->cards()->where('cards.is_token', false)->whereIn('cards.slug', $slugs)->pluck('cards.id', 'cards.slug');
        $ids = collect($slugs)->unique()->filter(fn ($s) => $owned->has($s))->map(fn ($s) => $owned[$s])->take(self::MAX)->values();

        DB::transaction(function () use ($user, $ids) {
            DB::table('favorite_cards')->where('user_id', $user->getKey())->delete();
            DB::table('favorite_cards')->insert($ids->map(fn ($id, $i) => [
                'user_id' => $user->getKey(), 'card_id' => $id, 'position' => $i + 1, 'created_at' => now(), 'updated_at' => now(),
            ])->all());
        });
    }
}

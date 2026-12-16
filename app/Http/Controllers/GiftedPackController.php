<?php

namespace App\Http\Controllers;

use App\Exceptions\EmptyPool;
use App\Services\GiftedPackOpener;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GiftedPackController extends Controller
{
    /** Abre un sobre regalado sin cobrar. El jugador sale de la sesión. */
    public function open(Request $request, int $pack, GiftedPackOpener $opener): JsonResponse
    {
        $user = $request->user();

        try {
            $drawn = $opener->open($user, $pack);
        } catch (EmptyPool) {
            return response()->json(['error' => 'empty_pool'], 503);
        }

        return response()->json([
            'cards' => array_map(fn (array $item) => [
                'slug' => $item['card']->slug,
                'name' => $item['card']->name,
                'rarity' => $item['card']->rarity,
                'isNew' => $item['isNew'],
                'coins' => $item['coins'],
                'card' => $item['card']->toCatalogArray(),
            ], $drawn),
            'balance' => $user->fresh()->coins,
        ]);
    }
}

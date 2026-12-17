<?php

namespace App\Http\Controllers;

use App\Enums\PackType;
use App\Exceptions\EmptyPool;
use App\Exceptions\InsufficientCoins;
use App\Services\Cosmetics;
use App\Services\PackOpener;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ShopController extends Controller
{
    public function index(Request $request, Cosmetics $cosmetics): Response
    {
        $coins = $request->user()->fresh()->coins;

        return Inertia::render('Shop/Index', [
            'cosmetics' => $cosmetics->catalog($request->user()->fresh()),
            'packs' => collect(PackType::cases())->map(fn (PackType $pack) => [
                'type' => $pack->value,
                'name' => $pack->label(),
                'price' => $pack->price(),
                'rarities' => $pack->rarities(),
                // Monedas que le faltan al jugador para comprar este sobre (0 si le alcanza).
                'missing' => max(0, $pack->price() - $coins),
            ])->values(),
        ]);
    }

    /**
     * Compra y abre un sobre. No lee nada de la petición: el tipo sale de la ruta y el jugador, de la sesión.
     */
    public function open(Request $request, string $type, PackOpener $opener): JsonResponse
    {
        $pack = PackType::tryFrom($type) ?? abort(404);
        $user = $request->user();

        try {
            $drawn = $opener->open($user, $pack);
        } catch (InsufficientCoins) {
            return response()->json(['error' => 'insufficient_coins'], 422);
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
            'balance' => $user->coins,
        ]);
    }
}

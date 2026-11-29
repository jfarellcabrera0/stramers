<?php

namespace App\Http\Controllers;

use App\Enums\PackType;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ShopController extends Controller
{
    public function index(Request $request): Response
    {
        $coins = $request->user()->fresh()->coins;

        return Inertia::render('Shop/Index', [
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
}

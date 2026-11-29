<?php

namespace App\Http\Controllers;

use App\Models\Card;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CollectionController extends Controller
{
    public function index(Request $request): Response
    {
        $ownedIds = $request->user()->cards()->pluck('cards.id')->flip();

        $cards = Card::catalog()->get()->map(fn (Card $card) => [
            ...$card->toCatalogArray(),
            'owned' => $ownedIds->has($card->id),
        ]);

        return Inertia::render('Collection/Index', [
            'cards' => $cards,
            'owned' => $cards->where('owned', true)->count(),
            'total' => $cards->count(),
        ]);
    }
}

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
        $ownedIds = $request->user()->cards()->pluck('card_user.copies', 'cards.id');

        $cards = Card::catalog()->get()->map(fn (Card $card) => [
            ...$card->toCatalogArray(),
            'owned' => $ownedIds->has($card->id),
            'copies' => (int) $ownedIds->get($card->id, 0),
            'max_copies' => Card::maxCopies($card->rarity),
        ]);

        return Inertia::render('Collection/Index', [
            'cards' => $cards,
            'owned' => $cards->where('owned', true)->count(),
            'total' => $cards->count(),
            'deck' => $this->selectedDeck($request),
        ]);
    }

    /** @return array{id: int, name: string, slugs: array<int, string>}|null */
    private function selectedDeck(Request $request): ?array
    {
        $deck = $request->user()->selectedDeck;

        return $deck ? [
            'id' => $deck->id,
            'name' => $deck->name,
            'slugs' => $deck->cards()->pluck('cards.slug')->all(),
        ] : null;
    }
}

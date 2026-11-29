<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeckRequest;
use App\Models\Card;
use App\Services\DeckBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DeckController extends Controller
{
    public function index(Request $request): Response
    {
        $decks = $request->user()->decks()->withCount('cards')->orderBy('id')->get()
            ->map(fn ($deck) => ['id' => $deck->id, 'name' => $deck->name, 'cards_count' => $deck->cards_count]);

        return Inertia::render('Decks/Index', ['decks' => $decks]);
    }

    public function create(Request $request): Response
    {
        // Solo la colección del jugador y sin invocaciones: son las únicas cartas que puede elegir.
        $cards = $request->user()->cards()->catalog()->get()
            ->map(fn (Card $card) => ['id' => $card->id, ...$card->toCatalogArray()]);

        return Inertia::render('Decks/Builder', ['cards' => $cards]);
    }

    public function store(DeckRequest $request, DeckBuilder $builder): RedirectResponse
    {
        $builder->create($request->user(), $request->validated('name'), $request->cardIds());

        return redirect()->route('decks.index');
    }
}

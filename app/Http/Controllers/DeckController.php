<?php

namespace App\Http\Controllers;

use App\Events\DeckCreated;
use App\Http\Requests\DeckRequest;
use App\Models\Card;
use App\Models\Deck;
use App\Services\DeckBuilder;
use App\Services\DeckSelector;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DeckController extends Controller
{
    public function index(Request $request): Response
    {
        // Con el experimento apagado, los escenarios nuevos se juegan como memes sin efecto: el mazo avisa (CAP19-F02-AC03).
        $stageOff = ! config('stramers.experiments.stage');
        $decks = $request->user()->decks()->withCount('cards')
            ->withExists(['cards as has_stage' => fn ($query) => $query->stageOnly()])
            ->orderBy('id')->get()
            ->map(fn ($deck) => [
                'id' => $deck->id,
                'name' => $deck->name,
                'cards_count' => $deck->cards_count,
                'stage_warning' => $stageOff && (bool) $deck->has_stage,
            ]);

        return Inertia::render('Decks/Index', [
            'decks' => $decks,
            'selectedDeck' => $request->user()->selected_deck_id,
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Decks/Builder', ['cards' => $this->collection($request)]);
    }

    public function edit(Request $request, Deck $deck): Response
    {
        Gate::forUser($request->user())->authorize('view', $deck);

        return Inertia::render('Decks/Builder', [
            'cards' => $this->collection($request),
            'deck' => [
                'id' => $deck->id,
                'name' => $deck->name,
                'cards' => $deck->cards()->pluck('cards.id')->all(),
            ],
        ]);
    }

    public function store(DeckRequest $request, DeckBuilder $builder): RedirectResponse
    {
        $builder->create($request->user(), $request->validated('name'), $request->cardIds());
        // Solo el mazo que crea el jugador: el inicial lo crea StarterKit y no pasa por aquí.
        DeckCreated::dispatch($request->user());

        return redirect()->route('decks.index');
    }

    public function update(DeckRequest $request, Deck $deck, DeckBuilder $builder): RedirectResponse
    {
        $builder->update($deck, $request->validated('name'), $request->cardIds());

        return redirect()->route('decks.index');
    }

    public function destroy(Request $request, Deck $deck): RedirectResponse
    {
        Gate::forUser($request->user())->authorize('delete', $deck);

        $deck->delete();

        return redirect()->route('decks.index');
    }

    public function select(Request $request, Deck $deck, DeckSelector $selector): RedirectResponse
    {
        Gate::forUser($request->user())->authorize('update', $deck);

        $selector->select($request->user(), $deck);

        return redirect()->route('decks.index');
    }

    /** Solo la colección del jugador y sin invocaciones: son las únicas cartas que puede elegir. */
    private function collection(Request $request)
    {
        return $request->user()->cards()->catalog()->get()
            ->map(fn (Card $card) => ['id' => $card->id, ...$card->toCatalogArray()]);
    }
}

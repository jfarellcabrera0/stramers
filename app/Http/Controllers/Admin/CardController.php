<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CardRequest;
use App\Models\Card;
use App\Services\CardCreator;
use App\Services\CardUpdater;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CardController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Cards/Index', [
            'cards' => Card::orderBy('name')->get([
                'id', 'slug', 'name', 'category', 'rarity', 'cost', 'atk', 'hp', 'obtainable', 'is_token',
            ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Cards/Form', [
            'categories' => Card::CATEGORIES,
            'rarities' => Card::RARITIES,
        ]);
    }

    public function store(CardRequest $request, CardCreator $creator): RedirectResponse
    {
        $creator->create($request->validated(), $request->file('image'));

        return redirect()->route('admin.cards.index');
    }

    public function edit(Card $card): Response
    {
        return Inertia::render('Admin/Cards/Form', [
            'categories' => Card::CATEGORIES,
            'rarities' => Card::RARITIES,
            'card' => [
                'id' => $card->id,
                'slug' => $card->slug,
                'name' => $card->name,
                'category' => $card->category,
                'rarity' => $card->rarity,
                'cost' => $card->cost,
                'atk' => $card->atk,
                'hp' => $card->hp,
                'text' => $card->text,
                'obtainable' => $card->obtainable,
                'is_token' => $card->is_token,
                'image_url' => $card->image_url,
            ],
        ]);
    }

    public function update(CardRequest $request, Card $card, CardUpdater $updater): RedirectResponse
    {
        $updater->update($card, $request->validated(), $request->file('image'));

        return redirect()->route('admin.cards.index');
    }
}

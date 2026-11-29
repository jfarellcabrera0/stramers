<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CardRequest;
use App\Models\Card;
use App\Services\CardCreator;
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
}

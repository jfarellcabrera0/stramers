<?php

namespace App\Http\Controllers;

use App\Models\Card;
use Inertia\Inertia;
use Inertia\Response;

class CatalogController extends Controller
{
    public function index(): Response
    {
        $cards = Card::query()
            ->where('is_token', false)
            ->orderByRaw("case rarity when 'legendaria' then 0 when 'epica' then 1 when 'rara' then 2 else 3 end")
            ->orderBy('cost')
            ->orderBy('name')
            ->get()
            ->map(fn (Card $card) => [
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
            ]);

        return Inertia::render('Catalog/Index', ['cards' => $cards]);
    }
}

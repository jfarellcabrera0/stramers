<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Card;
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
}

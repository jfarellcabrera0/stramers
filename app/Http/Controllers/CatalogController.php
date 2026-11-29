<?php

namespace App\Http\Controllers;

use App\Models\Card;
use Inertia\Inertia;
use Inertia\Response;

class CatalogController extends Controller
{
    public function index(): Response
    {
        $cards = Card::catalog()->get()->map(fn (Card $card) => $card->toCatalogArray());

        return Inertia::render('Catalog/Index', ['cards' => $cards]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Card;
use Inertia\Inertia;
use Inertia\Response;

class CatalogController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Catalog/Index', [
            'cards' => Card::orderBy('name')->get(['slug', 'name']),
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateFavoriteCardsRequest;
use App\Services\FavoriteCards;
use Illuminate\Http\RedirectResponse;

class FavoriteCardController extends Controller
{
    /** Guarda las favoritas del perfil propio (v0.6/33, GAP-095). */
    public function update(UpdateFavoriteCardsRequest $request, FavoriteCards $favorites): RedirectResponse
    {
        $favorites->replace($request->user(), $request->validated('cards'));

        return back();
    }
}

<?php

namespace App\Http\Controllers;

use App\Exceptions\CosmeticUnavailable;
use App\Exceptions\InsufficientCoins;
use App\Services\Cosmetics;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CosmeticController extends Controller
{
    private const MESSAGES = [
        'owned' => 'Ya tienes este cosmético.',
        'locked' => 'Aún no has llegado al nivel necesario.',
        'not_owned' => 'Primero tienes que comprarlo.',
    ];

    /** Compra un cosmético (v0.6/46). El precio sale de la config y el jugador, de la sesión. */
    public function buy(Request $request, string $slug, Cosmetics $cosmetics): RedirectResponse
    {
        $item = $cosmetics->find($slug) ?? abort(404);

        try {
            $cosmetics->buy($request->user(), $item);
        } catch (InsufficientCoins) {
            return back()->withErrors(['cosmetic' => 'No tienes monedas suficientes.']);
        } catch (CosmeticUnavailable $e) {
            return back()->withErrors(['cosmetic' => self::MESSAGES[$e->reason]]);
        }

        return back();
    }

    public function equip(Request $request, string $slug, Cosmetics $cosmetics): RedirectResponse
    {
        $item = $cosmetics->find($slug) ?? abort(404);

        try {
            $cosmetics->equip($request->user(), $item);
        } catch (CosmeticUnavailable $e) {
            return back()->withErrors(['cosmetic' => self::MESSAGES[$e->reason]]);
        }

        return back();
    }
}

<?php

namespace App\Http\Controllers;

use App\Exceptions\MatchEngineFailed;
use App\Services\MatchLifecycle;
use App\Services\TutorialOffer;
use App\Services\TutorialStarter;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/** Empieza o repite el tutorial (CAP22-F01-AC02) y lo salta (CAP22-F01-AC03). */
class TutorialController extends Controller
{
    public function store(Request $request, TutorialStarter $tutorial, MatchLifecycle $lifecycle, TutorialOffer $offer): RedirectResponse
    {
        // Mismo cerrojo que «Jugar»: una sola partida en curso por jugador (OT-007, GAP-021), también si dos peticiones llegan a la vez.
        try {
            return Cache::lock("match-start:{$request->user()->id}", 10)->block(5, function () use ($request, $tutorial, $lifecycle, $offer) {
                $lifecycle->abandonStale($request->user());
                // Repetir siempre crea una nueva: un tutorial a medias se abandona (CAP22-F01-AC03, GAP-082).
                $offer->abandonCurrent($request->user());
                // Con otra partida en curso se retoma: no se crea otra (GAP-080).
                if ($current = $lifecycle->current($request->user())) {
                    return redirect()->route('match.show', $current);
                }

                try {
                    return redirect()->route('match.show', $tutorial->start($request->user()));
                } catch (MatchEngineFailed $e) {
                    report($e);

                    return redirect()->route('menu')->with('warning', 'No se ha podido crear la partida. Inténtalo de nuevo.');
                }
            });
        } catch (LockTimeoutException) {
            return redirect()->route('menu')->with('warning', 'No se ha podido crear la partida. Inténtalo de nuevo.');
        }
    }

    /** Saltar el tutorial en cualquier momento: abandona la partida de tutorial y lo deja marcado como saltado (CAP22-F01-AC03). */
    public function skip(Request $request, TutorialOffer $offer): RedirectResponse
    {
        // Mismo cerrojo que empezar: no se salta mientras otra petición crea la partida.
        try {
            Cache::lock("match-start:{$request->user()->id}", 10)->block(5, fn () => $offer->skip($request->user()));
        } catch (LockTimeoutException) {
            return redirect()->route('menu')->with('warning', 'No se ha podido saltar el tutorial. Inténtalo de nuevo.');
        }

        return redirect()->route('menu');
    }
}

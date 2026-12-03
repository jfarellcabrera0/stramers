<?php

namespace App\Http\Controllers;

use App\Exceptions\MatchEngineFailed;
use App\Services\MatchLifecycle;
use App\Services\TutorialStarter;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/** Empieza el tutorial (CAP22-F01-AC02). Ofrecerlo, saltarlo y repetirlo son de v0.4/08. */
class TutorialController extends Controller
{
    public function store(Request $request, TutorialStarter $tutorial, MatchLifecycle $lifecycle): RedirectResponse
    {
        // Mismo cerrojo que «Jugar»: una sola partida en curso por jugador (OT-007, GAP-021), también si dos peticiones llegan a la vez.
        try {
            return Cache::lock("match-start:{$request->user()->id}", 10)->block(5, function () use ($request, $tutorial, $lifecycle) {
                $lifecycle->abandonStale($request->user());
                // Con una partida en curso (de cualquier modo) se retoma: no se crea otra (GAP-080).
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
}

<?php

namespace App\Http\Controllers;

use App\Services\Missions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;
use RuntimeException;

class MissionController extends Controller
{
    /** Pantalla «Misiones»: diarias y semanales con su progreso y el botón RECOGER. */
    public function index(Request $request, Missions $missions): Response
    {
        return Inertia::render('Missions/Index', [
            'missions' => $missions->for($request->user()),
            'resets' => $missions->resets(),
        ]);
    }

    /** RECOGER: paga la recompensa de una misión completada, una vez por periodo. El progreso lo decide el servidor. */
    public function claim(Request $request, string $mission, Missions $missions): RedirectResponse
    {
        try {
            $missions->claim($request->user(), $mission);
        } catch (InvalidArgumentException) {
            abort(404);
        } catch (RuntimeException $e) {
            abort(409, $e->getMessage());
        }

        return back();
    }
}

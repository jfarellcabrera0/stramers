<?php

namespace App\Http\Controllers;

use App\Enums\MatchStatus;
use App\Exceptions\MatchEngineFailed;
use App\Http\Requests\MatchActionRequest;
use App\Http\Requests\StartMatchRequest;
use App\Models\Card;
use App\Models\GameMatch;
use App\Services\MatchLifecycle;
use App\Services\MatchPresence;
use App\Services\MatchResponse;
use App\Services\MatchService;
use App\Services\TurnDeadline;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * La partida la dirige el servidor (ADR-0006): el navegador solo recibe el estado visible y envía acciones.
 */
class MatchController extends Controller
{
    /** «Jugar»: retoma la partida en curso o crea una con el mazo seleccionado, nunca uno de la petición. */
    public function store(StartMatchRequest $request, MatchService $matches, MatchLifecycle $lifecycle): RedirectResponse
    {
        // Una sola partida en curso por jugador (OT-007, CAP11-F01-AC10, GAP-019).
        // El cerrojo evita que dos «Jugar» simultáneos creen dos partidas (GAP-021).
        try {
            return Cache::lock("match-start:{$request->user()->id}", 10)->block(5, fn () => $this->startOrResume($request, $matches, $lifecycle));
        } catch (LockTimeoutException) {
            return redirect()->route('menu')->with('warning', 'No se ha podido crear la partida. Inténtalo de nuevo.');
        }
    }

    private function startOrResume(StartMatchRequest $request, MatchService $matches, MatchLifecycle $lifecycle): RedirectResponse
    {
        $lifecycle->abandonStale($request->user());
        if ($current = $lifecycle->current($request->user())) {
            return redirect()->route('match.show', $current);
        }

        $deck = $request->user()->selectedDeck;

        if (! $deck) {
            return redirect()->route('menu')->with('warning', 'Elige un mazo');
        }

        try {
            $match = $matches->start($request->user(), $deck, $request->difficulty());
        } catch (MatchEngineFailed $e) {
            report($e);

            return redirect()->route('menu')->with('warning', 'No se ha podido crear la partida. Inténtalo de nuevo.');
        }

        return redirect()->route('match.show', $match);
    }

    /**
     * Consulta de respaldo (CAP18-F02-AC08, GAP-052): `GET /partidas/{match}?seq=1` responde solo el `seq` actual. Sin vista, mano
     * ni nada del rival, y sin efectos (no cuenta como latido ni limpia ausencias). Solo entre amigos: contra la IA no hace falta.
     */
    private function currentSeq(GameMatch $match): JsonResponse
    {
        abort_unless($match->isFriend(), 404);

        return response()->json(['seq' => $match->seq]);
    }

    public function show(Request $request, GameMatch $match, MatchLifecycle $lifecycle, TurnDeadline $deadlines, MatchPresence $presence): Response|JsonResponse
    {
        Gate::forUser($request->user())->authorize('play', $match);
        if ($request->query->has('seq')) {
            return $this->currentSeq($match);
        }
        $lifecycle->abandonIfStale($match);
        // Cada jugador recibe solo la vista de su canal (CAP18-F02-AC01).
        $channel = $match->channelOf($request->user());
        if ($match->isFriend()) { // abrir la pantalla es señal de vida: quien vuelve retoma la partida (CAP18-F02-AC06)
            $presence->seen($match, $channel);
            $match->refresh();
        }
        $away = $match->isFriend() ? $presence->awayOf($match) : null;
        $last = $match->last_response === null ? null : MatchResponse::forChannel($match->last_response, $channel);
        abort_if($last === null || $match->status === MatchStatus::Abandoned, 404); // v0.1 o abandonada: nada que retomar

        return Inertia::render('Match/Play', [
            'matchId' => $match->id,
            'seq' => $last['seq'],
            'view' => $last['view'],
            'legalActions' => $last['legalActions'],
            // Los eventos solo se animan al empezar; al recargar se retoma desde el estado visible.
            'events' => $last['seq'] === 0 ? $last['events'] : [],
            // Si empezó la IA, su primer turno se reproduce paso a paso desde `initialView` (CAP11-F01-AC16, GAP-066).
            'steps' => $last['seq'] === 0 ? ($last['steps'] ?? []) : [],
            'initialView' => $last['seq'] === 0 ? ($last['initialView'] ?? null) : null,
            'difficulty' => $match->difficulty,
            // Solo el tutorial (CAP22-F01-AC02): cuántos pasos de acción lleva hechos, cuántos hay y si ha terminado.
            'tutorial' => $last['tutorial'] ?? null,
            // Solo al terminar el tutorial por primera vez: el sobre Normal gratis ya abierto por el servidor (CAP22-F01-AC04, GAP-084).
            'tutorialPack' => $last['tutorialPack'] ?? null,
            // Tiempo de turno (CAP18-F02-AC04): ms que quedan según la hora del servidor, y los segundos finales con cuenta atrás.
            'turnEndsIn' => $deadlines->remainingMs($match),
            'countdownSeconds' => (int) config('stramers.turn_countdown_seconds'),
            // Mi canal (0 o 1) y, en una partida entre amigos, el nick del rival: la pantalla los usa para «Tú» y «Rival» (CAP18-F02-AC02).
            'channel' => $channel,
            'friend' => $match->isFriend(),
            'rivalNick' => $match->isFriend() ? ($match->rivalOf($request->user())?->nick ?? GameMatch::DELETED_RIVAL) : null,
            'rivalDeleted' => $match->rivalDeleted($request->user()), // su cuenta se borró (CAP18-F03-AC04): sin enlace y en gris
            // El rival desconectado y los segundos que le quedan para volver (CAP18-F02-AC06): «Esperando a <nick>».
            'rivalAway' => $away !== null && $away['channel'] !== $channel ? ['secondsLeft' => $away['secondsLeft']] : null,
            // Si la partida ya terminó (recarga de la pantalla de fin), lo que ganó con ella.
            'reward' => $last['reward'] ?? null,
            'xp' => $last['xp'] ?? null,
            'levelUp' => $last['levelUp'] ?? null,
            'achievements' => $last['achievements'] ?? [],
            'summary' => $last['summary'] ?? null,
            'progress' => $last['progress'] ?? null,
            // Imagen de cada carta (el catálogo es público); las definiciones llegan dentro de `view`.
            'arts' => Card::whereNotNull('image_path')->get()->mapWithKeys(fn (Card $card) => [$card->slug => $card->image_url])->all(),
        ]);
    }

    public function act(MatchActionRequest $request, GameMatch $match, MatchService $matches, TurnDeadline $deadlines, MatchPresence $presence): JsonResponse
    {
        Gate::forUser($request->user())->authorize('play', $match);

        if ($match->isFriend()) { // actuar prueba que está conectado (CAP18-F02-AC06)
            $presence->seen($match, $match->channelOf($request->user()));
        }

        try {
            [$status, $body] = $matches->act($match, (int) $request->validated('seq'), $request->validated('action'), $match->channelOf($request->user()));
        } catch (MatchEngineFailed $e) {
            report($e);

            return response()->json(['error' => 'engine_unavailable'], 503);
        }

        // Milisegundos que quedan del turno según la hora del servidor (CAP18-F02-AC04, GAP-053); también en los 409, para reanclar.
        if ($match->isFriend()) {
            $body['turnEndsIn'] = $deadlines->remainingMs(GameMatch::findOrFail($match->id));
        }

        return response()->json($body, $status);
    }
}

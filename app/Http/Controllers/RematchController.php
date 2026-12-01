<?php

namespace App\Http\Controllers;

use App\Exceptions\InvitationConflict;
use App\Models\GameMatch;
use App\Services\Invitations;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * «Revancha» (CAP18-F03-AC03, GAP-060): una invitación nueva al otro jugador de la partida entre amigos terminada, con las mismas
 * reglas que invitar (CAP18-F01): el servidor decide a quién (el cliente no manda nada) y pasa por la misma regla `invite-friend`.
 */
class RematchController extends Controller
{
    public function store(Request $request, GameMatch $match, Invitations $invitations): RedirectResponse
    {
        Gate::forUser($request->user())->authorize('rematch', $match);

        // El rival es el otro jugador de ESTA partida, nunca algo de la petición.
        $rival = $match->rivalOf($request->user());
        if ($rival === null) { // su cuenta se borró (CAP18-F03-AC04): no hay a quién invitar y se dice por qué
            throw ValidationException::withMessages(['invitation' => GameMatch::DELETED_RIVAL.': no se puede pedir la revancha']);
        }
        $response = Gate::forUser($request->user())->inspect('invite-friend', $rival);
        if ($response->denied()) {
            throw ValidationException::withMessages(['invitation' => $response->message()]);
        }

        try {
            $invitations->send($request->user(), $rival);
        } catch (InvitationConflict $e) { // carrera de dos pulsaciones a la vez
            throw ValidationException::withMessages(['invitation' => $e->getMessage()]);
        }

        return redirect()->route('match.show', $match)->with('status', 'Revancha enviada');
    }
}

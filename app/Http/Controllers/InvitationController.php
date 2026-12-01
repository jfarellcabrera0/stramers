<?php

namespace App\Http\Controllers;

use App\Exceptions\InvitationConflict;
use App\Exceptions\MatchEngineFailed;
use App\Http\Requests\InviteFriendRequest;
use App\Models\MatchInvitation;
use App\Services\InvitationAcceptor;
use App\Services\Invitations;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class InvitationController extends Controller
{
    public function store(InviteFriendRequest $request, Invitations $invitations): RedirectResponse
    {
        try {
            $invitations->send($request->user(), $request->target());
        } catch (InvitationConflict $e) { // carrera de dos envíos a la vez
            throw ValidationException::withMessages(['invitation' => $e->getMessage()]);
        }

        return redirect()->route('friends.index')->with('status', 'Invitación enviada');
    }

    /** Aceptar: crea la partida y devuelve su id; el otro jugador recibe `MatchStarted`. Ya resuelta o sin condiciones: 409. */
    public function accept(Request $request, MatchInvitation $invitation, InvitationAcceptor $acceptor): JsonResponse
    {
        Gate::forUser($request->user())->authorize('respond-invitation', $invitation);

        try {
            $match = $acceptor->accept($invitation);
        } catch (InvitationConflict $e) {
            return $this->conflict($e);
        } catch (MatchEngineFailed $e) {
            report($e);

            return response()->json(['error' => 'engine_unavailable', 'message' => 'No se ha podido crear la partida. Inténtalo de nuevo.'], 503);
        }

        return response()->json(['matchId' => $match->id]);
    }

    public function decline(Request $request, MatchInvitation $invitation, Invitations $invitations): JsonResponse
    {
        Gate::forUser($request->user())->authorize('respond-invitation', $invitation);

        return $this->resolve(fn () => $invitations->decline($invitation));
    }

    public function cancel(Request $request, MatchInvitation $invitation, Invitations $invitations): JsonResponse
    {
        Gate::forUser($request->user())->authorize('cancel-invitation', $invitation);

        return $this->resolve(fn () => $invitations->cancel($invitation));
    }

    private function resolve(callable $action): JsonResponse
    {
        try {
            $action();
        } catch (InvitationConflict $e) {
            return $this->conflict($e);
        }

        return response()->json(['ok' => true]);
    }

    private function conflict(InvitationConflict $e): JsonResponse
    {
        return response()->json(['error' => 'invitation_unavailable', 'message' => $e->getMessage()], 409);
    }
}

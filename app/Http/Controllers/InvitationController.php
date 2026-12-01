<?php

namespace App\Http\Controllers;

use App\Exceptions\InvitationBusy;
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

    /** Aceptar: crea la partida y devuelve su id; el otro jugador recibe `MatchStarted`. Ya resuelta o sin condiciones: 409; hay que reintentar: 423. */
    public function accept(Request $request, int $invitation, InvitationAcceptor $acceptor): JsonResponse
    {
        $invitation = $this->own($request, $invitation, 'respond-invitation');

        try {
            $match = $acceptor->accept($invitation);
        } catch (InvitationConflict $e) {
            return $this->conflict($e);
        } catch (InvitationBusy $e) {
            return response()->json(['error' => 'invitation_busy', 'message' => $e->getMessage()], 423);
        } catch (MatchEngineFailed $e) {
            report($e);

            return response()->json(['error' => 'engine_unavailable', 'message' => 'No se ha podido crear la partida. Inténtalo de nuevo.'], 503);
        }

        return response()->json(['matchId' => $match->id]);
    }

    public function decline(Request $request, int $invitation, Invitations $invitations): JsonResponse
    {
        $invitation = $this->own($request, $invitation, 'respond-invitation');

        return $this->resolve(fn () => $invitations->decline($invitation));
    }

    public function cancel(Request $request, int $invitation, Invitations $invitations): JsonResponse
    {
        $invitation = $this->own($request, $invitation, 'cancel-invitation');

        return $this->resolve(fn () => $invitations->cancel($invitation));
    }

    /**
     * La invitación si existe y el jugador puede responderla; si no existe y si es ajena, el mismo 404 con el mismo cuerpo
     * (sin buscar por modelo: ni el id ni el nombre de la clase se filtran).
     */
    private function own(Request $request, int $id, string $ability): MatchInvitation
    {
        $invitation = MatchInvitation::find($id);
        abort_unless($invitation !== null && Gate::forUser($request->user())->allows($ability, $invitation), 404, 'La invitación no existe');

        return $invitation;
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

    /** `invitation_unavailable`: ya resuelta o caducada (sale del aviso); `invitation_blocked`: sigue pendiente, solo se explica. */
    private function conflict(InvitationConflict $e): JsonResponse
    {
        return response()->json(['error' => $e->resolved ? 'invitation_unavailable' : 'invitation_blocked', 'message' => $e->getMessage()], 409);
    }
}

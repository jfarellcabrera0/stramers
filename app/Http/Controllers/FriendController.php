<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFriendRequestRequest;
use App\Models\FriendRequest;
use App\Models\User;
use App\Services\Friends;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class FriendController extends Controller
{
    public function index(Request $request, Friends $friends): Response
    {
        return Inertia::render('Friends/Index', [
            'friends' => $friends->friendsOf($request->user()),
            'pending' => $friends->pendingFor($request->user()),
            'friendCode' => $request->user()->friend_code,
        ]);
    }

    public function storeRequest(StoreFriendRequestRequest $request, Friends $friends): RedirectResponse
    {
        $code = $request->validated('code');
        $code !== null && $code !== ''
            ? $friends->requestByCode($request->user(), $code)
            : $friends->request($request->user(), (string) $request->validated('nick'));

        return redirect()->route('friends.index')->with('status', 'Solicitud enviada');
    }

    public function accept(Request $request, FriendRequest $friendRequest, Friends $friends): RedirectResponse
    {
        Gate::forUser($request->user())->authorize('respond', $friendRequest);

        $friends->accept($friendRequest, $request->user());

        return redirect()->route('friends.index')->with('status', 'Solicitud aceptada');
    }

    public function reject(Request $request, FriendRequest $friendRequest, Friends $friends): RedirectResponse
    {
        Gate::forUser($request->user())->authorize('respond', $friendRequest);

        $friends->reject($friendRequest, $request->user());

        return redirect()->route('friends.index')->with('status', 'Solicitud rechazada');
    }

    /** Elimina a un amigo por su nick; quien no es amigo del jugador (o no existe) da 404. */
    public function destroy(Request $request, string $nick, Friends $friends): RedirectResponse
    {
        $friend = User::whereRaw('lower(nick) = ?', [mb_strtolower($nick)])->first();
        abort_unless($friend && $friends->areFriends($request->user(), $friend), 404);

        $friends->remove($request->user(), $friend);

        return redirect()->route('friends.index')->with('status', 'Amigo eliminado');
    }
}

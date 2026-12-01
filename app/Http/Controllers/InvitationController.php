<?php

namespace App\Http\Controllers;

use App\Http\Requests\InviteFriendRequest;
use App\Services\Invitations;
use Illuminate\Http\RedirectResponse;

class InvitationController extends Controller
{
    public function store(InviteFriendRequest $request, Invitations $invitations): RedirectResponse
    {
        $invitations->send($request->user(), $request->target());

        return redirect()->route('friends.index')->with('status', 'Invitación enviada');
    }
}

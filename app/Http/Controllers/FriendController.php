<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFriendRequestRequest;
use App\Services\Friends;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class FriendController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Friends/Index');
    }

    public function storeRequest(StoreFriendRequestRequest $request, Friends $friends): RedirectResponse
    {
        $friends->request($request->user(), $request->validated('nick'));

        return redirect()->route('friends.index')->with('status', 'Solicitud enviada');
    }
}

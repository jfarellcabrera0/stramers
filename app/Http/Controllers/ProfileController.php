<?php

namespace App\Http\Controllers;

use App\Http\Resources\PublicProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /** Perfil público por nick, sin distinguir mayúsculas. Inexistente y no visible dan la misma 404 (CAP15-F01-AC02). */
    public function show(Request $request, string $nick, PublicProfile $profile): Response
    {
        $player = User::whereRaw('lower(nick) = ?', [mb_strtolower($nick)])->first();
        abort_unless($player, 404);

        Gate::forUser($request->user())->authorize('view-profile', $player);

        return Inertia::render('Profile/Public', ['profile' => $profile->for($request->user(), $player)]);
    }
}

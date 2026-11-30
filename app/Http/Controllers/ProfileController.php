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

        // Cualquier denegación es la misma 404 que un nick inexistente (GAP-030).
        abort_unless(Gate::forUser($request->user())->allows('view-profile', $player), 404);

        return Inertia::render('Profile/Public', ['profile' => $profile->for($request->user(), $player)]);
    }
}

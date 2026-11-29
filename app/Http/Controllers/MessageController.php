<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMessageRequest;
use App\Models\User;
use App\Services\Messages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MessageController extends Controller
{
    /** Conversación con un amigo (403 si no lo es, 404 si el nick no existe). */
    public function show(Request $request, string $nick, Messages $messages): Response
    {
        $friend = $this->friend($nick);

        return Inertia::render('Messages/Conversation', [
            'friend' => ['nick' => $friend->nick],
            'messages' => $messages->conversation($request->user(), $friend),
        ]);
    }

    public function store(StoreMessageRequest $request, string $nick, Messages $messages): RedirectResponse
    {
        $friend = $this->friend($nick);

        $messages->send($request->user(), $friend, $request->validated('body'));

        return redirect()->route('messages.show', $friend->nick);
    }

    private function friend(string $nick): User
    {
        return User::whereRaw('lower(nick) = ?', [mb_strtolower($nick)])->firstOrFail();
    }
}

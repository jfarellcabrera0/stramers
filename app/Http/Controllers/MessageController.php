<?php

namespace App\Http\Controllers;

use App\Exceptions\InvitationConflict;
use App\Http\Requests\InviteFriendRequest;
use App\Http\Requests\StoreMessageRequest;
use App\Models\User;
use App\Services\ChatAttachments;
use App\Services\Friends;
use App\Services\Invitations;
use App\Services\Messages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MessageController extends Controller
{
    /** Conversación con un amigo (403 si no lo es, 404 si el nick no existe). */
    public function show(Request $request, string $nick, Messages $messages, Friends $friends): Response
    {
        $friend = $this->friend($nick);

        return Inertia::render('Messages/Conversation', [
            'friends' => $friends->friendsOf($request->user()),
            'friend' => ['nick' => $friend->nick],
            'messages' => $messages->conversation($request->user(), $friend),
            'myCards' => $request->user()->cards()->catalog()->get()->map->toCatalogArray()->values(),
        ]);
    }

    public function store(StoreMessageRequest $request, string $nick, Messages $messages): RedirectResponse
    {
        $friend = $this->friend($nick);

        $messages->send($request->user(), $friend, $request->validated('body'));

        return redirect()->route('messages.show', $friend->nick);
    }

    /** Comparte una carta propia como mensaje. */
    public function storeCard(Request $request, string $nick, ChatAttachments $attachments): RedirectResponse
    {
        $friend = $this->friend($nick);
        $attachments->shareCard($request->user(), $friend, (string) $request->validate(['card' => ['required', 'string', 'max:60']])['card']);

        return redirect()->route('messages.show', $friend->nick);
    }

    /** Reta al amigo desde el chat: crea la invitación de siempre y la deja como mensaje. */
    public function storeChallenge(InviteFriendRequest $request, Invitations $invitations, ChatAttachments $attachments): RedirectResponse
    {
        try {
            $invitation = $invitations->send($request->user(), $request->target());
        } catch (InvitationConflict $e) {
            throw ValidationException::withMessages(['invitation' => $e->getMessage()]);
        }
        $attachments->recordChallenge($request->user(), $request->target(), $invitation);

        return redirect()->route('messages.show', $request->target()->nick);
    }

    private function friend(string $nick): User
    {
        return User::whereRaw('lower(nick) = ?', [mb_strtolower($nick)])->firstOrFail();
    }
}

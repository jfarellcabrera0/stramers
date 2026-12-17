<?php

namespace App\Services;

use App\Models\Message;
use App\Models\User;
use App\Notifications\MessageReceived;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Mensajes privados entre amigos. Solo se puede escribir y leer una conversación con un amigo (CAP10-F02-AC02).
 */
class Messages
{
    /** Mensajes que muestra una conversación: los más recientes, en orden cronológico. */
    public const LIMIT = 100;

    public function __construct(private readonly Friends $friends, private readonly ChatAttachments $attachments) {}

    /** Envía un mensaje a un amigo y le notifica, todo o nada. Un no amigo recibe 403. */
    public function send(User $sender, User $recipient, string $body): Message
    {
        $this->authorizeConversation($sender, $recipient);

        return DB::transaction(function () use ($sender, $recipient, $body) {
            $message = Message::create(['sender_id' => $sender->id, 'recipient_id' => $recipient->id, 'body' => trim($body)]);
            $recipient->notify(new MessageReceived($sender));

            return $message;
        });
    }

    /**
     * Conversación entre los dos jugadores, en orden cronológico. Un no amigo recibe 403.
     *
     * @return Collection<int, array{id: int, mine: bool, kind: string, body: string, created_at: string, card: array|null, challenge: array|null}>
     */
    public function conversation(User $viewer, User $friend)
    {
        $this->authorizeConversation($viewer, $friend);

        return Message::with(['card', 'invitation'])->where(fn ($q) => $q->where('sender_id', $viewer->id)->where('recipient_id', $friend->id))
            ->orWhere(fn ($q) => $q->where('sender_id', $friend->id)->where('recipient_id', $viewer->id))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->limit(self::LIMIT)
            ->get()
            ->reverse()
            ->values()
            ->map(fn (Message $m) => [
                'id' => $m->id,
                'mine' => $m->sender_id === $viewer->id,
                'kind' => $m->kind,
                'body' => $m->body,
                'created_at' => $m->created_at->toIso8601String(),
                ...$this->attachments->payload($m, $viewer),
            ]);
    }

    private function authorizeConversation(User $a, User $b): void
    {
        abort_unless($this->friends->areFriends($a, $b), 403, 'Solo puedes hablar con tus amigos');
    }
}

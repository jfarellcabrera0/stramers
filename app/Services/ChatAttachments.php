<?php

namespace App\Services;

use App\Models\Card;
use App\Models\MatchInvitation;
use App\Models\Message;
use App\Models\User;
use App\Notifications\MessageReceived;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Mensajes del chat que no son texto (v0.6/34, GAP-095, CAP23): una carta propia compartida y el reto a una partida.
 * Solo entre amigos; el servidor decide qué cartas se tienen y quién puede responder al reto.
 */
class ChatAttachments
{
    public function __construct(private readonly Friends $friends) {}

    /** Comparte una carta que el remitente tiene. @throws ValidationException si no la tiene */
    public function shareCard(User $sender, User $recipient, string $slug): Message
    {
        abort_unless($this->friends->areFriends($sender, $recipient), 403, 'Solo puedes hablar con tus amigos');

        $card = $sender->cards()->where('cards.slug', $slug)->first();
        if ($card === null) {
            throw ValidationException::withMessages(['card' => 'Solo puedes compartir cartas que tienes']);
        }

        return DB::transaction(function () use ($sender, $recipient, $card) {
            $message = Message::create([
                'sender_id' => $sender->id, 'recipient_id' => $recipient->id,
                'kind' => Message::KIND_CARD, 'card_id' => $card->id, 'body' => $card->name,
            ]);
            $recipient->notify(new MessageReceived($sender));

            return $message;
        });
    }

    /** Deja constancia en el chat de un reto ya creado por `Invitations::send`. */
    public function recordChallenge(User $sender, User $recipient, MatchInvitation $invitation): Message
    {
        return Message::create([
            'sender_id' => $sender->id, 'recipient_id' => $recipient->id,
            'kind' => Message::KIND_CHALLENGE, 'invitation_id' => $invitation->id, 'body' => 'Te reta a una partida',
        ]);
    }

    /**
     * Lo que ve el cliente de un mensaje no textual.
     *
     * @return array{card: array<string, mixed>|null, challenge: array<string, mixed>|null}
     */
    public function payload(Message $message, User $viewer): array
    {
        $invitation = $message->invitation;

        return [
            'card' => $message->card?->toCatalogArray(),
            'challenge' => $invitation ? [
                'invitationId' => $invitation->id,
                'status' => $this->status($invitation),
                'canRespond' => $invitation->to_id === $viewer->id && $this->status($invitation) === 'pending',
            ] : null,
        ];
    }

    /** Pendiente vencida cuenta como caducada aunque nadie la haya barrido aún. */
    private function status(MatchInvitation $invitation): string
    {
        if ($invitation->status->value === 'pending' && $invitation->expires_at->isPast()) {
            return 'expired';
        }

        return $invitation->status->value;
    }
}

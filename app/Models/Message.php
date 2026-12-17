<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Mensaje privado de un jugador a un amigo: texto, carta compartida o reto a una partida. */
class Message extends Model
{
    public const KIND_TEXT = 'text';

    public const KIND_CARD = 'card';

    public const KIND_CHALLENGE = 'challenge';

    protected $fillable = ['sender_id', 'recipient_id', 'body', 'kind', 'card_id', 'invitation_id'];

    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(MatchInvitation::class, 'invitation_id');
    }
}

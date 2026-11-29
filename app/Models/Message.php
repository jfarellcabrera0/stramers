<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Mensaje privado de un jugador a un amigo. */
class Message extends Model
{
    protected $fillable = ['sender_id', 'recipient_id', 'body'];
}

<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Se ha creado una amistad. La amistad son dos filas (una por sentido), así que se emite un evento por jugador:
 * `user` es quien la recibe y `friend` el otro. Después del commit (v0.2/12).
 */
class FriendshipCreated implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public readonly User $user, public readonly User $friend) {}
}

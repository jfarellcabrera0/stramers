<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Un jugador ha creado un mazo propio (no el mazo inicial del kit).
 * Se entrega después del commit: si la operación se revierte, no llega a nadie (v0.2/12).
 */
class DeckCreated implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public readonly User $user) {}
}

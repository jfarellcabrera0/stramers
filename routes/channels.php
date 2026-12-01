<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

/*
| Canal privado de un jugador (ADR-0008): invitaciones y avisos en tiempo real. Solo se suscribe su dueño.
| GAP-040: la comparación es estricta con el id de la sesión; un visitante ni siquiera llega aquí (401 con JSON; 302 a /login sin `Accept: application/json`). En cualquier caso se deniega.
*/
Broadcast::channel('player.{id}', fn (User $user, string $id) => (string) $user->id === $id);

<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

/*
| Canal privado de un jugador (ADR-0008): invitaciones y avisos en tiempo real. Solo se suscribe su dueño.
| La comparación es estricta con el id de la sesión; un visitante ni siquiera llega aquí (403).
*/
Broadcast::channel('player.{id}', fn (User $user, string $id) => (string) $user->id === $id);

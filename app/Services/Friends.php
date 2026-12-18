<?php

namespace App\Services;

use App\Events\FriendshipCreated;
use App\Models\FriendRequest;
use App\Models\Friendship;
use App\Models\User;
use App\Notifications\FriendRequestReceived;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reglas sociales: solicitudes de amistad y consulta de amistades.
 */
class Friends
{
    /** ¿Son amigos? La amistad se guarda en los dos sentidos. */
    public function areFriends(User $a, User $b): bool
    {
        return Friendship::where('user_id', $a->id)->where('friend_id', $b->id)->exists();
    }

    /**
     * Envía una solicitud de amistad al jugador con ese nick (sin distinguir mayúsculas) y le notifica.
     * Se rechaza, con un mensaje que explica el motivo, a uno mismo, a un nick que no existe, a un amigo
     * y si ya hay una solicitud pendiente entre los dos (en cualquier sentido).
     *
     * @throws ValidationException
     */
    public function request(User $sender, string $nick): FriendRequest
    {
        $recipient = User::whereRaw('lower(nick) = ?', [mb_strtolower($nick)])->first();

        return $this->send($sender, $recipient, 'nick', 'No existe ningún jugador con ese nick');
    }

    /**
     * Igual que `request`, pero buscando al jugador por su código de amigo (GAP-095).
     *
     * @throws ValidationException
     */
    public function requestByCode(User $sender, string $code): FriendRequest
    {
        return $this->send($sender, app(FriendCodes::class)->find($code), 'code', 'No existe ningún jugador con ese código');
    }

    private function send(User $sender, ?User $recipient, string $field, string $missing): FriendRequest
    {
        $reason = match (true) {
            $recipient === null => $missing,
            $recipient->is($sender) => 'No puedes enviarte una solicitud a ti mismo',
            $this->areFriends($sender, $recipient) => 'Ya sois amigos',
            $this->hasPending($sender, $recipient) => 'Ya hay una solicitud pendiente entre vosotros',
            default => null,
        };

        if ($reason) {
            throw ValidationException::withMessages([$field => $reason]);
        }

        return DB::transaction(function () use ($sender, $recipient) {
            $request = FriendRequest::create(['sender_id' => $sender->id, 'recipient_id' => $recipient->id]);
            $recipient->notify(new FriendRequestReceived($sender));

            return $request;
        });
    }

    /**
     * El destinatario acepta: se crea la amistad en los dos sentidos y se borra la solicitud, todo o nada.
     *
     * @throws ModelNotFoundException si la solicitud ya no existe (por ejemplo, aceptada dos veces a la vez).
     */
    public function accept(FriendRequest $request, User $recipient): void
    {
        DB::transaction(function () use ($request, $recipient) {
            // Se vuelve a leer con bloqueo: dos aceptaciones simultáneas no pueden crear la amistad dos veces.
            $pending = FriendRequest::lockForUpdate()->findOrFail($request->id);
            abort_unless($pending->recipient_id === $recipient->id, 404);

            Friendship::firstOrCreate(['user_id' => $pending->sender_id, 'friend_id' => $pending->recipient_id]);
            Friendship::firstOrCreate(['user_id' => $pending->recipient_id, 'friend_id' => $pending->sender_id]);
            $pending->delete();

            // Una amistad son dos filas: un evento por jugador, entregados tras el commit.
            FriendshipCreated::dispatch($pending->sender, $pending->recipient);
            FriendshipCreated::dispatch($pending->recipient, $pending->sender);
        });
    }

    /** El destinatario rechaza: la solicitud desaparece y no se crea ninguna amistad. */
    public function reject(FriendRequest $request, User $recipient): void
    {
        DB::transaction(function () use ($request, $recipient) {
            $pending = FriendRequest::lockForUpdate()->findOrFail($request->id);
            abort_unless($pending->recipient_id === $recipient->id, 404);

            $pending->delete();
        });
    }

    /** Elimina la amistad en los dos sentidos, todo o nada. Los mensajes ya enviados se conservan. */
    public function remove(User $user, User $friend): void
    {
        DB::transaction(function () use ($user, $friend) {
            Friendship::where('user_id', $user->id)->where('friend_id', $friend->id)->delete();
            Friendship::where('user_id', $friend->id)->where('friend_id', $user->id)->delete();
        });
    }

    /**
     * Amigos del jugador, por nick, con lo que hacen (`FriendPresence`).
     *
     * @return Collection<int, array{id: int, nick: string, status: string, turn: int|null, lastSeenAt: string|null}>
     */
    public function friendsOf(User $user)
    {
        $friends = User::whereIn('id', Friendship::where('user_id', $user->id)->select('friend_id'))
            ->orderByRaw('lower(nick)')
            ->get(['id', 'nick', 'last_seen_at']);
        $presence = app(FriendPresence::class)->for($friends);

        return $friends->map(fn (User $friend) => ['id' => $friend->id, 'nick' => $friend->nick] + $presence[$friend->id]);
    }

    /** Solicitudes de amistad pendientes que ha recibido el jugador, de la más reciente a la más antigua. @return \Illuminate\Support\Collection<int, array{id: int, nick: string}> */
    public function pendingFor(User $user)
    {
        return FriendRequest::with('sender:id,nick')
            ->where('recipient_id', $user->id)
            ->orderByDesc('created_at')->orderByDesc('id')
            ->get()
            ->map(fn (FriendRequest $r) => ['id' => $r->id, 'nick' => $r->sender->nick]);
    }

    private function hasPending(User $a, User $b): bool
    {
        return FriendRequest::where(fn ($q) => $q->where('sender_id', $a->id)->where('recipient_id', $b->id))
            ->orWhere(fn ($q) => $q->where('sender_id', $b->id)->where('recipient_id', $a->id))
            ->exists();
    }
}

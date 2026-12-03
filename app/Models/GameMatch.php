<?php

namespace App\Models;

use App\Enums\MatchMode;
use App\Enums\MatchStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Una partida dirigida por el servidor (ADR-0006). Se llama GameMatch porque `Match` es palabra reservada en PHP 8;
 * la tabla es `matches`. `state`, `seed` y `catalog_snapshot` nunca salen del servidor.
 */
class GameMatch extends Model
{
    public const UPDATED_AT = null;

    public const RESULTS = ['win', 'lose', 'draw'];

    /** Cómo se muestra al rival de una partida entre amigos cuya cuenta se borró (CAP18-F03-AC04, GAP-061). */
    public const DELETED_RIVAL = 'Jugador eliminado';

    protected $table = 'matches';

    // Todo se asigna desde el servicio, nunca desde la petición.
    protected $guarded = ['*'];

    protected $hidden = ['seed', 'state', 'catalog_snapshot', 'last_response'];

    protected function casts(): array
    {
        return [
            'status' => MatchStatus::class,
            'mode' => MatchMode::class,
            'turns' => 'integer',
            'seed' => 'string',
            'seq' => 'integer',
            'catalog_snapshot' => 'array',
            'state' => 'array',
            'last_response' => 'array',
            'stats' => 'array',
            'finished_at' => 'datetime',
            'turn_ends_at' => 'datetime',
            'seen_at_0' => 'datetime',
            'seen_at_1' => 'datetime',
            'away_channel' => 'integer',
            'away_since' => 'datetime',
        ];
    }

    /**
     * Partidas válidas (CAP11-F01-AC12): terminadas por el servidor. Las de v0.1 también están `finished`, pero su
     * resultado lo envió el navegador y no tienen estado de servidor (`last_response` nulo): no cuentan (GAP-020).
     */
    public function scopeValid(Builder $query): Builder
    {
        // Las partidas entre amigos y el tutorial no cuentan: no dan monedas, experiencia ni logros (ADR-0008, decisión 7; CAP22-F01-AC07).
        return $query->where('status', MatchStatus::Finished->value)->whereNotNull('last_response')->whereNotNull('user_id')->where('mode', MatchMode::Single->value);
    }

    public function isTutorial(): bool
    {
        return $this->mode === MatchMode::Tutorial;
    }

    /** Solo la partida contra la IA pasa por `Progression` y los logros de partida (ADR-0008, CAP22-F01-AC07). */
    public function givesRewards(): bool
    {
        return $this->mode === MatchMode::Single;
    }

    public function isFriend(): bool
    {
        return $this->mode === MatchMode::Friend;
    }

    /**
     * El canal del motor que maneja el usuario: 0 el dueño (`user_id`), 1 el rival de una partida entre amigos
     * (`opponent_id`), null si no juega en ella. En la partida contra la IA solo existe el canal 0. Con un lado nulo
     * (cuenta borrada, GAP-061) nadie lo ocupa: el id de un usuario nunca es null.
     */
    public function channelOf(User $user): ?int
    {
        if ($user->id === $this->user_id) {
            return 0;
        }

        return $this->isFriend() && $user->id === $this->opponent_id ? 1 : null;
    }

    /**
     * El resultado desde el punto de vista del usuario (GAP-042): `result` guarda el del canal 0, así que para el invitado
     * (canal 1) la victoria es derrota y al revés; el empate no cambia. null si no juega en ella o no hay resultado.
     */
    public function resultFor(User $user): ?string
    {
        $channel = $this->channelOf($user);
        if ($channel === null || $this->result === null) {
            return null;
        }

        return $channel === 1 ? (['win' => 'lose', 'lose' => 'win'][$this->result] ?? $this->result) : $this->result;
    }

    /** El otro jugador de la partida entre amigos visto por `$user`; null si su cuenta se borró (o si no es una de amigos). */
    public function rivalOf(User $user): ?User
    {
        return match ($this->channelOf($user)) {
            0 => $this->isFriend() ? $this->opponent : null,
            1 => $this->user,
            default => null,
        };
    }

    /** Una partida entre amigos a la que le falta uno de los dos jugadores porque borró su cuenta. */
    public function rivalDeleted(User $user): bool
    {
        return $this->isFriend() && $this->channelOf($user) !== null && $this->rivalOf($user) === null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function opponent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opponent_id');
    }

    public function deck(): BelongsTo
    {
        return $this->belongsTo(Deck::class);
    }
}

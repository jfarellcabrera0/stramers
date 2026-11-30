<?php

namespace App\Models;

use App\Enums\InvitationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Invitación a una partida entre amigos (glosario: Invitación). Todo se asigna desde `Invitations`, nunca desde la petición. */
class MatchInvitation extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'status' => InvitationStatus::class,
            'expires_at' => 'datetime',
        ];
    }

    /** Pendientes y sin caducar. */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', InvitationStatus::Pending->value)->where('expires_at', '>', now());
    }

    public function from(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_id');
    }

    public function to(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_id');
    }
}

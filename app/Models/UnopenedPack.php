<?php

namespace App\Models;

use App\Enums\PackType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Sobre sin abrir regalado a un jugador (v0.6/17). Solo se consigue como regalo; se abre cuando el jugador quiere.
 */
class UnopenedPack extends Model
{
    protected $fillable = ['user_id', 'pack_type', 'reason', 'granted_at', 'opened_at'];

    protected function casts(): array
    {
        return [
            'pack_type' => PackType::class,
            'granted_at' => 'datetime',
            'opened_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

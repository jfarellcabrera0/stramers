<?php

namespace App\Models;

use App\Enums\MatchStatus;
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

    protected $table = 'matches';

    // Todo se asigna desde el servicio, nunca desde la petición.
    protected $guarded = ['id'];

    protected $hidden = ['seed', 'state', 'catalog_snapshot', 'last_response'];

    protected function casts(): array
    {
        return [
            'status' => MatchStatus::class,
            'turns' => 'integer',
            'seed' => 'integer',
            'seq' => 'integer',
            'catalog_snapshot' => 'array',
            'state' => 'array',
            'last_response' => 'array',
            'stats' => 'array',
            'finished_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function deck(): BelongsTo
    {
        return $this->belongsTo(Deck::class);
    }
}

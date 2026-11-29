<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Una partida terminada. Se llama GameMatch porque `Match` es palabra reservada en PHP 8; la tabla es `matches`.
 * El resultado lo envía el cliente y no se valida (ADR-0002): por eso no da recompensas (OQ-006).
 */
class GameMatch extends Model
{
    public const UPDATED_AT = null;

    public const RESULTS = ['win', 'lose', 'draw'];

    protected $table = 'matches';

    // user_id y deck_id se asignan desde la sesión y desde un mazo comprobado como propio, nunca de la petición.
    protected $fillable = ['result', 'turns', 'seed'];

    protected function casts(): array
    {
        return ['turns' => 'integer', 'seed' => 'integer'];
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

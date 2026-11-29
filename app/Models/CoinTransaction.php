<?php

namespace App\Models;

use App\Enums\CoinReason;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CoinTransaction extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'amount', 'balance_after', 'reason', 'meta'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'balance_after' => 'integer',
            'reason' => CoinReason::class,
            'meta' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

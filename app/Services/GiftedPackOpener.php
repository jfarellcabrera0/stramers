<?php

namespace App\Services;

use App\Enums\CoinReason;
use App\Models\Card;
use App\Models\UnopenedPack;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * Abre un sobre regalado: lo consume y lo reparte con el mismo `PackOpener` que la compra, sin cobrar (v0.6/17).
 */
class GiftedPackOpener
{
    public function __construct(private readonly PackOpener $opener) {}

    /**
     * @return array<int, array{card: Card, isNew: bool, coins: int}>
     *
     * @throws AuthorizationException si el sobre es de otro jugador.
     * @throws ModelNotFoundException si no existe o ya se abrió.
     */
    public function open(User $user, int $packId): array
    {
        return DB::transaction(function () use ($user, $packId) {
            $pack = UnopenedPack::query()->lockForUpdate()->findOrFail($packId);

            if ($pack->user_id !== $user->getKey()) {
                throw new AuthorizationException;
            }
            if ($pack->opened_at !== null) {
                throw new ModelNotFoundException;
            }

            // Si el reparto falla, la transacción entera se deshace y el sobre sigue sin abrir.
            $drawn = $this->opener->openFree($user, $pack->pack_type, CoinReason::DuplicateRefund);
            $pack->update(['opened_at' => now()]);

            return $drawn;
        });
    }
}

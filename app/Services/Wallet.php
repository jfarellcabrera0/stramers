<?php

namespace App\Services;

use App\Enums\CoinReason;
use App\Exceptions\InsufficientCoins;
use App\Models\CoinTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Único punto que escribe users.coins (ADR-0004). Cada operación va en una transacción que bloquea
 * la fila del jugador, relee el saldo real, lo cambia y registra el movimiento.
 */
class Wallet
{
    /** @param  array<string, mixed>|null  $meta */
    public function credit(User $user, int $amount, CoinReason $reason, ?array $meta = null): CoinTransaction
    {
        $this->assertPositive($amount);

        return $this->apply($user, $amount, $reason, $meta);
    }

    /**
     * @param  array<string, mixed>|null  $meta
     *
     * @throws InsufficientCoins si el saldo no alcanza; no cambia nada.
     */
    public function debit(User $user, int $amount, CoinReason $reason, ?array $meta = null): CoinTransaction
    {
        $this->assertPositive($amount);

        return $this->apply($user, -$amount, $reason, $meta);
    }

    private function assertPositive(int $amount): void
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('El importe debe ser un entero positivo.');
        }
    }

    /** @param  array<string, mixed>|null  $meta */
    private function apply(User $user, int $signedAmount, CoinReason $reason, ?array $meta): CoinTransaction
    {
        return DB::transaction(function () use ($user, $signedAmount, $reason, $meta) {
            // Se relee con bloqueo: el saldo de la instancia recibida puede estar desactualizado.
            $locked = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();

            $balance = $locked->coins + $signedAmount;
            if ($balance < 0) {
                throw new InsufficientCoins($locked->coins, -$signedAmount);
            }

            $locked->forceFill(['coins' => $balance])->save();

            $transaction = CoinTransaction::create([
                'user_id' => $locked->getKey(),
                'amount' => $signedAmount,
                'balance_after' => $balance,
                'reason' => $reason,
                'meta' => $meta,
            ]);

            // La instancia del llamador refleja el saldo nuevo.
            $user->forceFill(['coins' => $balance])->syncOriginalAttribute('coins');

            return $transaction;
        });
    }
}

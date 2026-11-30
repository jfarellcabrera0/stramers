<?php

namespace App\Services;

use App\Enums\CoinReason;
use App\Models\GameMatch;
use App\Models\User;

/**
 * Progresión del jugador (PRG). Por ahora solo reparte las monedas de una victoria válida (CAP11-F02); la experiencia,
 * el nivel y los logros llegan en unidades posteriores. Las monedas pasan siempre por `Wallet` (ADR-0004).
 */
class Progression
{
    public function __construct(private readonly Wallet $wallet) {}

    /**
     * Da la recompensa de una partida recién terminada por el servidor y guarda `reward_coins`.
     *
     * Debe llamarse DENTRO de la transacción del fin y solo si el UPDATE condicional del fin afectó a una fila
     * (GAP-016): así la petición que pierde la carrera no cobra y, si el pago falla, el fin se deshace.
     * El bloqueo de la fila del jugador serializa el recuento del tope diario con otro fin simultáneo del mismo jugador
     * (en SQLite es un no-op: escribe un solo proceso a la vez).
     *
     * @return array{coins: int, dailyCapReached: bool}
     */
    public function rewardMatch(GameMatch $match): array
    {
        $none = ['coins' => 0, 'dailyCapReached' => false];
        if ($match->result !== 'win') { // derrota o empate (las abandonadas nunca llegan aquí)
            return $none;
        }

        $amount = (int) config("stramers.rewards.coins.{$match->difficulty}", 0);
        if ($amount <= 0) {
            return $none;
        }

        $user = User::query()->whereKey($match->user_id)->lockForUpdate()->firstOrFail();

        if ($this->rewardedToday($user) >= (int) config('stramers.rewards.daily_cap')) {
            return ['coins' => 0, 'dailyCapReached' => true];
        }

        $this->wallet->credit($user, $amount, CoinReason::MatchReward, ['match_id' => $match->id, 'difficulty' => $match->difficulty]);
        GameMatch::whereKey($match->id)->update(['reward_coins' => $amount]);

        return ['coins' => $amount, 'dailyCapReached' => false];
    }

    /** Partidas válidas terminadas hoy (día natural en la zona configurada) que dieron monedas. */
    private function rewardedToday(User $user): int
    {
        $start = now(config('stramers.rewards.timezone'))->startOfDay();
        $end = $start->copy()->addDay()->startOfDay();
        $storage = config('app.timezone');

        return GameMatch::valid()
            ->where('user_id', $user->id)
            ->where('reward_coins', '>', 0)
            ->where('finished_at', '>=', $start->copy()->setTimezone($storage))
            ->where('finished_at', '<', $end->copy()->setTimezone($storage))
            ->count();
    }
}

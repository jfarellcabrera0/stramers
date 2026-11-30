<?php

namespace App\Services;

use App\Enums\CoinReason;
use App\Models\GameMatch;
use App\Models\User;

/**
 * Progresión del jugador (PRG). Reparte las monedas de una victoria válida (CAP11-F02) y la experiencia y el nivel de cada
 * partida válida (CAP13-F01); la recompensa por nivel y los logros llegan en unidades posteriores. Las monedas pasan siempre por `Wallet` (ADR-0004).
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
     * También da la experiencia de la partida (CAP13-F01, GAP-026) con las mismas garantías: una vez por partida, y
     * `matches.xp` y `users.xp` se escriben juntos.
     *
     * @return array{coins: int, dailyCapReached: bool, xp: int}
     */
    public function rewardMatch(GameMatch $match): array
    {
        $user = User::query()->whereKey($match->user_id)->lockForUpdate()->firstOrFail();
        $xp = $this->awardXp($user, $match);

        return ['xp' => $xp] + $this->rewardCoins($user, $match);
    }

    /** XP de un resultado (`win`, `draw` o `lose`) a una dificultad: la base por el multiplicador, hacia abajo. */
    public function xpFor(string $result, string $difficulty): int
    {
        return (int) floor((float) config("stramers.xp.base.{$result}", 0) * (float) config("stramers.xp.multiplier.{$difficulty}", 1));
    }

    /** Nivel de una experiencia: función pura, con tope en `max_level`. */
    public function levelFor(int $xp): int
    {
        $level = 1;
        while ($level < $this->maxLevel() && $xp >= $this->threshold($level + 1)) {
            $level++;
        }

        return $level;
    }

    /**
     * Nivel y barra de progreso de una experiencia. En el nivel máximo la barra está llena.
     *
     * @return array{level: int, xp: int, into: int, needed: int, ratio: float, max: bool}
     */
    public function progressFor(int $xp): array
    {
        $level = $this->levelFor($xp);
        $needed = $this->stepCost($level);
        $max = $level >= $this->maxLevel();
        $into = $max ? $needed : $xp - $this->threshold($level);

        return ['level' => $level, 'xp' => $xp, 'into' => $into, 'needed' => $needed, 'ratio' => round($into / $needed, 4), 'max' => $max];
    }

    /** Suma la XP de la partida al jugador (ya bloqueado) y la guarda en la partida; devuelve la XP dada. */
    private function awardXp(User $user, GameMatch $match): int
    {
        $xp = $this->xpFor((string) $match->result, (string) $match->difficulty);
        if ($xp <= 0) {
            return 0;
        }

        $total = (int) $user->xp + $xp;
        User::whereKey($user->id)->update(['xp' => $total, 'level' => $this->levelFor($total)]);
        GameMatch::whereKey($match->id)->update(['xp' => $xp]);

        return $xp;
    }

    private function maxLevel(): int
    {
        return max(1, (int) config('stramers.xp.max_level'));
    }

    /** Coste de pasar del nivel N al N+1. */
    private function stepCost(int $level): int
    {
        return max(1, (int) config('stramers.xp.level_step')) * $level;
    }

    /** XP acumulada necesaria para estar en el nivel `$level`. */
    private function threshold(int $level): int
    {
        return max(1, (int) config('stramers.xp.level_step')) * intdiv(($level - 1) * $level, 2);
    }

    /** @return array{coins: int, dailyCapReached: bool} */
    private function rewardCoins(User $user, GameMatch $match): array
    {
        $none = ['coins' => 0, 'dailyCapReached' => false];
        if ($match->result !== 'win') { // derrota o empate (las abandonadas nunca llegan aquí)
            return $none;
        }

        $amount = (int) config("stramers.rewards.coins.{$match->difficulty}", 0);
        if ($amount <= 0) {
            return $none;
        }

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

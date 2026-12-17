<?php

namespace App\Services;

use App\Enums\CoinReason;
use App\Models\GameMatch;
use App\Models\User;

/**
 * Progresión del jugador (PRG). Reparte las monedas de una victoria válida (CAP11-F02) y la experiencia y el nivel de cada
 * partida válida (CAP13-F01); la recompensa de cada nivel nuevo (CAP13-F01-AC03); los logros llegan en una unidad posterior. Las monedas pasan siempre por `Wallet` (ADR-0004).
 */
class Progression
{
    public function __construct(private readonly Wallet $wallet, private readonly PackGifts $packs) {}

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
     * Y, si esa XP cruza uno o varios niveles, abona la recompensa de CADA nivel nuevo (CAP13-F01-AC03, OQ-014, GAP-027).
     *
     * @return array{coins: int, dailyCapReached: bool, pack: string|null, xp: int, levelUp: array{from: int, level: int, levels: list<int>, coins: int}|null}
     */
    public function rewardMatch(GameMatch $match): array
    {
        $user = User::query()->whereKey($match->user_id)->lockForUpdate()->firstOrFail();
        [$xp, $levelUp] = $this->awardXp($user, $match);

        $rewardCoins = $this->rewardCoins($user, $match);
        $rewardCoins['pack'] = $this->rewardPack($user, $match);

        return ['xp' => $xp, 'levelUp' => $levelUp] + $rewardCoins;
    }

    /**
     * Sobre sin abrir de una victoria válida (GAP-095), idempotente por partida. Va por `PackGifts`; no depende del tope diario de monedas.
     *
     * @return string|null tipo del sobre ganado (`normal`…), o null si no hay
     */
    private function rewardPack(User $user, GameMatch $match): ?string
    {
        $type = (string) config('stramers.rewards.won_pack.type', 'normal');
        $count = (int) config('stramers.rewards.won_pack.count', 0);
        if ($match->result !== 'win' || $count < 1) {
            return null;
        }

        return $this->packs->grant($user, $type, "match_win:{$match->id}", $count) > 0 ? $type : null;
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

    /**
     * Suma la XP de la partida al jugador (ya bloqueado), la guarda en la partida y abona los niveles cruzados.
     * El nivel de partida se mide con la XP, no con `users.level` (GAP-026). `levelFor` topa en `max_level`: no hay pago más allá.
     *
     * @return array{0: int, 1: array{from: int, level: int, levels: list<int>, coins: int}|null} la XP dada y la subida de nivel
     */
    private function awardXp(User $user, GameMatch $match): array
    {
        $xp = $this->xpFor((string) $match->result, (string) $match->difficulty);
        if ($xp <= 0) {
            return [0, null];
        }

        $from = $this->levelFor((int) $user->xp);
        $total = (int) $user->xp + $xp;
        $level = $this->levelFor($total);
        User::whereKey($user->id)->update(['xp' => $total, 'level' => $level]);
        GameMatch::whereKey($match->id)->update(['xp' => $xp]);

        return [$xp, $this->rewardLevels($user, $match, $from, $level)];
    }

    /** Un movimiento `level_up` por cada nivel cruzado (`meta.level`); con recompensa 0 no hay movimiento pero sí subida. */
    private function rewardLevels(User $user, GameMatch $match, int $from, int $level): ?array
    {
        if ($level <= $from) {
            return null;
        }

        $reward = max(0, (int) config('stramers.xp.level_reward'));
        $levels = range($from + 1, $level);
        if ($reward > 0) {
            foreach ($levels as $new) {
                $this->wallet->credit($user, $reward, CoinReason::LevelUp, ['level' => $new, 'match_id' => $match->id]);
            }
        }

        return ['from' => $from, 'level' => $level, 'levels' => $levels, 'coins' => $reward * count($levels)];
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

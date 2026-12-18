<?php

namespace App\Services;

use App\Enums\CoinReason;
use App\Models\MissionClaim;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * Misiones diarias y semanales (v0.6/45, GAP-095). Las cifras salen de `config('stramers.missions')`. RECOGER paga una vez
 * por misión y periodo: las monedas con `Wallet` y el sobre con `PackGifts`, en la misma transacción que el registro.
 */
class Missions
{
    public function __construct(
        private readonly MissionProgress $progress,
        private readonly Wallet $wallet,
        private readonly PackGifts $gifts,
    ) {}

    /**
     * @return array<string, list<array{key: string, title: string, progress: int, target: int, reward: array{coins: int, pack: string|null}, claimed: bool, claimable: bool}>>
     */
    public function for(User $user, ?CarbonImmutable $now = null): array
    {
        $out = [];
        foreach (['daily', 'weekly'] as $scope) {
            $claimed = MissionClaim::where('user_id', $user->id)->where('period', $this->progress->period($scope, $now))
                ->pluck('mission')->all();

            $out[$scope] = array_map(function (array $mission) use ($user, $scope, $now, $claimed) {
                $target = (int) $mission['target'];
                $value = min($target, $this->progress->value($user, $scope, $mission['type'], $now));
                $done = in_array($this->claimKey($scope, $mission['key']), $claimed, true);

                return [
                    'key' => $mission['key'],
                    'title' => $mission['title'],
                    'progress' => $value,
                    'target' => $target,
                    'reward' => ['coins' => (int) ($mission['coins'] ?? 0), 'pack' => $mission['pack'] ?? null],
                    'claimed' => $done,
                    'claimable' => ! $done && $value >= $target,
                ];
            }, config("stramers.missions.{$scope}", []));
        }

        return $out;
    }

    /** Cuándo se renueva cada ámbito (ISO 8601). */
    public function resets(?CarbonImmutable $now = null): array
    {
        return [
            'daily' => $this->progress->resetsAt('daily', $now)->toIso8601String(),
            'weekly' => $this->progress->resetsAt('weekly', $now)->toIso8601String(),
        ];
    }

    /**
     * @throws InvalidArgumentException si la misión no existe.
     * @throws RuntimeException `not_completed` o `already_claimed`; no cambia nada.
     */
    public function claim(User $user, string $key, ?CarbonImmutable $now = null): void
    {
        [$scope, $mission] = $this->find($key);
        $period = $this->progress->period($scope, $now);

        DB::transaction(function () use ($user, $scope, $mission, $period, $now) {
            // El bloqueo del jugador serializa dos RECOGER simultáneos (en SQLite es un no-op).
            User::query()->whereKey($user->id)->lockForUpdate()->value('id');

            if ($this->progress->value($user, $scope, $mission['type'], $now) < (int) $mission['target']) {
                throw new RuntimeException('not_completed');
            }

            try {
                // Savepoint propio: en Postgres una violación de unicidad aborta la transacción en curso.
                DB::transaction(fn () => MissionClaim::create([
                    'user_id' => $user->id,
                    'mission' => $this->claimKey($scope, $mission['key']),
                    'period' => $period,
                    'claimed_at' => now(),
                ]));
            } catch (UniqueConstraintViolationException) {
                throw new RuntimeException('already_claimed');
            }

            $meta = ['mission' => $mission['key'], 'period' => $period];
            if (($coins = (int) ($mission['coins'] ?? 0)) > 0) {
                $this->wallet->credit($user, $coins, CoinReason::MissionReward, $meta);
            }
            if (isset($mission['pack'])) {
                $this->gifts->grant($user, $mission['pack'], "mission:{$scope}:{$mission['key']}:{$period}", 1);
            }
        });
    }

    /** @return array{0: string, 1: array<string, mixed>} */
    private function find(string $key): array
    {
        foreach (['daily', 'weekly'] as $scope) {
            foreach (config("stramers.missions.{$scope}", []) as $mission) {
                if ($mission['key'] === $key) {
                    return [$scope, $mission];
                }
            }
        }

        throw new InvalidArgumentException("Misión desconocida: {$key}");
    }

    private function claimKey(string $scope, string $key): string
    {
        return "{$scope}:{$key}";
    }
}

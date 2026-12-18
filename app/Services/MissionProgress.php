<?php

namespace App\Services;

use App\Models\Card;
use App\Models\GameMatch;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Progreso de las misiones (v0.6/45, GAP-095). No se guarda: se calcula sobre las partidas válidas del jugador terminadas
 * dentro del periodo (contra la IA; las de amigos y el tutorial no cuentan, ADR-0008), así que no hay contador que descuadrar.
 */
class MissionProgress
{
    /** Inicio del periodo (día natural o semana desde el lunes) en la zona de `rewards.timezone`. */
    public function start(string $scope, ?CarbonImmutable $now = null): CarbonImmutable
    {
        $now ??= CarbonImmutable::now();
        $local = $now->setTimezone(config('stramers.rewards.timezone'));

        return $scope === 'weekly' ? $local->startOfWeek() : $local->startOfDay();
    }

    /** Clave del periodo guardada en `mission_claims.period`: la fecha local de su inicio. */
    public function period(string $scope, ?CarbonImmutable $now = null): string
    {
        return $this->start($scope, $now)->format('Y-m-d');
    }

    /** Cuándo se renueva el periodo en curso. */
    public function resetsAt(string $scope, ?CarbonImmutable $now = null): CarbonImmutable
    {
        $start = $this->start($scope, $now);

        return $scope === 'weekly' ? $start->addWeek() : $start->addDay();
    }

    /** Valor de una misión (`type` de `config('stramers.missions')`) en el periodo en curso. */
    public function value(User $user, string $scope, string $type, ?CarbonImmutable $now = null): int
    {
        $start = $this->start($scope, $now);
        $storage = config('app.timezone');
        $matches = GameMatch::valid()->where('user_id', $user->id)
            ->where('finished_at', '>=', $start->setTimezone($storage))
            ->where('finished_at', '<', $this->resetsAt($scope, $now)->setTimezone($storage));

        return match ($type) {
            'matches_played' => $matches->count(),
            'wins' => (clone $matches)->where('result', 'win')->count(),
            'days_played' => $matches->get(['finished_at'])
                ->map(fn (GameMatch $m) => $m->finished_at->setTimezone(config('stramers.rewards.timezone'))->format('Y-m-d'))
                ->unique()->count(),
            'streamers_played' => $this->streamersPlayed($matches->pluck('stats')),
            default => 0,
        };
    }

    /** @param  iterable<int, mixed>  $allStats `matches.stats` de cada partida (JSON o ya decodificado) */
    private function streamersPlayed(iterable $allStats): int
    {
        $played = [];
        foreach ($allStats as $stats) {
            $stats = is_string($stats) ? json_decode($stats, true) : $stats;
            foreach ((array) ($stats['cardsPlayed'] ?? []) as $slug) {
                $played[$slug] = ($played[$slug] ?? 0) + 1;
            }
        }
        if ($played === []) {
            return 0;
        }

        $streamers = Card::whereIn('slug', array_keys($played))->where('category', 'streamer')->pluck('slug');

        return (int) $streamers->sum(fn (string $slug) => $played[$slug]);
    }
}

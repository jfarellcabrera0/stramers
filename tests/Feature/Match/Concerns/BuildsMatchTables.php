<?php

namespace Tests\Feature\Match\Concerns;

use App\Models\GameMatch;
use App\Models\User;
use App\Services\MatchEngine;
use App\Services\StarterKit;

/** Ayudas de los tests de acciones de partida: jugador con kit, partida iniciada, mesas montadas a mano y envío de acciones. */
trait BuildsMatchTables
{
    protected function player(): User
    {
        $user = User::factory()->create();
        app(StarterKit::class)->grant($user);

        return $user->fresh();
    }

    protected function start(User $user): GameMatch
    {
        $this->actingAs($user)->post('/partidas')->assertRedirect();

        return GameMatch::where('user_id', $user->id)->latest('id')->firstOrFail();
    }

    /** @return array<string, mixed> una unidad en mesa, con los campos que crea el motor */
    protected function unit(int $uid, string $slug, int $atk, int $hp, bool $awake = true): array
    {
        return [
            'uid' => $uid, 'id' => $slug, 'name' => $slug, 'category' => 'youtuber', 'rarity' => 'comun', 'token' => false,
            'building' => false, 'atk' => $atk, 'hp' => $hp, 'maxHp' => $hp, 'baseAtk' => $atk, 'baseHp' => $hp,
            'asleep' => ! $awake, 'attacked' => false, 'evade' => 0, 'immune' => 0, 'stun' => false, 'stunned' => false,
            'silenced' => false, 'grefg' => 0,
        ];
    }

    /**
     * Deja la partida en una situación conocida, en el turno del jugador: mano, bits, mesas y viewers de la IA.
     *
     * @param  array<int, string>  $hand
     * @param  array<int, array<string, mixed>>  $mine
     * @param  array<int, array<string, mixed>>  $theirs
     */
    protected function setUpTable(GameMatch $match, array $hand, int $bits, array $mine = [], array $theirs = [], int $aiViewers = 20): GameMatch
    {
        $state = $match->state;
        $state['nextUid'] = 1000;
        $state['cur'] = 0;
        $state['channels'][0]['hand'] = array_map(fn ($slug, $i) => ['cid' => 800 + $i, 'id' => $slug], $hand, array_keys($hand));
        $state['channels'][0]['bits'] = $bits;
        $state['channels'][0]['maxBits'] = max($bits, 1);
        $state['channels'][0]['board'] = $mine;
        $state['channels'][1]['board'] = $theirs;
        $state['channels'][1]['viewers'] = $aiViewers;
        // La apertura de la IA depende de la semilla (puede jugar un lugar o quemar): la mesa conocida parte sin ella.
        $state['stage'] = null;
        $state['tally']['taken'] = [];
        $state['tally']['dealt'] = 0;
        $match->state = $state;
        // La respuesta guardada también cambia: el servidor solo acepta lo que ofreció en `legalActions`.
        $table = app(MatchEngine::class)->view($match->catalog_snapshot, $state);
        $match->last_response = ['seq' => $match->seq, 'events' => [], 'view' => $table['view'], 'legalActions' => $table['legalActions'], 'over' => $table['over']];
        $match->save();

        return $match->fresh();
    }

    /** @param array<string, mixed> $action */
    protected function act(User $user, GameMatch $match, int $seq, array $action)
    {
        return $this->actingAs($user)->postJson("/partidas/{$match->id}/acciones", ['seq' => $seq, 'action' => $action]);
    }
}

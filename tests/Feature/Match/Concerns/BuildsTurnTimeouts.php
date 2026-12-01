<?php

namespace Tests\Feature\Match\Concerns;

use App\Models\GameMatch;
use App\Models\User;
use App\Services\FriendMatchStarter;
use App\Services\MatchEngine;
use App\Services\TurnTimeouts;
use Database\Seeders\CardSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Feature\Friends\Concerns\BuildsInvitations;

/** Ayudas de los tests del tiempo de turno (v0.3/08): partida entre amigos, hora simulada y vencimiento del plazo. */
trait BuildsTurnTimeouts
{
    use BuildsInvitations;
    use BuildsMatchTables;

    protected function setUpTurnTime(): void
    {
        $this->seed(CardSeeder::class);
        RateLimiter::clear('match-actions');
        Carbon::setTestNow('2026-12-01 12:00:00');
    }

    protected function tearDownTurnTime(): void
    {
        Carbon::setTestNow();
    }

    /** @return array{0: GameMatch, 1: User, 2: User} la partida, quien tiene el turno y quien espera */
    protected function friendMatch(): array
    {
        [$a, $b] = [$this->player(), $this->player()];
        $match = app(FriendMatchStarter::class)->start($a, $a->selectedDeck, $b, $b->selectedDeck, $this->invitationBetween($a, $b))->fresh();

        return $match->state['cur'] === 0 ? [$match, $a, $b] : [$match, $b, $a];
    }

    /** Vence el turno actual (o `$turn`) dos segundos después de su plazo. */
    protected function expire(GameMatch $match, ?int $turn = null, bool $afterDeadline = true): void
    {
        $fresh = $match->fresh();
        if ($afterDeadline && $fresh->turn_ends_at !== null) {
            Carbon::setTestNow($fresh->turn_ends_at->copy()->addSeconds(2));
        }
        app(TurnTimeouts::class)->expire($match->id, $turn ?? $fresh->state['turn']);
    }

    /** Pasa un turno de quien lo tenga por agotar el plazo, y el otro jugador pasa el suyo. */
    protected function timeoutThenRivalPasses(GameMatch $match, User $rival): void
    {
        $this->expire($match);
        $this->act($rival, $match, $match->fresh()->seq + 1, ['type' => 'endTurn'])->assertOk();
    }

    /** Deja a `$channel` con el turno, 10 bits y esa mano, y la respuesta guardada de cada canal coherente con el estado. */
    protected function tableFor(GameMatch $match, int $channel, array $hand): GameMatch
    {
        $state = $match->state;
        $state['nextUid'] = 1000;
        $state['cur'] = $channel;
        $state['channels'][$channel]['bits'] = 10;
        $state['channels'][$channel]['maxBits'] = 10;
        $state['channels'][$channel]['hand'] = array_map(fn ($slug, $i) => ['cid' => 800 + $i, 'id' => $slug], $hand, array_keys($hand));
        $match->state = $state;
        $engine = app(MatchEngine::class);
        $match->last_response = ['seq' => $match->seq, 'actor' => 1 - $channel, 'channels' => array_map(
            fn ($c) => ['seq' => $match->seq] + $engine->view($match->catalog_snapshot, $state, $c) + ['events' => []],
            [0, 1]
        )];
        $match->save();

        return $match->fresh();
    }
}

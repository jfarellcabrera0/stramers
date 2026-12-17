<?php

namespace Tests\Feature\Match;

use App\Events\MatchAdvanced;
use App\Models\GameMatch;
use App\Models\User;
use App\Services\FriendMatchStarter;
use App\Services\MatchEngine;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Feature\Friends\Concerns\BuildsInvitations;
use Tests\Feature\Match\Concerns\BuildsMatchTables;
use Tests\TestCase;

/**
 * Escenario compartido en partidas entre amigos (CAP19-F01-AC07), con el Node real y dos canales.
 * El websocket (Reverb) queda simulado con `Event::fake` (pendiente de integración: dos navegadores).
 */
class FriendStageTest extends TestCase
{
    use BuildsInvitations;
    use BuildsMatchTables;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
        RateLimiter::clear('match-actions');
    }

    /** @return array{0: GameMatch, 1: User, 2: User} partida con el escenario activo, quien juega y quien espera */
    private function stagedFriendMatch(): array
    {
        config(['stramers.experiments.stage' => true]);
        [$a, $b] = [$this->player(), $this->player()];
        $match = app(FriendMatchStarter::class)->start($a, $a->selectedDeck, $b, $b->selectedDeck, $this->invitationBetween($a, $b))->fresh();
        $this->assertTrue($match->state['experiments']['stage']);

        $channel = $match->state['cur'];
        $state = $match->state;
        $state['nextUid'] = 1000;
        $state['channels'][$channel]['bits'] = 5;
        $state['channels'][$channel]['maxBits'] = 5;
        $state['channels'][$channel]['hand'] = [['cid' => 800, 'id' => 'andorra']];
        $match->state = $state;
        $engine = app(MatchEngine::class);
        $match->last_response = ['seq' => $match->seq, 'actor' => 1 - $channel, 'channels' => array_map(
            fn ($c) => ['seq' => $match->seq] + $engine->view($match->catalog_snapshot, $state, $c) + ['events' => []],
            [0, 1]
        )];
        $match->save();

        return $channel === 0 ? [$match->fresh(), $a, $b] : [$match->fresh(), $b, $a];
    }

    public function test_ca_p19_f01_a_c07_el_rival_ve_el_escenario_que_juega_el_otro(): void
    {
        Event::fake([MatchAdvanced::class]);
        [$match, $active, $waiting] = $this->stagedFriendMatch();
        $channel = $match->channelOf($active);

        $this->act($active, $match, $match->seq + 1, ['type' => 'play', 'handIndex' => 0, 'targets' => []])->assertOk();

        Event::assertDispatched(MatchAdvanced::class, function (MatchAdvanced $event) use ($channel, $waiting) {
            $this->assertSame('private-player.'.$waiting->id, $event->broadcastOn()->name);
            $step = $event->broadcastWith()['steps'][0];
            $set = collect($step['events'])->firstWhere('type', 'stageSet');
            $this->assertSame(['type' => 'stageSet', 'channel' => $channel, 'card' => 'andorra', 'replaced' => null], $set);
            $this->assertSame(['slug' => 'andorra', 'owner' => $channel], $step['view']['stage']);
            $this->assertArrayHasKey('andorra', $step['view']['cards']);
            $this->assertSame(2, $step['view']['cards']['andorra']['stage']['heal'] ?? null);

            return true;
        });
    }

    public function test_ca_p19_f01_a_c07_el_rival_ve_el_escenario_y_su_dueno(): void
    {
        [$match, $active, $waiting] = $this->stagedFriendMatch();
        $channel = $match->channelOf($active);

        $this->act($active, $match, $match->seq + 1, ['type' => 'play', 'handIndex' => 0, 'targets' => []])->assertOk();

        // Cada canal recibe el mismo escenario y el mismo dueño; «tuyo» sale de comparar con su propio canal.
        $match = $match->fresh();
        foreach ([0, 1] as $c) {
            $view = $match->last_response['channels'][$c]['view'];
            $this->assertSame(['slug' => 'andorra', 'owner' => $channel], $view['stage']);
            $this->assertSame($c === $channel, $view['stage']['owner'] === $c);
            $this->assertSame(2, $view['cards']['andorra']['stage']['heal']);
        }
    }
}

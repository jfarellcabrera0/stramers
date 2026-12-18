<?php

namespace Tests\Feature\Social;

use App\Enums\MatchMode;
use App\Enums\MatchStatus;
use App\Models\Friendship;
use App\Models\GameMatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FriendPresenceTest extends TestCase
{
    use RefreshDatabase;

    private function friendOf(User $me, string $nick, ?\DateTimeInterface $seen): User
    {
        $f = User::factory()->create(['nick' => $nick]);
        $f->forceFill(['last_seen_at' => $seen])->save();
        Friendship::create(['user_id' => $me->id, 'friend_id' => $f->id]);
        Friendship::create(['user_id' => $f->id, 'friend_id' => $me->id]);

        return $f;
    }

    private function listed(User $me): array
    {
        $out = [];
        $this->actingAs($me)->get('/amigos')->assertInertia(function ($page) use (&$out) {
            $out = collect($page->toArray()['props']['friends'])->keyBy('nick')->all();
        });

        return $out;
    }

    public function test_gap095_en_el_menu_si_uso_la_web_hace_poco(): void
    {
        $me = User::factory()->create();
        $this->friendOf($me, 'noctaluna', now()->subSeconds(60));

        $f = $this->listed($me)['noctaluna'];

        $this->assertSame('menu', $f['status']);
        $this->assertNull($f['turn']);
    }

    public function test_gap095_jugando_con_el_turno_de_su_partida_en_curso(): void
    {
        $me = User::factory()->create();
        $pixel = $this->friendOf($me, 'pixelbro', now()->subDay());
        $rival = User::factory()->create();
        $match = new GameMatch;
        $match->forceFill(['user_id' => $pixel->id, 'opponent_id' => $rival->id, 'mode' => MatchMode::Friend, 'status' => MatchStatus::Started, 'turns' => 6, 'seed' => str_repeat('a', 32)]);
        $match->save();

        $f = $this->listed($me)['pixelbro'];

        $this->assertSame('playing', $f['status']);
        $this->assertSame(6, $f['turn']);
    }

    public function test_gap095_desconectado_con_cuando_se_le_vio_por_ultima_vez(): void
    {
        $me = User::factory()->create();
        $seen = now()->subHours(2);
        $this->friendOf($me, 'retrobyte', $seen);
        $this->friendOf($me, 'nuncavisto', null);

        $list = $this->listed($me);

        $this->assertSame('offline', $list['retrobyte']['status']);
        $this->assertSame($seen->toIso8601String(), $list['retrobyte']['lastSeenAt']);
        $this->assertSame('offline', $list['nuncavisto']['status']);
        $this->assertNull($list['nuncavisto']['lastSeenAt']);
    }

    public function test_gap095_las_cifras_salen_de_la_configuracion(): void
    {
        $me = User::factory()->create();
        $this->friendOf($me, 'noctaluna', now()->subSeconds(60));
        config(['stramers.presence.online_seconds' => 30]);

        $this->assertSame('offline', $this->listed($me)['noctaluna']['status']);
    }

    public function test_gap095_usar_la_web_guarda_la_ultima_actividad_una_vez_por_intervalo(): void
    {
        $me = User::factory()->create();

        $this->actingAs($me)->get('/amigos');
        $first = $me->fresh()->last_seen_at;
        $this->assertNotNull($first);

        $this->travel(10)->seconds();
        $this->actingAs($me)->get('/amigos');
        $this->assertTrue($first->eq($me->fresh()->last_seen_at), 'Dentro del intervalo no se vuelve a escribir');

        $this->travel(61)->seconds();
        $this->actingAs($me)->get('/amigos');
        $this->assertTrue($me->fresh()->last_seen_at->gt($first));
    }
}

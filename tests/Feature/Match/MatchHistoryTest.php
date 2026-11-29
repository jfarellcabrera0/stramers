<?php

namespace Tests\Feature\Match;

use App\Models\Deck;
use App\Models\GameMatch;
use App\Models\User;
use App\Services\StarterKit;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class MatchHistoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
        RateLimiter::clear('match');
    }

    private function player(): User
    {
        $user = User::factory()->create();
        app(StarterKit::class)->grant($user);

        return $user->fresh();
    }

    /** @return array<string, mixed> */
    private function payload(User $user, array $overrides = []): array
    {
        return array_merge([
            'result' => 'win',
            'turns' => 15,
            'seed' => random_int(1, 2 ** 31 - 1),
            'deck_id' => $user->decks()->first()->id,
        ], $overrides);
    }

    public function test_ca_p08_f02_a_c01_registra_partida_y_menu_muestra_totales(): void
    {
        $user = $this->player();
        $deck = $user->decks()->sole();

        $this->actingAs($user)->postJson('/partidas', ['result' => 'win', 'turns' => 17, 'seed' => 123456, 'deck_id' => $deck->id])
            ->assertCreated();

        $match = GameMatch::sole();
        $this->assertSame([$user->id, $deck->id, 'win', 17, 123456], [$match->user_id, $match->deck_id, $match->result, $match->turns, $match->seed]);
        $this->assertNotNull($match->created_at);

        foreach ([['win', 1], ['win', 2], ['lose', 3], ['lose', 4], ['draw', 5]] as [$result, $seed]) {
            $this->actingAs($user)->postJson('/partidas', $this->payload($user, ['result' => $result, 'seed' => $seed]))->assertCreated();
        }

        // 3 victorias (la primera y dos más), 2 derrotas y 1 empate.
        $this->actingAs($user)->get('/menu')
            ->assertInertia(fn ($page) => $page->where('record.wins', 3)->where('record.losses', 2));
    }

    public function test_ca_p08_f02_a_c01_un_jugador_sin_partidas_tiene_cero_victorias_y_derrotas(): void
    {
        $this->actingAs($this->player())->get('/menu')
            ->assertInertia(fn ($page) => $page->where('record.wins', 0)->where('record.losses', 0));
    }

    public function test_ca_p08_f02_a_c01_los_totales_son_de_cada_jugador(): void
    {
        $uno = $this->player();
        $dos = $this->player();

        $this->actingAs($uno)->postJson('/partidas', $this->payload($uno, ['seed' => 1]));
        $this->actingAs($uno)->postJson('/partidas', $this->payload($uno, ['seed' => 2]));
        $this->actingAs($dos)->postJson('/partidas', $this->payload($dos, ['result' => 'lose', 'seed' => 3]));

        $this->actingAs($uno)->get('/menu')->assertInertia(fn ($page) => $page->where('record.wins', 2)->where('record.losses', 0));
        $this->actingAs($dos)->get('/menu')->assertInertia(fn ($page) => $page->where('record.wins', 0)->where('record.losses', 1));
    }

    public function test_ca_p08_f02_a_c01_el_jugador_sale_de_la_sesion_no_de_la_peticion(): void
    {
        $user = $this->player();
        $otro = $this->player();

        $this->actingAs($user)->postJson('/partidas', $this->payload($user, ['user_id' => $otro->id]))->assertCreated();

        $this->assertSame($user->id, GameMatch::sole()->user_id);
        $this->assertSame(0, GameMatch::where('user_id', $otro->id)->count());
    }

    public function test_deck_ajeno_404_y_validacion(): void
    {
        $user = $this->player();
        $ajeno = $this->player()->decks()->sole();

        $this->actingAs($user)->postJson('/partidas', $this->payload($user, ['deck_id' => $ajeno->id]))->assertNotFound();
        $this->actingAs($user)->postJson('/partidas', $this->payload($user, ['deck_id' => 999999]))->assertNotFound();
        $this->assertSame(0, GameMatch::count());

        $casos = [
            'resultado inválido' => ['result' => 'ganada'],
            'sin resultado' => ['result' => null],
            '0 turnos' => ['turns' => 0],
            '201 turnos' => ['turns' => 201],
            'turnos no numéricos' => ['turns' => 'muchos'],
            'semilla negativa' => ['seed' => -1],
            'semilla no entera' => ['seed' => 'abc'],
            'semilla enorme' => ['seed' => 2 ** 40],
            'sin mazo' => ['deck_id' => null],
        ];
        foreach ($casos as $caso => $cambio) {
            $this->actingAs($user)->postJson('/partidas', $this->payload($user, $cambio))->assertStatus(422);
            $this->assertSame(0, GameMatch::count(), $caso);
        }

        foreach ([1, 200] as $turns) {
            $this->actingAs($user)->postJson('/partidas', $this->payload($user, ['turns' => $turns, 'seed' => $turns]))->assertCreated();
        }
    }

    public function test_enviar_dos_veces_la_misma_partida_no_la_duplica(): void
    {
        $user = $this->player();
        $payload = $this->payload($user, ['seed' => 777]);

        $this->actingAs($user)->postJson('/partidas', $payload)->assertCreated();
        $this->actingAs($user)->postJson('/partidas', $payload)->assertOk();

        $this->assertSame(1, GameMatch::count());
    }

    public function test_el_endpoint_limita_a_30_peticiones_por_minuto(): void
    {
        $user = $this->player();

        foreach (range(1, 30) as $seed) {
            $this->actingAs($user)->postJson('/partidas', $this->payload($user, ['seed' => $seed]))->assertCreated();
        }

        $this->actingAs($user)->postJson('/partidas', $this->payload($user, ['seed' => 31]))->assertStatus(429);
        $this->assertSame(30, GameMatch::count());
    }

    public function test_borrar_el_mazo_conserva_el_historial_y_borrar_la_cuenta_lo_elimina(): void
    {
        $user = $this->player();
        $this->actingAs($user)->postJson('/partidas', $this->payload($user))->assertCreated();

        $this->actingAs($user)->delete('/mazos/'.$user->decks()->sole()->id);
        $this->assertNull(GameMatch::sole()->deck_id);

        $user->delete();
        $this->assertSame(0, GameMatch::count());
    }

    public function test_registrar_partida_requiere_sesion(): void
    {
        $this->postJson('/partidas', ['result' => 'win', 'turns' => 5, 'seed' => 1, 'deck_id' => 1])->assertUnauthorized();
        $this->assertSame(0, GameMatch::count());
    }

    public function test_la_pagina_de_partida_entrega_el_id_del_mazo_para_el_historial(): void
    {
        $user = $this->player();

        $this->actingAs($user)->get('/partida')
            ->assertInertia(fn ($page) => $page->where('deckId', $user->decks()->sole()->id));
        $this->assertInstanceOf(Deck::class, $user->decks()->sole());
    }
}

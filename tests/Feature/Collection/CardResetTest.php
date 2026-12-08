<?php

namespace Tests\Feature\Collection;

use App\Enums\MatchStatus;
use App\Models\Card;
use App\Models\Friendship;
use App\Models\GameMatch;
use App\Models\Message;
use App\Models\User;
use App\Services\DeckBuilder;
use App\Services\DeckSelector;
use App\Services\StarterKit;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * v0.4/11 (GAP-089): reiniciar la colección de un jugador o de todos. Sin CAP: criterios locales de la unidad.
 */
class CardResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
    }

    /** Un jugador con el kit inicial, cartas de más y dos mazos propios más. */
    private function playerWithExtras(string $nick): User
    {
        $user = User::factory()->create(['nick' => $nick]);
        app(StarterKit::class)->grant($user);

        $extra = Card::whereNotIn('slug', config('stramers.starter_kit'))->where('is_token', false)->limit(5)->pluck('id');
        $user->cards()->syncWithoutDetaching($extra->all());

        $ids = $user->cards()->pluck('cards.id');
        $own = app(DeckBuilder::class)->create($user, 'Mi mazo', $ids->take(20)->all());
        app(DeckBuilder::class)->create($user, 'Otro mazo', $ids->slice(5, 20)->all());
        app(DeckSelector::class)->select($user, $own);

        return $user->fresh();
    }

    /** @return array<int, string> */
    private function kitSlugs(): array
    {
        return config('stramers.starter_kit');
    }

    public function test_v0_4_11_reiniciar_a_un_jugador_por_su_nick_deja_el_kit_y_un_mazo_inicial(): void
    {
        $user = $this->playerWithExtras('ana');
        $this->assertCount(25, $user->cards);
        $this->assertSame(3, $user->decks()->count());

        $this->artisan('stramers:reiniciar-cartas', ['nick' => 'ana'])->assertExitCode(0);

        $user = $user->fresh();
        $this->assertEqualsCanonicalizing($this->kitSlugs(), $user->cards()->pluck('slug')->all());
        $this->assertSame(1, $user->decks()->count());

        $deck = $user->decks()->firstOrFail();
        $this->assertSame(StarterKit::DECK_NAME, $deck->name);
        $this->assertEqualsCanonicalizing($this->kitSlugs(), $deck->cards()->pluck('slug')->all());
        $this->assertSame($deck->id, $user->selected_deck_id);
    }

    /** @return array{0: array<int, string>, 1: int, 2: int} cartas, mazos y filas de card_deck de un jugador */
    private function snapshot(User $user): array
    {
        return [
            $user->cards()->pluck('slug')->sort()->values()->all(),
            $user->decks()->count(),
            DB::table('card_deck')->whereIn('deck_id', $user->decks()->pluck('id'))->count(),
        ];
    }

    private function match(User $user, MatchStatus $status): GameMatch
    {
        $match = new GameMatch;
        $match->user_id = $user->id;
        $match->deck_id = $user->selected_deck_id;
        $match->status = $status;
        $match->seed = bin2hex(random_bytes(16));
        $match->save();

        return $match;
    }

    public function test_v0_4_11_solo_el_jugador_indicado_cambia(): void
    {
        $ana = $this->playerWithExtras('ana');
        $beto = $this->playerWithExtras('beto');
        $antes = $this->snapshot($beto);
        $selected = $beto->selected_deck_id;

        $this->artisan('stramers:reiniciar-cartas', ['nick' => 'ana'])->assertExitCode(0);

        $this->assertSame($antes, $this->snapshot($beto->fresh()));
        $this->assertSame($selected, $beto->fresh()->selected_deck_id);
        $this->assertNotSame($antes, $this->snapshot($ana->fresh()));
    }

    public function test_v0_4_11_se_conserva_monedas_xp_nivel_logros_amistades_mensajes_historial_tutorial_y_rol(): void
    {
        $ana = $this->playerWithExtras('ana');
        $beto = User::factory()->create(['nick' => 'beto']);
        $ana->forceFill(['coins' => 777, 'xp' => 340, 'level' => 4, 'is_admin' => true, 'tutorial_status' => 'completed'])->save();
        DB::table('achievement_user')->insert(['user_id' => $ana->id, 'achievement_slug' => 'primera_victoria']);
        Message::create(['sender_id' => $ana->id, 'recipient_id' => $beto->id, 'body' => 'hola']);
        Friendship::create(['user_id' => $ana->id, 'friend_id' => $beto->id]);
        Friendship::create(['user_id' => $beto->id, 'friend_id' => $ana->id]);
        $finished = $this->match($ana, MatchStatus::Finished);
        $before = $ana->fresh()->only(['coins', 'xp', 'level', 'is_admin', 'tutorial_status']);

        $this->artisan('stramers:reiniciar-cartas', ['nick' => 'ana'])->assertExitCode(0);

        $this->assertEquals($before, $ana->fresh()->only(['coins', 'xp', 'level', 'is_admin', 'tutorial_status']));
        $this->assertSame(1, DB::table('achievement_user')->where('user_id', $ana->id)->count());
        $this->assertSame(1, Message::where('sender_id', $ana->id)->count());
        $this->assertSame(2, Friendship::where('user_id', $ana->id)->orWhere('friend_id', $ana->id)->count());
        $this->assertNull($finished->fresh()->deck_id); // la partida se conserva; su mazo ya no existe
        $this->assertSame(MatchStatus::Finished, $finished->fresh()->status);
    }

    public function test_v0_4_11_todos_con_confirmacion_reinicia_a_todos(): void
    {
        $users = [$this->playerWithExtras('ana'), $this->playerWithExtras('beto')];

        $this->artisan('stramers:reiniciar-cartas', ['--todos' => true])
            ->expectsQuestion('Escribe REINICIAR para confirmar', 'REINICIAR')
            ->assertExitCode(0);

        foreach ($users as $user) {
            $this->assertEqualsCanonicalizing($this->kitSlugs(), $user->cards()->pluck('slug')->all());
            $this->assertSame(1, $user->decks()->count());
        }
    }

    public function test_v0_4_11_todos_con_force_no_pregunta(): void
    {
        $user = $this->playerWithExtras('ana');

        $this->artisan('stramers:reiniciar-cartas', ['--todos' => true, '--force' => true])->assertExitCode(0);

        $this->assertCount(count($this->kitSlugs()), $user->cards()->get());
        $this->assertNotNull($user->fresh()->selected_deck_id);
    }

    public function test_v0_4_11_todos_con_respuesta_en_minusculas_no_toca_nada(): void
    {
        $user = $this->playerWithExtras('ana');
        $antes = $this->snapshot($user);

        $this->artisan('stramers:reiniciar-cartas', ['--todos' => true])
            ->expectsQuestion('Escribe REINICIAR para confirmar', 'reiniciar')
            ->assertFailed();

        $this->assertSame($antes, $this->snapshot($user->fresh()));
    }

    public function test_v0_4_11_todos_con_no_interaction_y_sin_force_no_toca_nada(): void
    {
        $user = $this->playerWithExtras('ana');
        $antes = $this->snapshot($user);

        // Sin el mock de $this->artisan: salida real, como en una ejecución sin terminal.
        $this->assertSame(1, Artisan::call('stramers:reiniciar-cartas', ['--todos' => true, '--no-interaction' => true]));

        $this->assertSame($antes, $this->snapshot($user->fresh()));
    }

    public function test_v0_4_11_simulacro_con_catalogo_sin_sembrar_falla_sin_cambios(): void
    {
        $user = $this->playerWithExtras('ana');
        $antes = $this->snapshot($user);
        Card::where('slug', $this->kitSlugs()[0])->update(['is_token' => true]);

        $this->artisan('stramers:reiniciar-cartas', ['nick' => 'ana', '--dry-run' => true])->assertFailed();

        $this->assertSame($antes, $this->snapshot($user->fresh()));
    }

    public function test_v0_4_11_nick_con_otras_mayusculas_es_error_sin_cambios_y_sugiere_el_nick(): void
    {
        $user = $this->playerWithExtras('ana');
        $antes = $this->snapshot($user);

        $this->artisan('stramers:reiniciar-cartas', ['nick' => 'ANA'])
            ->expectsOutputToContain('¿Quizá «ana»?')
            ->assertFailed();

        $this->assertSame($antes, $this->snapshot($user->fresh()));
    }

    public function test_v0_4_11_nick_con_force_se_reinicia_igual_sin_preguntar(): void
    {
        $user = $this->playerWithExtras('ana');

        $this->artisan('stramers:reiniciar-cartas', ['nick' => 'ana', '--force' => true])->assertExitCode(0);

        $this->assertCount(count($this->kitSlugs()), $user->cards()->get());
    }

    public function test_v0_4_11_todos_sin_confirmar_no_toca_nada(): void
    {
        $user = $this->playerWithExtras('ana');
        $antes = $this->snapshot($user);

        $this->artisan('stramers:reiniciar-cartas', ['--todos' => true])
            ->expectsQuestion('Escribe REINICIAR para confirmar', 'no')
            ->assertFailed();

        $this->assertSame($antes, $this->snapshot($user->fresh()));
    }

    public function test_v0_4_11_todos_con_respuesta_vacia_y_sin_force_no_toca_nada(): void
    {
        $user = $this->playerWithExtras('ana');
        $antes = $this->snapshot($user);

        $this->artisan('stramers:reiniciar-cartas', ['--todos' => true])->expectsQuestion('Escribe REINICIAR para confirmar', '')->assertFailed();

        $this->assertSame($antes, $this->snapshot($user->fresh()));
    }

    public function test_v0_4_11_simulacro_no_escribe_y_cuenta_lo_que_cambiaria(): void
    {
        $user = $this->playerWithExtras('ana');
        $antes = $this->snapshot($user);
        $selected = $user->selected_deck_id;

        $this->artisan('stramers:reiniciar-cartas', ['nick' => 'ana', '--dry-run' => true])
            ->expectsOutputToContain('ana: 25 → 20 cartas, 3 mazos borrados')
            ->assertExitCode(0);

        $this->assertSame($antes, $this->snapshot($user->fresh()));
        $this->assertSame($selected, $user->fresh()->selected_deck_id);
    }

    public function test_v0_4_11_simulacro_de_todos_no_pide_confirmacion_ni_escribe(): void
    {
        $user = $this->playerWithExtras('ana');
        $antes = $this->snapshot($user);

        $this->artisan('stramers:reiniciar-cartas', ['--todos' => true, '--dry-run' => true])->assertExitCode(0);

        $this->assertSame($antes, $this->snapshot($user->fresh()));
    }

    public function test_v0_4_11_nick_desconocido_es_error_sin_cambios(): void
    {
        $user = $this->playerWithExtras('ana');
        $antes = $this->snapshot($user);

        $this->artisan('stramers:reiniciar-cartas', ['nick' => 'ANA_no'])->assertFailed();
        $this->artisan('stramers:reiniciar-cartas', ['nick' => 'an'])->assertFailed(); // exacto, no parcial

        $this->assertSame($antes, $this->snapshot($user->fresh()));
    }

    public function test_v0_4_11_ni_nick_ni_todos_es_error_sin_cambios(): void
    {
        $user = $this->playerWithExtras('ana');
        $antes = $this->snapshot($user);

        $this->artisan('stramers:reiniciar-cartas')->assertFailed();

        $this->assertSame($antes, $this->snapshot($user->fresh()));
    }

    public function test_v0_4_11_nick_y_todos_a_la_vez_es_error_sin_cambios(): void
    {
        $user = $this->playerWithExtras('ana');
        $antes = $this->snapshot($user);

        $this->artisan('stramers:reiniciar-cartas', ['nick' => 'ana', '--todos' => true, '--force' => true])->assertFailed();

        $this->assertSame($antes, $this->snapshot($user->fresh()));
    }

    public function test_v0_4_11_si_falla_el_kit_no_se_cambia_nada_de_ese_jugador(): void
    {
        $user = $this->playerWithExtras('ana');
        $antes = $this->snapshot($user);
        $selected = $user->selected_deck_id;
        // Catálogo sin sembrar por completo: falta una carta del kit (fuera del kit de ana no hay nada que perder).
        Card::where('slug', $this->kitSlugs()[0])->update(['is_token' => true]);

        $this->artisan('stramers:reiniciar-cartas', ['nick' => 'ana'])->assertFailed();

        $this->assertSame($antes, $this->snapshot($user->fresh()));
        $this->assertSame($selected, $user->fresh()->selected_deck_id);
    }

    public function test_v0_4_11_repetir_el_reinicio_da_el_mismo_estado(): void
    {
        $user = $this->playerWithExtras('ana');

        $this->artisan('stramers:reiniciar-cartas', ['nick' => 'ana'])->assertExitCode(0);
        $primero = $this->snapshot($user->fresh());
        $this->artisan('stramers:reiniciar-cartas', ['nick' => 'ana'])->assertExitCode(0);

        $this->assertSame($primero, $this->snapshot($user->fresh()));
        $this->assertSame(StarterKit::DECK_NAME, $user->decks()->firstOrFail()->name);
        $this->assertNotNull($user->fresh()->selected_deck_id);
    }

    public function test_v0_4_11_partida_en_curso_sigue_y_queda_anotada(): void
    {
        $user = $this->playerWithExtras('ana');
        $match = $this->match($user, MatchStatus::Started);

        $this->artisan('stramers:reiniciar-cartas', ['nick' => 'ana'])
            ->expectsOutputToContain('ana: tiene una partida en curso')
            ->assertExitCode(0);

        $this->assertSame(MatchStatus::Started, $match->fresh()->status);
        $this->assertSame(1, $user->decks()->count());
    }

    public function test_v0_4_11_partida_en_curso_de_amigos_avisa_tambien_al_rival(): void
    {
        $ana = $this->playerWithExtras('ana');
        $beto = $this->playerWithExtras('beto');
        $match = $this->match($ana, MatchStatus::Started);
        $match->opponent_id = $beto->id;
        $match->save();

        $this->artisan('stramers:reiniciar-cartas', ['nick' => 'beto'])
            ->expectsOutputToContain('beto: tiene una partida en curso')
            ->assertExitCode(0);

        $this->assertSame(MatchStatus::Started, $match->fresh()->status);
    }
}

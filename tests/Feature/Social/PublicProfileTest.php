<?php

namespace Tests\Feature\Social;

use App\Models\Card;
use App\Models\Friendship;
use App\Models\GameMatch;
use App\Models\User;
use App\Services\Progression;
use Database\Seeders\CardSeeder;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PublicProfileTest extends TestCase
{
    use RefreshDatabase;

    /** Claves exactas de la prop `profile`: añadir un dato más (privado o no) pone el test en rojo (CAP15-F01-AC03). */
    private const PROFILE_KEYS = ['achievements', 'collection', 'joined_at', 'level', 'nick', 'own', 'record', 'unlocked_count'];

    private const ACHIEVEMENT_KEYS = ['description', 'icon', 'name', 'slug', 'unlocked_at'];

    private function match(User $user, string $difficulty, string $result, string $status = 'finished', ?array $last = ['result' => 'x']): void
    {
        static $seed = 1;
        GameMatch::forceCreate([
            'user_id' => $user->id, 'result' => $result, 'turns' => 5, 'seed' => $seed++,
            'status' => $status, 'difficulty' => $difficulty, 'last_response' => $last === null ? null : json_encode($last),
        ]);
    }

    private function profile(User $viewer, string $nick)
    {
        return $this->actingAs($viewer)->get('/jugadores/'.$nick);
    }

    private function befriend(User $a, User $b): void
    {
        Friendship::create(['user_id' => $a->id, 'friend_id' => $b->id]);
        Friendship::create(['user_id' => $b->id, 'friend_id' => $a->id]);
    }

    public function test_cap15_f01_ac03_no_expone_email_monedas_mazos_ni_admin(): void
    {
        $viewer = User::factory()->create(['nick' => 'espia']);
        $target = User::factory()->create(['nick' => 'Ana_TV', 'email' => 'secreto@example.com', 'is_admin' => true]);
        DB::table('users')->where('id', $target->id)->update(['coins' => 4321]);
        DB::table('achievement_user')->insert(['user_id' => $target->id, 'achievement_slug' => 'primera_victoria', 'unlocked_at' => '2026-11-20 10:00:00']);

        $response = $this->profile($viewer, 'Ana_TV')->assertOk();

        $response->assertInertia(fn ($page) => $page->component('Profile/Public')->has('profile'));
        $profile = $response->viewData('page')['props']['profile'];

        $keys = array_keys($profile);
        sort($keys);
        $this->assertSame(self::PROFILE_KEYS, $keys, 'Claves exactas de profile');
        $achievementKeys = array_keys($profile['achievements'][0]);
        sort($achievementKeys);
        $this->assertSame(self::ACHIEVEMENT_KEYS, $achievementKeys, 'Claves exactas de cada logro');
        $recordKeys = array_keys($profile['record']);
        sort($recordKeys);
        $this->assertSame(['easy', 'hard', 'normal'], $recordKeys);
        $this->assertSame(['owned', 'total'], array_keys($profile['collection']));

        // Ni el cuerpo de la página (props de Inertia incluidas) contiene los datos privados del jugador visto.
        $body = $response->getContent();
        foreach (['secreto@example.com', '4321'] as $secret) {
            $this->assertStringNotContainsString($secret, $body, "El perfil filtra {$secret}");
        }
        $this->assertStringNotContainsString('is_admin&quot;:true', $body);
    }

    public function test_cap15_f01_ac01_perfil_propio_y_de_amigo_con_campos(): void
    {
        $ana = User::factory()->create(['nick' => 'Ana_TV']);
        $luis = User::factory()->create(['nick' => 'luis99']);
        $this->befriend($ana, $luis);
        DB::table('users')->where('id', $luis->id)->update(['xp' => 250]);
        $this->match($luis, 'easy', 'win');
        $this->match($luis, 'easy', 'win');
        $this->match($luis, 'easy', 'lose');
        $this->match($luis, 'hard', 'win');
        $this->match($luis, 'hard', 'draw');
        $this->match($luis, 'normal', 'lose', 'abandoned'); // abandonada: no cuenta
        $this->match($luis, 'normal', 'win', 'finished', null); // heredada de v0.1: no cuenta
        $this->match($luis, 'normal', 'win', 'started'); // en curso: no cuenta
        $this->seed(CardSeeder::class);
        $luis->cards()->attach(Card::where('is_token', false)->limit(2)->pluck('id'));
        DB::table('achievement_user')->insert(['user_id' => $luis->id, 'achievement_slug' => 'primera_victoria', 'unlocked_at' => '2026-11-20 10:00:00']);
        $level = app(Progression::class)->levelFor(250);

        $this->profile($ana, 'luis99')->assertOk()->assertInertia(fn ($page) => $page
            ->component('Profile/Public')
            ->where('profile.nick', 'luis99')
            ->where('profile.own', false)
            ->where('profile.level', $level)
            ->where('profile.joined_at', $luis->created_at->toIso8601String())
            ->where('profile.record.easy', ['wins' => 2, 'losses' => 1])
            ->where('profile.record.normal', ['wins' => 0, 'losses' => 0])
            ->where('profile.record.hard', ['wins' => 1, 'losses' => 0])
            ->where('profile.collection', ['owned' => 2, 'total' => Card::where('is_token', false)->count()])
            ->where('profile.unlocked_count', 1)
            ->has('profile.achievements', 1)
            ->where('profile.achievements.0.slug', 'primera_victoria')
            ->where('profile.achievements.0.unlocked_at', '2026-11-20T10:00:00+00:00'));

        $this->profile($luis, 'luis99')->assertInertia(fn ($page) => $page->where('profile.own', true));
    }

    public function test_cap15_f01_ac01_las_rutas_de_enlace_existen_para_menu_y_amigos(): void
    {
        $ana = User::factory()->create(['nick' => 'Ana_TV']);
        $luis = User::factory()->create(['nick' => 'luis99']);
        $this->befriend($ana, $luis);

        // Menu.vue ('Mi perfil') y Friends/Index.vue enlazan con route('players.show', nick).
        $this->assertSame('/jugadores/luis99', route('players.show', 'luis99', false));
        $this->actingAs($ana)->get('/amigos')->assertInertia(fn ($page) => $page->where('friends.0.nick', 'luis99'));
        $this->actingAs($ana)->get('/menu')->assertInertia(fn ($page) => $page->where('auth.user.nick', 'Ana_TV'));
    }

    public function test_cap15_f01_ac02_busqueda_por_nick_y_404_igual_si_no_visible_o_inexistente(): void
    {
        $ana = User::factory()->create(['nick' => 'Ana_TV']);
        User::factory()->create(['nick' => 'Luis99']);

        // Sin distinguir mayúsculas; el nick que sale es el guardado.
        $this->profile($ana, 'luis99')->assertOk()->assertInertia(fn ($page) => $page->where('profile.nick', 'Luis99'));

        // Inexistente y con caracteres raros: el mismo 404, con el mismo cuerpo.
        $missing = $this->profile($ana, 'nadie_existe');
        $missing->assertNotFound();
        foreach (['..%2Fetc', 'a%20b', '%3Cscript%3E', str_repeat('a', 300), '%C3%B1and%C3%BA', "x'--", '%00', 'ab'] as $weird) {
            $r = $this->profile($ana, $weird);
            $r->assertNotFound();
            $this->assertSame($missing->getContent(), $r->getContent(), "Cuerpo distinto para {$weird}");
        }

        // UTF-8 inválido: lo rechaza el framework antes de la ruta (400), igual exista o no el nick.
        $this->profile($ana, '%FF%FE')->assertStatus(400);

        // Sin sesión no se ve nada, exista el nick o no: se pide iniciar sesión.
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->get('/jugadores/Luis99')->assertRedirect('/login');
        $this->get('/jugadores/nadie_existe')->assertRedirect('/login');
    }

    public function test_cap15_f01_ac02_politica_denegada_da_el_mismo_404(): void
    {
        $ana = User::factory()->create(['nick' => 'Ana_TV']);
        User::factory()->create(['nick' => 'Luis99']);
        $missing = $this->profile($ana, 'nadie_existe');

        // Si la visibilidad de OQ-016 cambiara y la política denegara, la respuesta sigue siendo la misma 404.
        Gate::define('view-profile', fn () => Response::denyAsNotFound());
        $denied = $this->profile($ana, 'Luis99');

        $denied->assertNotFound();
        $this->assertSame($missing->getContent(), $denied->getContent());
    }

    public function test_cap15_f01_ac02_limite_de_60_busquedas_por_minuto(): void
    {
        $ana = User::factory()->create();
        for ($i = 0; $i < 60; $i++) {
            $this->profile($ana, 'nadie_existe')->assertNotFound();
        }
        $this->profile($ana, 'nadie_existe')->assertStatus(429);
    }

    public function test_cap15_f01_ac01_un_logro_que_ya_no_esta_en_el_catalogo_no_rompe_ni_cuenta(): void
    {
        $ana = User::factory()->create(['nick' => 'Ana_TV']);
        DB::table('achievement_user')->insert([
            ['user_id' => $ana->id, 'achievement_slug' => 'primera_victoria', 'unlocked_at' => '2026-11-20 10:00:00'],
            ['user_id' => $ana->id, 'achievement_slug' => 'logro_que_ya_no_existe', 'unlocked_at' => '2026-11-21 10:00:00'],
        ]);

        $this->profile($ana, 'Ana_TV')->assertOk()->assertInertia(fn ($page) => $page
            ->where('profile.unlocked_count', 1)
            ->has('profile.achievements', 1));
    }

    public function test_cap15_f01_ac03_la_pagina_no_usa_v_html(): void
    {
        $this->assertStringNotContainsString('v-html', file_get_contents(resource_path('js/Pages/Profile/Public.vue')));
    }
}

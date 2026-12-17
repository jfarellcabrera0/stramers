<?php

namespace Tests\Feature\Social;

use App\Models\Card;
use App\Models\Friendship;
use App\Models\GameMatch;
use App\Models\User;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Perfil como tarjeta de jugador (v0.6/33, CAP23, GAP-095). */
class PlayerCardTest extends TestCase
{
    use RefreshDatabase;

    private function match(User $user, string $result, string $status = 'finished'): void
    {
        static $seed = 5000;
        GameMatch::forceCreate([
            'user_id' => $user->id, 'result' => $result, 'turns' => 5, 'seed' => $seed++,
            'status' => $status, 'difficulty' => 'easy', 'last_response' => json_encode(['result' => 'x']),
        ]);
    }

    public function test_cap23_cifras_partidas_victorias_porcentaje_y_racha(): void
    {
        $viewer = User::factory()->create();
        $p = User::factory()->create(['nick' => 'luis99']);
        foreach (['lose', 'win', 'win', 'draw', 'win', 'win', 'win'] as $r) {
            $this->match($p, $r);
        }
        $this->match($p, 'win', 'abandoned'); // no cuenta

        $this->actingAs($viewer)->get('/jugadores/luis99')->assertInertia(fn ($page) => $page
            ->where('profile.stats', ['played' => 7, 'wins' => 5, 'win_rate' => 71, 'streak' => 3]));
    }

    public function test_cap23_cifras_sin_partidas_son_cero(): void
    {
        $viewer = User::factory()->create(['nick' => 'nuevo']);
        $this->actingAs($viewer)->get('/jugadores/nuevo')->assertInertia(fn ($page) => $page
            ->where('profile.stats', ['played' => 0, 'wins' => 0, 'win_rate' => 0, 'streak' => 0]));
    }

    public function test_cap23_favoritas_se_guardan_y_un_amigo_las_ve(): void
    {
        $this->seed(CardSeeder::class);
        $ana = User::factory()->create(['nick' => 'Ana_TV']);
        $luis = User::factory()->create(['nick' => 'luis99']);
        Friendship::create(['user_id' => $ana->id, 'friend_id' => $luis->id]);
        Friendship::create(['user_id' => $luis->id, 'friend_id' => $ana->id]);
        $cards = Card::where('is_token', false)->limit(4)->get();
        $luis->cards()->attach($cards->pluck('id'));

        $slugs = $cards->take(3)->pluck('slug')->all();
        $this->actingAs($luis)->put('/favoritas', ['cards' => $slugs])->assertSessionHasNoErrors();

        $this->actingAs($ana)->get('/jugadores/luis99')->assertInertia(fn ($page) => $page
            ->has('profile.favorites', 3)
            ->where('profile.favorites.0.slug', $slugs[0])
            ->where('profile.owned_cards', [])); // un amigo no recibe la colección

        $this->actingAs($luis)->get('/jugadores/luis99')->assertInertia(fn ($page) => $page->has('profile.owned_cards', 4));

        // Reemplaza, no acumula.
        $this->actingAs($luis)->put('/favoritas', ['cards' => [$slugs[2]]])->assertSessionHasNoErrors();
        $this->assertSame(1, DB::table('favorite_cards')->where('user_id', $luis->id)->count());
    }

    public function test_cap23_favoritas_maximo_3_y_solo_cartas_que_tiene(): void
    {
        $this->seed(CardSeeder::class);
        $luis = User::factory()->create(['nick' => 'luis99']);
        $cards = Card::where('is_token', false)->limit(5)->get();
        $luis->cards()->attach($cards->take(4)->pluck('id'));

        $this->actingAs($luis)->put('/favoritas', ['cards' => $cards->take(4)->pluck('slug')->all()])->assertSessionHasErrors('cards');
        $this->actingAs($luis)->put('/favoritas', ['cards' => [$cards[4]->slug]])->assertSessionHasErrors('cards.0');
        $this->actingAs($luis)->put('/favoritas', ['cards' => [$cards[0]->slug, $cards[0]->slug]])->assertSessionHasErrors();
        $this->assertSame(0, DB::table('favorite_cards')->count());
    }

    public function test_cap23_insignias_conseguidas_y_pendientes_con_candado(): void
    {
        $viewer = User::factory()->create();
        $p = User::factory()->create(['nick' => 'luis99']);
        DB::table('achievement_user')->insert(['user_id' => $p->id, 'achievement_slug' => 'primera_victoria', 'unlocked_at' => '2026-11-20 10:00:00']);

        $this->actingAs($viewer)->get('/jugadores/luis99')->assertInertia(function ($page) {
            $badges = collect($page->toArray()['props']['profile']['badges']);
            $this->assertGreaterThan(1, $badges->count());
            $this->assertTrue($badges->firstWhere('slug', 'primera_victoria')['unlocked']);
            $this->assertSame($badges->count() - 1, $badges->where('unlocked', false)->count());
        });
    }
}

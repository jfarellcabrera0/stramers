<?php

namespace Tests\Feature\Social;

use App\Models\FriendRequest;
use App\Models\Friendship;
use App\Models\User;
use App\Services\Friends;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;
use Tests\TestCase;

class RespondRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear('friend-requests');
    }

    private function player(string $nick): User
    {
        return User::factory()->create(['nick' => $nick]);
    }

    /** Solicitud pendiente de `$from` a `$to`. */
    private function pending(User $from, User $to): FriendRequest
    {
        return FriendRequest::create(['sender_id' => $from->id, 'recipient_id' => $to->id]);
    }

    public function test_ca_p09_f01_a_c03_aceptar_crea_amistad_en_ambos_sentidos(): void
    {
        $ana = $this->player('Ana_TV');
        $luis = $this->player('luis99');
        $request = $this->pending($ana, $luis);

        $this->actingAs($luis)->post("/amigos/solicitudes/{$request->id}/aceptar")->assertRedirect('/amigos');

        $this->assertSame(2, Friendship::count());
        $this->assertTrue(Friendship::where('user_id', $ana->id)->where('friend_id', $luis->id)->exists());
        $this->assertTrue(Friendship::where('user_id', $luis->id)->where('friend_id', $ana->id)->exists());
        $this->assertNull(FriendRequest::find($request->id), 'La solicitud se borra');

        $friends = app(Friends::class);
        $this->assertTrue($friends->areFriends($ana, $luis));
        $this->assertTrue($friends->areFriends($luis, $ana));

        // Los dos jugadores aparecen en la lista de amigos del otro.
        $this->actingAs($ana)->get('/amigos')->assertInertia(fn ($page) => $page->where('friends.0.nick', 'luis99')->has('friends', 1));
        $this->actingAs($luis)->get('/amigos')->assertInertia(fn ($page) => $page->where('friends.0.nick', 'Ana_TV')->has('friends', 1));
    }

    public function test_ca_p09_f01_a_c03_la_amistad_no_existe_hasta_que_se_acepta(): void
    {
        $ana = $this->player('Ana_TV');
        $luis = $this->player('luis99');

        // Error 9 de V2: addFriend creaba la amistad sin aceptación.
        $this->actingAs($ana)->post('/amigos/solicitudes', ['nick' => 'luis99']);

        $this->assertSame(0, Friendship::count());
        $this->assertFalse(app(Friends::class)->areFriends($ana, $luis));
    }

    public function test_ca_p09_f01_a_c04_rechazar_borra_y_no_crea_amistad(): void
    {
        $ana = $this->player('Ana_TV');
        $luis = $this->player('luis99');
        $request = $this->pending($ana, $luis);

        $this->actingAs($luis)->post("/amigos/solicitudes/{$request->id}/rechazar")->assertRedirect('/amigos');

        $this->assertNull(FriendRequest::find($request->id));
        $this->assertSame(0, Friendship::count());
        $this->assertFalse(app(Friends::class)->areFriends($ana, $luis));
        $this->actingAs($luis)->get('/amigos')->assertInertia(fn ($page) => $page->has('pending', 0)->has('friends', 0));

        // Rechazada, se puede volver a enviar otra solicitud.
        $this->actingAs($ana)->post('/amigos/solicitudes', ['nick' => 'luis99'])->assertSessionHasNoErrors();
    }

    public function test_ca_p09_f02_a_c01_lista_amigos_y_pendientes_recibidas(): void
    {
        $yo = $this->player('yo_mismo');
        $zoe = $this->player('zoe_gg');
        $ana = $this->player('ana_tv');
        $pepe = $this->player('pepe_xx');
        $luis = $this->player('luis99');
        $ajeno = $this->player('ajeno');

        foreach ([$zoe, $ana] as $amigo) {
            Friendship::create(['user_id' => $yo->id, 'friend_id' => $amigo->id]);
            Friendship::create(['user_id' => $amigo->id, 'friend_id' => $yo->id]);
        }
        $this->pending($pepe, $yo);
        $this->pending($luis, $yo);
        $this->pending($yo, $ajeno); // enviada por mí: no es una pendiente recibida
        $this->pending($ajeno, $zoe); // de otros: no se ve

        $this->actingAs($yo)->get('/amigos')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Friends/Index')
                ->where('friends', fn ($f) => collect($f)->pluck('nick')->all() === ['ana_tv', 'zoe_gg'])
                ->where('pending', fn ($p) => collect($p)->pluck('nick')->sort()->values()->all() === ['luis99', 'pepe_xx'])
                ->has('pending.0', fn ($item) => $item->hasAll(['id', 'nick'])->etc()));
    }

    public function test_ca_p09_f02_a_c01_las_listas_solo_exponen_el_nick_y_el_estado(): void
    {
        $yo = $this->player('yo_mismo');
        $ana = $this->player('ana_tv');
        Friendship::create(['user_id' => $yo->id, 'friend_id' => $ana->id]);
        $this->pending($this->player('pepe_xx'), $yo);

        $this->actingAs($yo)->get('/amigos')->assertInertia(function ($page) use ($ana) {
            $props = $page->toArray()['props'];
            $this->assertEqualsCanonicalizing(['id', 'nick', 'status', 'turn', 'lastSeenAt'], array_keys($props['friends'][0])); // estado en línea: v0.6/48
            $this->assertEqualsCanonicalizing(['id', 'nick'], array_keys($props['pending'][0]));
            $this->assertStringNotContainsString($ana->email, json_encode($props));
        });
    }

    public function test_solo_destinatario_responde_404(): void
    {
        $ana = $this->player('Ana_TV');
        $luis = $this->player('luis99');
        $intruso = $this->player('intruso');
        $request = $this->pending($ana, $luis);

        foreach ([$ana, $intruso] as $quien) { // el que la envió y un tercero
            foreach (['aceptar', 'rechazar'] as $accion) {
                $this->actingAs($quien)->post("/amigos/solicitudes/{$request->id}/{$accion}")->assertNotFound();
            }
        }
        $this->actingAs($luis)->post('/amigos/solicitudes/999999/aceptar')->assertNotFound();

        $this->assertNotNull(FriendRequest::find($request->id), 'La solicitud sigue pendiente');
        $this->assertSame(0, Friendship::count());
    }

    public function test_aceptar_dos_veces_no_duplica_la_amistad(): void
    {
        $ana = $this->player('Ana_TV');
        $luis = $this->player('luis99');
        $request = $this->pending($ana, $luis);

        $this->actingAs($luis)->post("/amigos/solicitudes/{$request->id}/aceptar")->assertRedirect('/amigos');
        $this->actingAs($luis)->post("/amigos/solicitudes/{$request->id}/aceptar")->assertNotFound();

        $this->assertSame(2, Friendship::count());
    }

    public function test_aceptar_es_atomico(): void
    {
        $ana = $this->player('Ana_TV');
        $luis = $this->player('luis99');
        $request = $this->pending($ana, $luis);

        // Falla al crear el segundo sentido: no debe quedar ni medio amigo ni la solicitud borrada.
        $creadas = 0;
        Friendship::creating(function () use (&$creadas) {
            if (++$creadas === 2) {
                throw new RuntimeException('fallo forzado');
            }
        });

        try {
            app(Friends::class)->accept($request, $luis);
            $this->fail('Debía fallar');
        } catch (RuntimeException) {
            // esperado
        }

        $this->assertSame(0, Friendship::count());
        $this->assertNotNull(FriendRequest::find($request->id));
    }

    public function test_una_vez_amigos_no_se_puede_enviar_otra_solicitud(): void
    {
        $ana = $this->player('Ana_TV');
        $luis = $this->player('luis99');
        $request = $this->pending($ana, $luis);
        $this->actingAs($luis)->post("/amigos/solicitudes/{$request->id}/aceptar");

        $this->actingAs($ana)->post('/amigos/solicitudes', ['nick' => 'luis99'])->assertSessionHasErrors(['nick' => 'Ya sois amigos']);
    }

    public function test_la_pareja_de_amistad_es_unica_y_se_borra_con_la_cuenta(): void
    {
        $ana = $this->player('Ana_TV');
        $luis = $this->player('luis99');
        Friendship::create(['user_id' => $ana->id, 'friend_id' => $luis->id]);
        Friendship::create(['user_id' => $luis->id, 'friend_id' => $ana->id]);

        try {
            // En transacción: en Postgres la violación aborta la transacción del test (GAP-037).
            DB::transaction(fn () => Friendship::create(['user_id' => $ana->id, 'friend_id' => $luis->id]));
            $this->fail('Debía fallar');
        } catch (QueryException) {
            // índice único
        }

        $luis->delete();
        $this->assertSame(0, Friendship::count());
    }

    public function test_responder_requiere_sesion(): void
    {
        $request = $this->pending($this->player('Ana_TV'), $this->player('luis99'));

        $this->post("/amigos/solicitudes/{$request->id}/aceptar")->assertRedirect('/login');
        $this->post("/amigos/solicitudes/{$request->id}/rechazar")->assertRedirect('/login');
        $this->assertNotNull(FriendRequest::find($request->id));
    }
}

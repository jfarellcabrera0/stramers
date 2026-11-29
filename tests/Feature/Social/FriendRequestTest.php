<?php

namespace Tests\Feature\Social;

use App\Models\FriendRequest;
use App\Models\Friendship;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class FriendRequestTest extends TestCase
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

    private function send(User $from, string $nick)
    {
        return $this->actingAs($from)->post('/amigos/solicitudes', ['nick' => $nick]);
    }

    public function test_ca_p09_f01_a_c01_solicitud_notifica_al_destinatario(): void
    {
        $ana = $this->player('Ana_TV');
        $luis = $this->player('luis99');

        $this->send($ana, 'luis99')->assertSessionHasNoErrors()->assertRedirect('/amigos');

        $request = FriendRequest::sole();
        $this->assertSame([$ana->id, $luis->id], [$request->sender_id, $request->recipient_id]);

        $notification = $luis->notifications()->sole();
        $this->assertSame([
            'kind' => 'friend_request',
            'actor_nick' => 'Ana_TV',
            'text' => 'Ana_TV quiere ser tu amigo',
            'url' => '/amigos',
        ], $notification->data);
        $this->assertNull($notification->read_at);
        $this->assertCount(0, $ana->notifications, 'El que envía no recibe nada');
    }

    public function test_ca_p09_f01_a_c01_el_nick_no_distingue_mayusculas(): void
    {
        $ana = $this->player('Ana_TV');
        $luis = $this->player('Luis99');

        $this->send($ana, 'LUIS99')->assertSessionHasNoErrors();

        $this->assertSame($luis->id, FriendRequest::sole()->recipient_id);
    }

    public function test_ca_p09_f01_a_c01_el_remitente_sale_de_la_sesion_no_de_la_peticion(): void
    {
        $ana = $this->player('Ana_TV');
        $luis = $this->player('luis99');
        $otro = $this->player('otro_jugador');

        $this->actingAs($ana)->post('/amigos/solicitudes', ['nick' => 'luis99', 'sender_id' => $otro->id, 'recipient_id' => $otro->id]);

        $request = FriendRequest::sole();
        $this->assertSame([$ana->id, $luis->id], [$request->sender_id, $request->recipient_id]);
    }

    public function test_ca_p09_f01_a_c02_rechaza_a_si_mismo_inexistente_ya_amigo_y_pendiente(): void
    {
        $ana = $this->player('Ana_TV');
        $luis = $this->player('luis99');
        $eva = $this->player('eva_gg');
        $max = $this->player('max_pro');

        // 1. A uno mismo (sin distinguir mayúsculas).
        $this->send($ana, 'ana_tv')->assertSessionHasErrors(['nick' => 'No puedes enviarte una solicitud a ti mismo']);

        // 2. A un nick que no existe.
        $this->send($ana, 'nadie')->assertSessionHasErrors(['nick' => 'No existe ningún jugador con ese nick']);

        // 3. A alguien que ya es amigo.
        Friendship::create(['user_id' => $ana->id, 'friend_id' => $luis->id]);
        Friendship::create(['user_id' => $luis->id, 'friend_id' => $ana->id]);
        $this->send($ana, 'luis99')->assertSessionHasErrors(['nick' => 'Ya sois amigos']);
        $this->send($luis, 'Ana_TV')->assertSessionHasErrors(['nick' => 'Ya sois amigos']);

        // 4. Con otra solicitud pendiente entre los dos, en cualquiera de los dos sentidos.
        $this->send($ana, 'eva_gg')->assertSessionHasNoErrors();
        $this->send($ana, 'eva_gg')->assertSessionHasErrors(['nick' => 'Ya hay una solicitud pendiente entre vosotros']);
        $this->send($eva, 'Ana_TV')->assertSessionHasErrors(['nick' => 'Ya hay una solicitud pendiente entre vosotros']);

        // Nada de lo rechazado crea solicitudes ni notificaciones.
        $this->assertSame(1, FriendRequest::count());
        $this->assertCount(1, $eva->notifications);
        $this->assertCount(0, $ana->notifications);
        $this->assertCount(0, $max->notifications);
        $this->assertCount(0, $luis->notifications);
    }

    public function test_ca_p09_f01_a_c02_nick_vacio_o_con_formato_invalido(): void
    {
        $ana = $this->player('Ana_TV');

        foreach (['', '   ', str_repeat('a', 21), 'nick raro!'] as $nick) {
            $this->send($ana, $nick)->assertSessionHasErrors('nick');
        }
        $this->assertSame(0, FriendRequest::count());
    }

    public function test_la_pareja_de_solicitud_es_unica_en_la_base_de_datos(): void
    {
        $ana = $this->player('Ana_TV');
        $luis = $this->player('luis99');
        FriendRequest::create(['sender_id' => $ana->id, 'recipient_id' => $luis->id]);

        $this->expectException(QueryException::class);
        FriendRequest::create(['sender_id' => $ana->id, 'recipient_id' => $luis->id]);
    }

    public function test_el_envio_de_solicitudes_esta_limitado(): void
    {
        $ana = $this->player('Ana_TV');
        foreach (range(1, 21) as $i) {
            $this->player("jugador_{$i}");
        }

        foreach (range(1, 20) as $i) {
            $this->send($ana, "jugador_{$i}")->assertSessionHasNoErrors();
        }

        $this->send($ana, 'jugador_21')->assertStatus(429);
        $this->assertSame(20, FriendRequest::count());
    }

    public function test_borrar_la_cuenta_borra_sus_solicitudes(): void
    {
        $ana = $this->player('Ana_TV');
        $luis = $this->player('luis99');
        $this->send($ana, 'luis99');

        $luis->delete();

        $this->assertSame(0, FriendRequest::count());
    }

    public function test_ca_p01_f02_a_c02_amigos_redirige_a_login_sin_sesion(): void
    {
        $this->get('/amigos')->assertRedirect('/login');
        $this->post('/amigos/solicitudes', ['nick' => 'x'])->assertRedirect('/login');
    }

    public function test_la_pantalla_de_amigos_se_abre(): void
    {
        $this->actingAs($this->player('Ana_TV'))->get('/amigos')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Friends/Index'));
    }
}

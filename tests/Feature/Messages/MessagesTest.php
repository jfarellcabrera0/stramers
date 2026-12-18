<?php

namespace Tests\Feature\Messages;

use App\Models\FriendRequest;
use App\Models\Friendship;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class MessagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear('messages');
    }

    private function player(string $nick): User
    {
        return User::factory()->create(['nick' => $nick]);
    }

    private function befriend(User $a, User $b): void
    {
        Friendship::create(['user_id' => $a->id, 'friend_id' => $b->id]);
        Friendship::create(['user_id' => $b->id, 'friend_id' => $a->id]);
    }

    /** @return array{0: User, 1: User} dos amigos */
    private function friends(string $a = 'Ana_TV', string $b = 'luis99'): array
    {
        $x = $this->player($a);
        $y = $this->player($b);
        $this->befriend($x, $y);

        return [$x, $y];
    }

    public function test_ca_p10_f02_a_c02_a_no_amigo_403(): void
    {
        $ana = $this->player('Ana_TV');
        $luis = $this->player('luis99');

        $this->actingAs($ana)->post('/mensajes/luis99', ['body' => 'hola'])->assertForbidden();

        $this->assertSame(0, Message::count());
        $this->assertSame(0, $luis->notifications()->count(), 'Tampoco se notifica');
    }

    public function test_ca_p10_f02_a_c02_una_solicitud_pendiente_no_es_amistad(): void
    {
        $ana = $this->player('Ana_TV');
        $luis = $this->player('luis99');
        FriendRequest::create(['sender_id' => $ana->id, 'recipient_id' => $luis->id]);

        $this->actingAs($ana)->post('/mensajes/luis99', ['body' => 'hola'])->assertForbidden();
        $this->actingAs($luis)->post('/mensajes/Ana_TV', ['body' => 'hola'])->assertForbidden();
    }

    public function test_ca_p10_f02_a_c02_a_uno_mismo_403_y_a_un_nick_inexistente_404(): void
    {
        $ana = $this->player('Ana_TV');

        $this->actingAs($ana)->post('/mensajes/Ana_TV', ['body' => 'hola'])->assertForbidden();
        $this->actingAs($ana)->post('/mensajes/nadie', ['body' => 'hola'])->assertNotFound();
        $this->assertSame(0, Message::count());
    }

    public function test_ca_p10_f02_a_c02_tras_eliminar_la_amistad_ya_no_se_puede_escribir(): void
    {
        [$ana, $luis] = $this->friends();
        $this->actingAs($ana)->post('/mensajes/luis99', ['body' => 'antes'])->assertRedirect();

        $this->actingAs($ana)->delete('/amigos/luis99');

        $this->actingAs($ana)->post('/mensajes/luis99', ['body' => 'después'])->assertForbidden();
        $this->actingAs($luis)->post('/mensajes/Ana_TV', ['body' => 'después'])->assertForbidden();
        $this->assertSame(['antes'], Message::pluck('body')->all(), 'Los mensajes ya enviados se conservan');
    }

    public function test_ca_p10_f02_a_c01_mensaje_en_ambas_conversaciones_y_notifica(): void
    {
        [$ana, $luis] = $this->friends();

        $this->actingAs($ana)->post('/mensajes/luis99', ['body' => 'Hola, Luis'])->assertRedirect('/mensajes/luis99');

        $this->assertDatabaseHas('messages', ['sender_id' => $ana->id, 'recipient_id' => $luis->id, 'body' => 'Hola, Luis']);
        $this->actingAs($ana)->get('/mensajes/luis99')->assertInertia(fn ($page) => $page
            ->component('Messages/Conversation')
            ->where('friend.nick', 'luis99')
            ->has('messages', 1)
            ->where('messages.0.body', 'Hola, Luis')
            ->where('messages.0.mine', true));
        $this->actingAs($luis)->get('/mensajes/Ana_TV')->assertInertia(fn ($page) => $page
            ->has('messages', 1)
            ->where('messages.0.body', 'Hola, Luis')
            ->where('messages.0.mine', false));

        $notification = $luis->notifications()->sole();
        $this->assertSame('message', $notification->data['kind']);
        $this->assertSame('Ana_TV', $notification->data['actor_nick']);
        $this->assertSame('Ana_TV te ha enviado un mensaje', $notification->data['text']);
        $this->assertSame('/mensajes/Ana_TV', $notification->data['url']);
        $this->assertSame(0, $ana->notifications()->count(), 'El remitente no recibe notificación');
        $this->actingAs($luis)->get('/menu')->assertInertia(fn ($page) => $page->where('notifications.unread', 1));
    }

    public function test_ca_p10_f02_a_c03_orden_cronologico_y_solo_participantes(): void
    {
        [$ana, $luis] = $this->friends();
        $eva = $this->player('eva_gg');
        $this->befriend($ana, $eva);

        foreach ([['tercero', 1, $ana, $luis], ['primero', 30, $ana, $luis], ['segundo', 10, $luis, $ana]] as [$body, $ago, $from, $to]) {
            Carbon::setTestNow(now()->subMinutes($ago));
            Message::create(['sender_id' => $from->id, 'recipient_id' => $to->id, 'body' => $body]);
            Carbon::setTestNow();
        }
        Message::create(['sender_id' => $ana->id, 'recipient_id' => $eva->id, 'body' => 'secreto con eva']);

        $this->actingAs($ana)->get('/mensajes/luis99')->assertInertia(fn ($page) => $page
            ->where('messages', fn ($messages) => collect($messages)->pluck('body')->all() === ['primero', 'segundo', 'tercero']));
        $this->actingAs($luis)->get('/mensajes/Ana_TV')->assertInertia(fn ($page) => $page->has('messages', 3));

        // Eva no ve la conversación entre Ana y Luis (ni siquiera con otro nick en la URL).
        $this->actingAs($eva)->get('/mensajes/luis99')->assertForbidden();
        $this->actingAs($eva)->get('/mensajes/Ana_TV')->assertInertia(fn ($page) => $page
            ->where('messages', fn ($messages) => collect($messages)->pluck('body')->all() === ['secreto con eva']));
    }

    public function test_ca_p10_f02_a_c03_la_conversacion_de_quien_no_es_amigo_da_403(): void
    {
        $ana = $this->player('Ana_TV');
        $this->player('luis99');

        $this->actingAs($ana)->get('/mensajes/luis99')->assertForbidden();
        $this->actingAs($ana)->get('/mensajes/nadie')->assertNotFound();
    }

    public function test_ca_p10_f02_a_c03_la_respuesta_no_filtra_datos_privados(): void
    {
        [$ana, $luis] = $this->friends();
        $this->actingAs($ana)->post('/mensajes/luis99', ['body' => 'hola']);

        $props = $this->actingAs($ana)->get('/mensajes/luis99')->viewData('page')['props'];

        $this->assertSame(['nick'], array_keys($props['friend']));
        $this->assertEqualsCanonicalizing(['id', 'mine', 'kind', 'body', 'created_at', 'card', 'challenge'], array_keys($props['messages'][0]));
        $this->assertStringNotContainsString($luis->email, json_encode($props), 'No se expone el correo del amigo');
    }

    public function test_body_vacio_o_mayor_de_500_rechazado(): void
    {
        [$ana, $luis] = $this->friends();

        foreach (['', '   ', null] as $body) {
            $this->actingAs($ana)->post('/mensajes/luis99', ['body' => $body])->assertSessionHasErrors('body');
        }
        $this->actingAs($ana)->post('/mensajes/luis99', ['body' => str_repeat('a', 501)])->assertSessionHasErrors('body');
        $this->actingAs($ana)->post('/mensajes/luis99', ['body' => ['a']])->assertSessionHasErrors('body');
        $this->actingAs($ana)->post('/mensajes/luis99')->assertSessionHasErrors('body');

        $this->assertSame(0, Message::count());
        $this->assertSame(0, $luis->notifications()->count());
    }

    public function test_body_de_1_y_de_500_caracteres_se_acepta_y_se_recorta(): void
    {
        [$ana] = $this->friends();

        $this->actingAs($ana)->post('/mensajes/luis99', ['body' => 'a'])->assertSessionHasNoErrors();
        $this->actingAs($ana)->post('/mensajes/luis99', ['body' => str_repeat('ñ', 500)])->assertSessionHasNoErrors();
        $this->actingAs($ana)->post('/mensajes/luis99', ['body' => "  con espacios \n"])->assertSessionHasNoErrors();

        $this->assertSame(['a', str_repeat('ñ', 500), 'con espacios'], Message::orderBy('id')->pluck('body')->all());
    }

    public function test_la_salida_no_se_interpreta_se_guarda_y_devuelve_tal_cual(): void
    {
        [$ana] = $this->friends();
        $html = '<script>alert(1)</script> <b>negrita</b>';

        $this->actingAs($ana)->post('/mensajes/luis99', ['body' => $html]);

        $this->actingAs($ana)->get('/mensajes/luis99')->assertInertia(fn ($page) => $page->where('messages.0.body', $html));
        $this->assertStringNotContainsString('v-html', file_get_contents(resource_path('js/Pages/Messages/Conversation.vue')));
    }

    public function test_el_nick_de_la_url_no_distingue_mayusculas(): void
    {
        [$ana] = $this->friends();

        $this->actingAs($ana)->post('/mensajes/LUIS99', ['body' => 'hola'])->assertRedirect('/mensajes/luis99');
    }

    public function test_limite_de_20_mensajes_por_minuto(): void
    {
        [$ana, $luis] = $this->friends();

        foreach (range(1, 20) as $i) {
            $this->actingAs($ana)->post('/mensajes/luis99', ['body' => "m{$i}"])->assertRedirect();
        }
        $this->actingAs($ana)->post('/mensajes/luis99', ['body' => 'm21'])->assertStatus(429);
        // El límite es por jugador: Luis puede responder.
        $this->actingAs($luis)->post('/mensajes/Ana_TV', ['body' => 'respuesta'])->assertRedirect();

        $this->assertSame(21, Message::count());
    }

    public function test_invitado_va_al_login(): void
    {
        $this->friends();

        $this->post('/mensajes/luis99', ['body' => 'hola'])->assertRedirect('/login');
        $this->get('/mensajes/luis99')->assertRedirect('/login');
    }

    public function test_la_lista_de_amigos_enlaza_a_la_conversacion(): void
    {
        [$ana] = $this->friends();

        $this->actingAs($ana)->get('/amigos')->assertInertia(fn ($page) => $page->where('friends.0.nick', 'luis99'));
        $this->assertStringContainsString("route('messages.show'", file_get_contents(resource_path('js/Pages/Friends/Index.vue')));
    }
}

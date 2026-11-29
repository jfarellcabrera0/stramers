<?php

namespace Tests\Feature\Social;

use App\Models\User;
use App\Notifications\FriendRequestReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function player(string $nick): User
    {
        return User::factory()->create(['nick' => $nick]);
    }

    /** Notificación de solicitud recibida de `$from`, creada hace `$minutesAgo` minutos. */
    private function notify(User $to, User $from, int $minutesAgo = 0): void
    {
        Carbon::setTestNow(now()->subMinutes($minutesAgo));
        $to->notify(new FriendRequestReceived($from));
        Carbon::setTestNow();
    }

    public function test_ca_p10_f01_a_c01_contador_no_leidas_y_sin_numero_con_0(): void
    {
        $ana = $this->player('Ana_TV');
        $luis = $this->player('luis99');

        $this->actingAs($ana)->get('/menu')->assertInertia(fn ($page) => $page->where('notifications.unread', 0));

        $this->notify($ana, $luis);
        $this->notify($ana, $this->player('eva_gg'));

        $this->actingAs($ana->fresh())->get('/menu')->assertInertia(fn ($page) => $page->where('notifications.unread', 2));
        // Las de otro jugador no cuentan.
        $this->actingAs($luis)->get('/menu')->assertInertia(fn ($page) => $page->where('notifications.unread', 0));
    }

    public function test_ca_p10_f01_a_c02_panel_orden_reciente_y_marca_leidas(): void
    {
        $ana = $this->player('Ana_TV');
        $this->notify($ana, $this->player('antigua'), 30);
        $this->notify($ana, $this->player('reciente'), 1);
        $this->notify($ana, $this->player('media'), 10);

        $response = $this->actingAs($ana)->getJson('/notificaciones')->assertOk();

        $response->assertJsonPath('unread', 3);
        $this->assertSame(
            ['reciente quiere ser tu amigo', 'media quiere ser tu amigo', 'antigua quiere ser tu amigo'],
            array_column($response->json('items'), 'text'),
        );
        $first = $response->json('items.0');
        $this->assertEqualsCanonicalizing(['id', 'kind', 'text', 'url', 'read_at', 'created_at'], array_keys($first));
        $this->assertSame('friend_request', $first['kind']);
        $this->assertNull($first['read_at'], 'La respuesta muestra cómo estaban antes de leerlas');

        // Todas pasan a leídas.
        $this->assertSame(0, $ana->fresh()->unreadNotifications()->count());
        $this->actingAs($ana->fresh())->getJson('/notificaciones')->assertJsonPath('unread', 0);
        $this->actingAs($ana->fresh())->get('/menu')->assertInertia(fn ($page) => $page->where('notifications.unread', 0));
    }

    public function test_ca_p10_f01_a_c02_las_leidas_siguen_en_el_panel_con_su_fecha_de_lectura(): void
    {
        $ana = $this->player('Ana_TV');
        $this->notify($ana, $this->player('luis99'));
        $this->actingAs($ana)->getJson('/notificaciones');

        $items = $this->actingAs($ana->fresh())->getJson('/notificaciones')->json('items');

        $this->assertCount(1, $items);
        $this->assertNotNull($items[0]['read_at']);
    }

    public function test_ca_p10_f01_a_c02_solo_se_ven_las_notificaciones_propias(): void
    {
        $ana = $this->player('Ana_TV');
        $luis = $this->player('luis99');
        $this->notify($luis, $ana);

        $this->actingAs($ana)->getJson('/notificaciones')->assertJsonPath('items', [])->assertJsonPath('unread', 0);
        $this->assertSame(1, $luis->fresh()->unreadNotifications()->count(), 'No se marcan las de otro jugador');
    }

    public function test_el_panel_muestra_como_mucho_las_50_mas_recientes(): void
    {
        $ana = $this->player('Ana_TV');
        foreach (range(1, 55) as $i) {
            $this->notify($ana, $this->player("jugador_{$i}"), 60 - $i);
        }

        $response = $this->actingAs($ana)->getJson('/notificaciones');

        $this->assertCount(50, $response->json('items'));
        $this->assertSame('jugador_55 quiere ser tu amigo', $response->json('items.0.text'));
        $response->assertJsonPath('unread', 55);
    }

    public function test_el_panel_requiere_sesion(): void
    {
        $this->getJson('/notificaciones')->assertUnauthorized();
    }
}

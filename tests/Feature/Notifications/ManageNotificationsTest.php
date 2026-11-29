<?php

namespace Tests\Feature\Notifications;

use App\Models\User;
use App\Notifications\FriendRequestReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManageNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function player(string $nick): User
    {
        return User::factory()->create(['nick' => $nick]);
    }

    private function notificationFor(User $to, string $fromNick = 'luis99'): string
    {
        $before = $to->notifications()->pluck('id')->all();
        $to->notify(new FriendRequestReceived($this->player($fromNick)));

        return $to->notifications()->whereNotIn('id', $before)->value('id');
    }

    public function test_ca_p10_f01_a_c03_borrar_propia_y_no_ajena(): void
    {
        $ana = $this->player('Ana_TV');
        $propia = $this->notificationFor($ana, 'luis99');
        $otra = $this->notificationFor($ana, 'eva_gg');

        $this->actingAs($ana)->deleteJson("/notificaciones/{$propia}")->assertNoContent();

        $this->assertSame([$otra], $ana->notifications()->pluck('id')->all(), 'Solo desaparece la borrada');
        $items = $this->actingAs($ana->fresh())->getJson('/notificaciones')->json('items');
        $this->assertSame(['eva_gg quiere ser tu amigo'], array_column($items, 'text'));
    }

    public function test_ca_p10_f01_a_c03_no_borra_ajena(): void
    {
        $ana = $this->player('Ana_TV');
        $luis = $this->player('luis99');
        $deLuis = $this->notificationFor($luis, 'eva_gg');

        $this->actingAs($ana)->deleteJson("/notificaciones/{$deLuis}")->assertNotFound();

        $this->assertSame(1, $luis->notifications()->count(), 'La notificación de otro jugador sigue ahí');
    }

    public function test_borrar_una_que_no_existe_da_404(): void
    {
        $this->actingAs($this->player('Ana_TV'))->deleteJson('/notificaciones/no-existe')->assertNotFound();
    }

    public function test_borrar_requiere_sesion(): void
    {
        $ana = $this->player('Ana_TV');
        $id = $this->notificationFor($ana);

        $this->deleteJson("/notificaciones/{$id}")->assertUnauthorized();
        $this->assertSame(1, $ana->notifications()->count());
    }

    public function test_borrar_una_no_leida_baja_el_contador(): void
    {
        $ana = $this->player('Ana_TV');
        $id = $this->notificationFor($ana, 'luis99');
        $this->notificationFor($ana, 'eva_gg');

        $this->actingAs($ana)->deleteJson("/notificaciones/{$id}");

        $this->actingAs($ana->fresh())->getJson('/notificaciones?count=1')->assertExactJson(['unread' => 1]);
    }

    public function test_count_no_marca_leidas(): void
    {
        $ana = $this->player('Ana_TV');
        $this->notificationFor($ana, 'luis99');
        $this->notificationFor($ana, 'eva_gg');

        $this->actingAs($ana)->getJson('/notificaciones?count=1')->assertOk()->assertExactJson(['unread' => 2]);
        $this->actingAs($ana->fresh())->getJson('/notificaciones?count=1')->assertExactJson(['unread' => 2]);

        $this->assertSame(2, $ana->fresh()->unreadNotifications()->count());
    }

    public function test_count_solo_cuenta_las_propias(): void
    {
        $ana = $this->player('Ana_TV');
        $luis = $this->player('luis99');
        $this->notificationFor($luis, 'eva_gg');

        $this->actingAs($ana)->getJson('/notificaciones?count=1')->assertExactJson(['unread' => 0]);
    }

    public function test_count_requiere_sesion(): void
    {
        $this->getJson('/notificaciones?count=1')->assertUnauthorized();
    }
}

<?php

namespace Tests\Feature\Social;

use App\Models\Friendship;
use App\Models\User;
use App\Services\Friends;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class RemoveFriendTest extends TestCase
{
    use RefreshDatabase;

    private function friends(string $a, string $b): array
    {
        $x = User::factory()->create(['nick' => $a]);
        $y = User::factory()->create(['nick' => $b]);
        Friendship::create(['user_id' => $x->id, 'friend_id' => $y->id]);
        Friendship::create(['user_id' => $y->id, 'friend_id' => $x->id]);

        return [$x, $y];
    }

    public function test_ca_p09_f02_a_c02_eliminar_amigo_desaparece_en_ambas_listas(): void
    {
        [$ana, $luis] = $this->friends('Ana_TV', 'luis99');

        $this->actingAs($ana)->delete('/amigos/luis99')->assertRedirect('/amigos');

        $this->assertSame(0, Friendship::count(), 'Se borran las dos filas');
        $this->actingAs($ana)->get('/amigos')->assertInertia(fn ($page) => $page->has('friends', 0));
        $this->actingAs($luis)->get('/amigos')->assertInertia(fn ($page) => $page->has('friends', 0));
        $this->assertFalse(app(Friends::class)->areFriends($luis, $ana));
    }

    public function test_ca_p09_f02_a_c02_eliminar_amigo_ambos_sentidos_lo_puede_hacer_cualquiera_de_los_dos(): void
    {
        [$ana, $luis] = $this->friends('Ana_TV', 'luis99');

        $this->actingAs($luis)->delete('/amigos/ana_tv')->assertRedirect('/amigos');

        $this->assertSame(0, Friendship::count());
    }

    public function test_solo_se_elimina_esa_amistad(): void
    {
        [$ana, $luis] = $this->friends('Ana_TV', 'luis99');
        $eva = User::factory()->create(['nick' => 'eva_gg']);
        Friendship::create(['user_id' => $ana->id, 'friend_id' => $eva->id]);
        Friendship::create(['user_id' => $eva->id, 'friend_id' => $ana->id]);

        $this->actingAs($ana)->delete('/amigos/luis99');

        $this->assertSame(2, Friendship::count());
        $this->assertTrue(app(Friends::class)->areFriends($ana, $eva));
    }

    public function test_quien_no_es_amigo_da_404_y_no_toca_nada(): void
    {
        [$ana, $luis] = $this->friends('Ana_TV', 'luis99');
        $eva = User::factory()->create(['nick' => 'eva_gg']);

        $this->actingAs($eva)->delete('/amigos/luis99')->assertNotFound();
        $this->actingAs($ana)->delete('/amigos/nadie')->assertNotFound();
        $this->actingAs($ana)->delete('/amigos/ana_tv')->assertNotFound();

        $this->assertSame(2, Friendship::count());
    }

    public function test_invitado_va_al_login(): void
    {
        $this->friends('Ana_TV', 'luis99');

        $this->delete('/amigos/luis99')->assertRedirect('/login');
        $this->assertSame(2, Friendship::count());
    }

    public function test_si_falla_a_medias_no_se_borra_ninguna_fila(): void
    {
        [$ana, $luis] = $this->friends('Ana_TV', 'luis99');

        // Falla la segunda sentencia de borrado: la primera debe deshacerse.
        $deletes = 0;
        DB::listen(function ($query) use (&$deletes) {
            if (str_starts_with($query->sql, 'delete') && ++$deletes === 2) {
                throw new RuntimeException('fallo');
            }
        });

        try {
            app(Friends::class)->remove($ana, $luis);
            $this->fail('Debía fallar');
        } catch (RuntimeException) {
        }

        $this->assertSame(2, Friendship::count(), 'Transacción: todo o nada');
    }
}

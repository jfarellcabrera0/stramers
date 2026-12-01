<?php

namespace Tests\Feature\Friends;

use App\Enums\InvitationStatus;
use App\Models\Deck;
use App\Models\GameMatch;
use App\Models\MatchInvitation;
use App\Models\User;
use App\Services\SeedGenerator;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Tests\Feature\Friends\Concerns\BuildsInvitations;
use Tests\Feature\Match\Concerns\BuildsMatchTables;
use Tests\TestCase;

/**
 * Concurrencia de aceptar (CAP18-F01-AC04, GAP-048): cerrojos «iniciar partida», UPDATE condicional y re-comprobación tras el motor.
 * Pendiente de integración: dos procesos reales a la vez (aquí las carreras se simulan en un proceso).
 */
class AcceptInvitationConcurrencyTest extends TestCase
{
    use BuildsInvitations;
    use BuildsMatchTables;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
        config(['broadcasting.default' => 'null']);
    }

    public function test_ca_p18_f01_a_c04_una_resuelta_entre_la_lectura_y_el_update_da_409(): void
    {
        // Pendiente de integración: dos procesos reales a la vez (GAP-048). Aquí otra petición cancela la invitación después de la
        // comprobación previa y antes del UPDATE condicional de aceptar: la 1.ª lectura es la de la ruta y la 2.ª la comprobación previa.
        [, $b, $invitation] = $this->pending();
        $reads = 0;
        Event::listen('eloquent.retrieved: '.MatchInvitation::class, function () use ($invitation, &$reads) {
            if (++$reads === 2) {
                MatchInvitation::whereKey($invitation->id)->update(['status' => 'cancelled']);
            }
        });

        $this->accept($b, $invitation)->assertStatus(409)->assertJson(['message' => 'La invitación se ha cancelado']);

        $this->assertSame(0, GameMatch::count());
        $this->assertSame(InvitationStatus::Cancelled, $invitation->fresh()->status);
    }

    public function test_ca_p18_f01_a_c04_con_un_cerrojo_de_iniciar_partida_ocupado_se_pide_reintentar_y_no_se_crea_nada(): void
    {
        config(['stramers.invitations.lock_wait_seconds' => 0]);
        foreach ([0, 1] as $which) { // el de cualquiera de los dos jugadores
            [$a, $b, $invitation] = $this->pending();
            $held = Cache::lock('match-start:'.[$a->id, $b->id][$which], 30);
            $this->assertTrue($held->get());

            $this->accept($b, $invitation)->assertStatus(423)->assertJson(['error' => 'invitation_busy']);

            $this->assertSame(0, GameMatch::count());
            $this->assertSame(InvitationStatus::Pending, $invitation->fresh()->status);
            $held->release();
            $this->accept($b, $invitation)->assertOk(); // y con el cerrojo libre se puede reintentar
            GameMatch::query()->delete();
        }
    }

    public function test_ca_p18_f01_a_c04_los_cerrojos_se_liberan_al_terminar(): void
    {
        [$a, $b, $invitation] = $this->pending();

        $this->accept($b, $invitation)->assertOk();

        foreach ([$a, $b] as $user) {
            $lock = Cache::lock("match-start:{$user->id}", 5);
            $this->assertTrue($lock->get(), 'El cerrojo debe quedar libre');
            $lock->release();
        }
    }

    public function test_ca_p18_f01_a_c04_no_se_guarda_la_partida_si_cambia_un_mazo_mientras_corre_el_motor(): void
    {
        // El motor se ejecuta fuera de la transacción: si el invitado cambia de mazo entre medias, se pide reintentar.
        [, $b, $invitation] = $this->pending();
        $otro = $b->decks()->create(['name' => 'Otro']);
        $this->app->instance(SeedGenerator::class, new class($b, $otro) extends SeedGenerator
        {
            public function __construct(private readonly User $user, private readonly Deck $deck) {}

            public function next(): string
            {
                $this->user->forceFill(['selected_deck_id' => $this->deck->id])->save(); // justo antes de ejecutar el motor

                return bin2hex(random_bytes(16));
            }
        });

        $this->accept($b, $invitation)->assertStatus(423);

        $this->assertSame(0, GameMatch::count());
        $this->assertSame(InvitationStatus::Pending, $invitation->fresh()->status);
    }
}

<?php

namespace Tests\Feature\Match;

use App\Enums\InvitationStatus;
use App\Models\GameMatch;
use App\Services\FriendMatchStarter;
use Database\Seeders\CardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\Feature\Friends\Concerns\BuildsInvitations;
use Tests\Feature\Match\Concerns\BuildsMatchTables;
use Tests\TestCase;

/** Qué exige crear una partida entre amigos (ADR-0008, GAP-043): dos amigos distintos con mazo propio y una invitación aceptada entre los dos. */
class FriendMatchStarterTest extends TestCase
{
    use BuildsInvitations;
    use BuildsMatchTables;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CardSeeder::class);
    }

    public function test_adr_0008_una_partida_entre_amigos_necesita_dos_jugadores_distintos_con_su_mazo(): void
    {
        [$a, $b] = [$this->player(), $this->player()];
        $starter = app(FriendMatchStarter::class);
        $invitation = $this->invitationBetween($a, $b);

        foreach ([
            fn () => $starter->start($a, $a->selectedDeck, $a, $a->selectedDeck, $invitation),
            fn () => $starter->start($a, $b->selectedDeck, $b, $b->selectedDeck, $invitation),
            fn () => $starter->start($a, $a->selectedDeck, $b, $a->selectedDeck, $invitation),
        ] as $start) {
            $this->assertRejected($start);
        }
        $this->assertSame(0, GameMatch::count());
    }

    public function test_cap18_f01_ac04_exige_una_invitacion_aceptada_de_esos_dos_amigos_y_sin_partida(): void
    {
        [$a, $b, $c] = [$this->player(), $this->player(), $this->player()];
        $starter = app(FriendMatchStarter::class);
        // Cada caso falla por UN solo motivo: los demás requisitos se cumplen.
        $pending = $this->invitationBetween($a, $b, InvitationStatus::Pending);
        $other = $this->invitationBetween($b, $c);
        $used = $this->invitationBetween($a, $c);
        $used->forceFill(['match_id' => 1]);
        $noFriends = $this->player();
        $noFriendsInvitation = $this->invitationBetween($a, $noFriends, befriend: false);

        $this->assertRejected(fn () => $starter->start($a, $a->selectedDeck, $b, $b->selectedDeck, $pending), 'invitación sin aceptar');
        $this->assertRejected(fn () => $starter->start($a, $a->selectedDeck, $b, $b->selectedDeck, $other), 'invitación de otros jugadores');
        $this->assertRejected(fn () => $starter->start($a, $a->selectedDeck, $c, $c->selectedDeck, $used), 'invitación que ya tiene partida');
        $this->assertRejected(fn () => $starter->start($a, $a->selectedDeck, $noFriends, $noFriends->selectedDeck, $noFriendsInvitation), 'sin amistad');
        $this->assertSame(0, GameMatch::count());
    }

    private function assertRejected(callable $start, string $why = 'jugadores o mazos'): void
    {
        try {
            $start();
            $this->fail("Debía rechazar la partida: {$why}.");
        } catch (InvalidArgumentException) {
            $this->addToAssertionCount(1);
        }
    }
}

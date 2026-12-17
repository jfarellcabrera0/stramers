<?php

namespace Tests\Feature\Messages;

use App\Enums\InvitationStatus;
use App\Models\Card;
use App\Models\Friendship;
use App\Models\MatchInvitation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** v0.6/34 (GAP-095, CAP23): cartas compartidas y retos como mensajes del chat. */
class SharedCardAndChallengeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('messages');
        RateLimiter::clear('invitations');
    }

    /** @return array{0: User, 1: User} */
    private function friends(): array
    {
        $a = User::factory()->create(['nick' => 'Ana_TV']);
        $b = User::factory()->create(['nick' => 'luis99']);
        Friendship::create(['user_id' => $a->id, 'friend_id' => $b->id]);
        Friendship::create(['user_id' => $b->id, 'friend_id' => $a->id]);

        return [$a, $b];
    }

    private function card(string $slug = 'ibai'): Card
    {
        return Card::create(['slug' => $slug, 'name' => ucfirst($slug), 'category' => 'streamer', 'rarity' => 'rara', 'cost' => 3, 'atk' => 2, 'hp' => 3, 'text' => '', 'obtainable' => true, 'is_token' => false]);
    }

    public function test_ca_p23_carta_compartida_se_ve_como_carta_en_el_chat_del_amigo(): void
    {
        [$ana, $luis] = $this->friends();
        $card = $this->card();
        $ana->cards()->attach($card->id);

        $this->actingAs($ana)->post('/mensajes/luis99/carta', ['card' => 'ibai'])->assertRedirect('/mensajes/luis99');

        $this->actingAs($luis)->get('/mensajes/Ana_TV')->assertInertia(fn (Assert $page) => $page
            ->where('messages.0.kind', 'card')
            ->where('messages.0.mine', false)
            ->where('messages.0.card.slug', 'ibai')
            ->where('messages.0.card.name', 'Ibai')
            ->where('messages.0.card.rarity', 'rara'));
        $this->assertSame(1, $luis->notifications()->count());
    }

    public function test_ca_p23_carta_compartida_solo_si_se_tiene(): void
    {
        [$ana] = $this->friends();
        $this->card();

        $this->actingAs($ana)->post('/mensajes/luis99/carta', ['card' => 'ibai'])->assertSessionHasErrors('card');
        $this->assertSame(0, Message::count());
    }

    public function test_ca_p23_carta_compartida_a_no_amigo_403(): void
    {
        $ana = User::factory()->create(['nick' => 'Ana_TV']);
        User::factory()->create(['nick' => 'luis99']);
        $card = $this->card();
        $ana->cards()->attach($card->id);

        $this->actingAs($ana)->post('/mensajes/luis99/carta', ['card' => 'ibai'])->assertForbidden();
    }

    public function test_ca_p23_chat_ofrece_mis_cartas_para_compartir(): void
    {
        [$ana] = $this->friends();
        $ana->cards()->attach($this->card()->id);
        $this->card('otra');

        $this->actingAs($ana)->get('/mensajes/luis99')->assertInertia(fn (Assert $page) => $page
            ->has('myCards', 1)
            ->where('myCards.0.slug', 'ibai'));
    }

    public function test_ca_p23_reto_en_el_chat_crea_invitacion_y_mensaje_aceptable(): void
    {
        [$ana, $luis] = $this->friends();
        foreach ([$ana, $luis] as $user) {
            $this->deckFor($user);
        }

        $this->actingAs($ana)->post('/mensajes/luis99/reto')->assertRedirect('/mensajes/luis99');

        $invitation = MatchInvitation::sole();
        $this->assertSame($luis->id, $invitation->to_id);
        $this->actingAs($luis)->get('/mensajes/Ana_TV')->assertInertia(fn (Assert $page) => $page
            ->where('messages.0.kind', 'challenge')
            ->where('messages.0.challenge.invitationId', $invitation->id)
            ->where('messages.0.challenge.status', 'pending')
            ->where('messages.0.challenge.canRespond', true));

        $this->actingAs($ana)->get('/mensajes/luis99')->assertInertia(fn (Assert $page) => $page
            ->where('messages.0.challenge.canRespond', false));
    }

    public function test_ca_p23_reto_resuelto_se_muestra_sin_botones(): void
    {
        [$ana, $luis] = $this->friends();
        foreach ([$ana, $luis] as $user) {
            $this->deckFor($user);
        }
        $this->actingAs($ana)->post('/mensajes/luis99/reto');
        $invitation = MatchInvitation::sole();
        $invitation->status = InvitationStatus::Declined;
        $invitation->save();

        $this->actingAs($luis)->get('/mensajes/Ana_TV')->assertInertia(fn (Assert $page) => $page
            ->where('messages.0.challenge.status', 'declined')
            ->where('messages.0.challenge.canRespond', false));
    }

    public function test_ca_p23_reto_denegado_no_crea_mensaje(): void
    {
        [$ana] = $this->friends(); // sin mazo

        $this->actingAs($ana)->post('/mensajes/luis99/reto')->assertSessionHasErrors('invitation');
        $this->assertSame(0, Message::count());
    }

    private function deckFor(User $user): void
    {
        $deck = $user->decks()->create(['name' => 'Mazo']);
        $user->forceFill(['selected_deck_id' => $deck->id])->save();
    }
}

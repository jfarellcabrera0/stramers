<?php

namespace App\Listeners;

use App\Enums\CoinReason;
use App\Events\DeckCreated;
use App\Events\FriendshipCreated;
use App\Events\PackOpened;
use App\Models\Card;
use App\Models\CoinTransaction;
use App\Models\Friendship;
use App\Models\User;
use App\Services\Achievements;
use Throwable;

/**
 * Evalúa los logros que no dependen de una partida (los `trigger.type` de logros.json que cada evento
 * puede cumplir) y los desbloquea con `Achievements::unlock`, que es idempotente. Los servicios que emiten
 * los eventos (tienda, mazos, social) no conocen los logros.
 *
 * Un fallo al desbloquear no puede deshacer la operación original, que ya está confirmada: se captura y se
 * reporta, y el logro se concederá en la siguiente ocasión que se cumpla su condición (GAP-028).
 */
class UnlockAchievements
{
    /** Tipos de condición que puede cumplir cada evento. */
    private const TRIGGERS = [
        PackOpened::class => ['open_pack', 'catalog_share'],
        DeckCreated::class => ['create_deck'],
        FriendshipCreated::class => ['make_friend'],
    ];

    public function __construct(private readonly Achievements $achievements) {}

    public function handle(PackOpened|DeckCreated|FriendshipCreated $event): void
    {
        // Todo el cuerpo va en el try (también leer logros.json): nada sube hasta la operación original (GAP-028).
        try {
            $types = self::TRIGGERS[$event::class];
            $unlocked = $this->achievements->unlockedAt($event->user);
            $share = null;

            foreach ($this->achievements->all() as $achievement) {
                $trigger = $achievement['trigger'];
                if (! in_array($trigger['type'], $types, true) || $unlocked->has($achievement['slug'])) {
                    continue;
                }

                try {
                    // El reparto del catálogo se calcula una sola vez por evento.
                    if ($trigger['type'] === 'catalog_share') {
                        $share ??= $this->catalogShare($event->user);
                    }

                    if ($this->met($event->user, $trigger, $share)) {
                        $this->achievements->unlock($event->user, $achievement['slug']);
                    }
                } catch (Throwable $e) {
                    report($e);
                }
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** @param  array<string, mixed>  $trigger */
    private function met(User $user, array $trigger, ?float $share): bool
    {
        return match ($trigger['type']) {
            'create_deck' => true,
            // El sobre gratis del tutorial no cobra, así que no deja movimiento de compra: cuenta como un sobre abierto por su marca
            // de cobro (OQ-030, CAP22-F01-AC07, GAP-084).
            'open_pack' => CoinTransaction::where('user_id', $user->id)->where('reason', CoinReason::PackPurchase->value)->count()
                + (User::whereKey($user->id)->whereNotNull('tutorial_rewarded_at')->exists() ? 1 : 0) >= $trigger['count'],
            'make_friend' => Friendship::where('user_id', $user->id)->count() >= $trigger['count'],
            'catalog_share' => $share >= $trigger['share'],
        };
    }

    /** Fracción de las cartas obtenibles (sin invocaciones) que el jugador tiene en su colección. */
    private function catalogShare(User $user): float
    {
        $total = Card::where('obtainable', true)->where('is_token', false)->count();

        if ($total === 0) {
            return 0.0;
        }

        $owned = $user->cards()->where('cards.obtainable', true)->where('cards.is_token', false)->count();

        return $owned / $total;
    }
}

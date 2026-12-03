<?php

namespace App\Services;

use App\Enums\CoinReason;
use App\Enums\PackType;
use App\Exceptions\EmptyPool;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Cierra el tutorial de una cuenta y, la primera vez, le abre un sobre Normal gratis (v0.4/09, CAP22-F01-AC04, GAP-084).
 *
 * Se llama desde `MatchService`, dentro de la transacción que cierra la partida y con la fila del jugador ya bloqueada (orden de
 * bloqueos: jugador y luego partida). Que sea una sola vez por cuenta no depende de la memoria ni del bloqueo, sino de un UPDATE
 * condicional a `tutorial_rewarded_at IS NULL`: solo quien lo gana abre el sobre, y la marca va en la misma transacción que las cartas
 * y las monedas, así que o todo se confirma o nada. Con otro final del tutorial a la vez, repetido, o con dos pestañas, el resto devuelve `null`.
 */
class TutorialReward
{
    public const COMPLETED = 'completed';

    public function __construct(private readonly PackOpener $packs) {}

    /**
     * @return array{pack: string, cards: array<int, array<string, mixed>>, balance: int}|null el sobre abierto con la forma de la
     *                                                                                         respuesta de la tienda, o `null` si no corresponde (ya cobrado o sin cartas obtenibles)
     */
    public function complete(User $user): ?array
    {
        $granted = User::query()->whereKey($user->getKey())->whereNull('tutorial_rewarded_at')
            ->update(['tutorial_status' => self::COMPLETED, 'tutorial_rewarded_at' => now()]);

        if ($granted === 0) { // ya cobrado: repetir el tutorial queda como completado y nada más
            User::query()->whereKey($user->getKey())->update(['tutorial_status' => self::COMPLETED]);

            return null;
        }

        try {
            $drawn = $this->packs->openFree($user, PackType::Normal, CoinReason::TutorialReward);
        } catch (EmptyPool $e) {
            // Sin cartas obtenibles el tutorial se cierra igual (no se atrapa a nadie) y el sobre queda pendiente: se quita la marca
            // de cobro para que la próxima vez que lo complete se le dé (GAP-084). `openFree` falla antes de cambiar nada.
            User::query()->whereKey($user->getKey())->update(['tutorial_rewarded_at' => null]);
            report($e);

            return null;
        }

        return [
            'pack' => PackType::Normal->label(),
            'cards' => array_map(fn (array $item) => [
                'slug' => $item['card']->slug,
                'name' => $item['card']->name,
                'rarity' => $item['card']->rarity,
                'isNew' => $item['isNew'],
                'coins' => $item['coins'],
                'card' => $item['card']->toCatalogArray(),
            ], $drawn),
            // Saldo ya con las repetidas abonadas; el logro de «Primer sobre» (OQ-030) se abona después del commit.
            'balance' => (int) DB::table('users')->where('id', $user->getKey())->value('coins'),
        ];
    }
}

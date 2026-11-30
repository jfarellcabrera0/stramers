<?php

namespace App\Services;

use App\Enums\CoinReason;
use App\Enums\PackType;
use App\Events\PackOpened;
use App\Exceptions\EmptyPool;
use App\Exceptions\InsufficientCoins;
use App\Models\Card;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Random\Randomizer;

/**
 * Compra y apertura de un sobre en una única transacción: cobra, sortea, entrega las cartas nuevas
 * y convierte las repetidas en monedas. Si algo falla, no se cobra nada y no se entrega ninguna carta.
 *
 * El contenido lo decide siempre el servidor y las cartas van al jugador recibido, que sale de la sesión.
 */
class PackOpener
{
    public const CARDS_PER_PACK = 5;

    public function __construct(
        private readonly Wallet $wallet,
        private readonly Randomizer $random,
    ) {}

    /**
     * @return array<int, array{card: Card, isNew: bool, coins: int}>
     *
     * @throws InsufficientCoins si el saldo no alcanza (relee el saldo con bloqueo).
     * @throws EmptyPool si no hay cartas obtenibles de esas rarezas.
     */
    public function open(User $user, PackType $type): array
    {
        return DB::transaction(function () use ($user, $type) {
            $pool = $this->pool($type);

            $this->wallet->debit($user, $type->price(), CoinReason::PackPurchase, ['pack' => $type->value]);

            // Con el saldo ya bloqueado, nadie más abre sobres de este jugador hasta el final.
            $owned = array_flip($user->cards()->pluck('cards.id')->all());

            $result = [];
            for ($i = 0; $i < self::CARDS_PER_PACK; $i++) {
                $card = $pool[$this->random->getInt(0, count($pool) - 1)];
                $isNew = ! isset($owned[$card->id]);
                $coins = 0;

                if ($isNew) {
                    $user->cards()->attach($card->id);
                    $owned[$card->id] = true;
                } else {
                    $coins = (int) config("stramers.duplicate_coins.{$card->rarity}");
                    $this->wallet->credit($user, $coins, CoinReason::DuplicateRefund, ['card' => $card->slug]);
                }

                $result[] = ['card' => $card, 'isNew' => $isNew, 'coins' => $coins];
            }

            // Solo se emite el evento: se entrega tras el commit y esta clase no conoce los logros.
            PackOpened::dispatch($user);

            return $result;
        });
    }

    /**
     * Cartas obtenibles, que no son invocación y de las rarezas del sobre. Sorteo uniforme entre cartas (OQ-004, A).
     *
     * @return array<int, Card>
     */
    private function pool(PackType $type): array
    {
        // Las condiciones van en un solo grupo: el error 4 de V2 aplicaba «obtainable» solo a la primera rareza.
        $pool = Card::query()
            ->where('obtainable', true)
            ->where('is_token', false)
            ->whereIn('rarity', $type->rarities())
            ->orderBy('id')
            ->get()
            ->all();

        if ($pool === []) {
            throw new EmptyPool;
        }

        return $pool;
    }
}

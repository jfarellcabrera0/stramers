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

            return $this->draw($user, $pool, CoinReason::DuplicateRefund);
        });
    }

    /**
     * Abre un sobre sin cobro (sin movimiento de `pack_purchase`): el del tutorial (v0.4/09, CAP22-F01-AC04). Sus repetidas sí abonan
     * monedas, con el motivo que se indique. Quien llama decide cuándo corresponde (una sola vez por cuenta) y debe abrir ya la
     * transacción con la fila del jugador bloqueada; aquí se bloquea de nuevo por si no es así.
     *
     * @return array<int, array{card: Card, isNew: bool, coins: int}>
     *
     * @throws EmptyPool si no hay cartas obtenibles de esas rarezas.
     */
    public function openFree(User $user, PackType $type, CoinReason $refundReason): array
    {
        return DB::transaction(function () use ($user, $type, $refundReason) {
            $pool = $this->pool($type);

            // Sin cobro no hay `Wallet::debit` que bloquee: la fila del jugador se bloquea aquí, antes de leer sus cartas.
            User::query()->whereKey($user->getKey())->lockForUpdate()->value('id');

            return $this->draw($user, $pool, $refundReason);
        });
    }

    /**
     * @param  array<int, Card>  $pool
     * @return array<int, array{card: Card, isNew: bool, coins: int}>
     */
    private function draw(User $user, array $pool, CoinReason $refundReason): array
    {
        // Con el saldo ya bloqueado, nadie más abre sobres de este jugador hasta el final.
        $owned = $user->cards()->pluck('card_user.copies', 'cards.id')->map(fn ($n) => (int) $n)->all();

        $result = [];
        for ($i = 0; $i < self::CARDS_PER_PACK; $i++) {
            $card = $pool[$this->random->getInt(0, count($pool) - 1)];
            $isNew = ! isset($owned[$card->id]);
            $coins = 0;

            if ($isNew) {
                $user->cards()->attach($card->id, ['copies' => 1]);
                $owned[$card->id] = 1;
            } elseif ($owned[$card->id] < Card::maxCopies($card->rarity)) {
                // Segunda copia (GAP-095): entra en la colección y no da monedas.
                $owned[$card->id]++;
                $user->cards()->updateExistingPivot($card->id, ['copies' => $owned[$card->id]]);
            } else {
                $coins = (int) config("stramers.duplicate_coins.{$card->rarity}");
                $this->wallet->credit($user, $coins, $refundReason, ['card' => $card->slug]);
            }

            $result[] = ['card' => $card, 'isNew' => $isNew, 'coins' => $coins];
        }

        // Solo se emite el evento: se entrega tras el commit y esta clase no conoce los logros.
        PackOpened::dispatch($user);

        return $result;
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

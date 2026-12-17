<?php

namespace App\Services;

use App\Enums\CoinReason;
use App\Exceptions\CosmeticUnavailable;
use App\Exceptions\InsufficientCoins;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Cosméticos de la tienda (v0.6/46, GAP-095): reversos, marcos y avatares. Catálogo en `config/stramers.php`.
 * Las monedas se mueven solo con `Wallet`. No dan ventaja en partida.
 */
class Cosmetics
{
    public function __construct(private readonly Wallet $wallet) {}

    /** @return array<string, mixed>|null */
    public function find(string $slug): ?array
    {
        return collect(config('stramers.cosmetics'))->firstWhere('slug', $slug);
    }

    /**
     * Catálogo con el estado para el jugador: equipped, owned, buyable, locked (por nivel) o too_expensive.
     *
     * @return list<array<string, mixed>>
     */
    public function catalog(User $user): array
    {
        $rows = DB::table('cosmetic_user')->where('user_id', $user->getKey())->pluck('equipped', 'cosmetic');
        $level = (int) $user->level;

        return collect(config('stramers.cosmetics'))->map(function (array $item) use ($rows, $level, $user) {
            $unlock = $item['unlock_level'] ?? null;
            $owned = $rows->has($item['slug']);
            $state = match (true) {
                $rows->get($item['slug']) => 'equipped',
                $owned => 'owned',
                $unlock !== null => $level >= $unlock ? 'owned' : 'locked',
                (int) $user->coins < $item['price'] => 'too_expensive',
                default => 'buyable',
            };

            return [
                'slug' => $item['slug'], 'kind' => $item['kind'], 'name' => $item['name'],
                'price' => $item['price'] ?? null, 'unlockLevel' => $unlock, 'state' => $state,
            ];
        })->sortBy(fn ($i) => array_search($i['kind'], ['card_back', 'frame', 'avatar']))->values()->all();
    }

    /** @throws CosmeticUnavailable|InsufficientCoins */
    public function buy(User $user, array $item): void
    {
        if (! isset($item['price'])) {
            throw new CosmeticUnavailable('locked'); // solo se desbloquea por nivel
        }

        DB::transaction(function () use ($user, $item) {
            // Bloquea al jugador: dos compras a la vez no cobran dos veces.
            User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            if (DB::table('cosmetic_user')->where('user_id', $user->getKey())->where('cosmetic', $item['slug'])->exists()) {
                throw new CosmeticUnavailable('owned');
            }
            $this->wallet->debit($user, $item['price'], CoinReason::CosmeticPurchase, ['cosmetic' => $item['slug']]);
            DB::table('cosmetic_user')->insert([
                'user_id' => $user->getKey(), 'cosmetic' => $item['slug'], 'equipped' => false, 'created_at' => now(), 'updated_at' => now(),
            ]);
        });
    }

    /** Equipa uno por tipo. Los de nivel se equipan si el nivel alcanza. @throws CosmeticUnavailable */
    public function equip(User $user, array $item): void
    {
        $id = $user->getKey();
        $unlock = $item['unlock_level'] ?? null;

        DB::transaction(function () use ($user, $item, $id, $unlock) {
            $owned = DB::table('cosmetic_user')->where('user_id', $id)->where('cosmetic', $item['slug'])->exists();
            if (! $owned) {
                if ($unlock === null || (int) $user->level < $unlock) {
                    throw new CosmeticUnavailable($unlock === null ? 'not_owned' : 'locked');
                }
                DB::table('cosmetic_user')->insert(['user_id' => $id, 'cosmetic' => $item['slug'], 'equipped' => false, 'created_at' => now(), 'updated_at' => now()]);
            }

            $sameKind = collect(config('stramers.cosmetics'))->where('kind', $item['kind'])->pluck('slug')->all();
            DB::table('cosmetic_user')->where('user_id', $id)->whereIn('cosmetic', $sameKind)->update(['equipped' => false]);
            DB::table('cosmetic_user')->where('user_id', $id)->where('cosmetic', $item['slug'])->update(['equipped' => true]);
        });
    }

    /** @return array{card_back: ?string, frame: ?string, avatar: ?string} lo equipado, por tipo */
    public function equipped(User $user): array
    {
        $slugs = DB::table('cosmetic_user')->where('user_id', $user->getKey())->where('equipped', true)->pluck('cosmetic');
        $by = collect(config('stramers.cosmetics'))->whereIn('slug', $slugs)->pluck('slug', 'kind');

        return ['card_back' => $by->get('card_back'), 'frame' => $by->get('frame'), 'avatar' => $by->get('avatar')];
    }
}

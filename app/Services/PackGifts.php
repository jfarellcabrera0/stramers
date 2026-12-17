<?php

namespace App\Services;

use App\Enums\PackType;
use App\Models\UnopenedPack;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Único punto de entrada para regalar sobres (v0.6/17). Idempotente por (jugador, motivo).
 */
class PackGifts
{
    /**
     * Regala `$count` sobres del tipo indicado. Si ya se regaló por ese motivo (aunque ya estén abiertos), no hace nada.
     *
     * @return int sobres regalados ahora (0 si el motivo ya constaba).
     */
    public function grant(User $user, string $packType, string $reason, int $count): int
    {
        $type = PackType::from($packType);

        if ($count < 1) {
            return 0;
        }

        return DB::transaction(function () use ($user, $type, $reason, $count) {
            // Bloquea la fila del jugador para que dos regalos simultáneos por el mismo motivo no se dupliquen.
            User::query()->whereKey($user->getKey())->lockForUpdate()->value('id');

            if (UnopenedPack::where('user_id', $user->getKey())->where('reason', $reason)->exists()) {
                return 0;
            }

            for ($i = 0; $i < $count; $i++) {
                UnopenedPack::create([
                    'user_id' => $user->getKey(),
                    'pack_type' => $type,
                    'reason' => $reason,
                    'granted_at' => now(),
                ]);
            }

            return $count;
        });
    }

    /**
     * `packs` es la lista (más antiguo primero) con el id que usa la ruta de abrir (v0.6/07).
     *
     * @return array{count: int, byType: array<string, int>, packs: array<int, array{id: int, type: string, name: string}>}
     */
    public function unopenedFor(User $user): array
    {
        $byType = UnopenedPack::where('user_id', $user->getKey())
            ->whereNull('opened_at')
            ->selectRaw('pack_type, count(*) as total')
            ->groupBy('pack_type')
            ->pluck('total', 'pack_type')
            ->map(fn ($n) => (int) $n)
            ->all();

        $packs = UnopenedPack::where('user_id', $user->getKey())
            ->whereNull('opened_at')
            ->orderBy('id')
            ->get()
            ->map(fn (UnopenedPack $p) => ['id' => $p->id, 'type' => $p->pack_type->value, 'name' => $p->pack_type->label()])
            ->all();

        return ['count' => array_sum($byType), 'byType' => $byType, 'packs' => $packs];
    }
}

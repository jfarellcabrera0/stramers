<?php

namespace App\Services;

use App\Enums\CoinReason;
use App\Models\User;
use App\Notifications\AchievementUnlocked;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Logros: carga de la lista (database/data/logros.json), consulta de los desbloqueados y desbloqueo
 * idempotente con recompensa y notificación. No decide cuándo se cumple una condición (v0.2/12 y 13).
 * La lista (12 logros) es la de OQ-015; la asignación de tramos y los nombres, GAP-012.
 */
class Achievements
{
    /** @var array<string, array<string, mixed>>|null */
    private ?array $catalog = null;

    /**
     * Lista de logros en el orden del fichero.
     *
     * @return Collection<string, array{slug: string, name: string, description: string, icon: string, reward: int, trigger: array<string, mixed>}>
     */
    public function all(): Collection
    {
        if ($this->catalog === null) {
            $rows = json_decode(file_get_contents(database_path('data/logros.json')), true, flags: JSON_THROW_ON_ERROR);
            $this->catalog = collect($rows)->keyBy('slug')->all();
        }

        return collect($this->catalog);
    }

    /** @return array<string, mixed> */
    public function find(string $slug): array
    {
        return $this->all()->get($slug) ?? throw new InvalidArgumentException("Logro desconocido: {$slug}");
    }

    /** Fechas de desbloqueo del jugador, por slug. @return Collection<string, string> */
    public function unlockedAt(User $user): Collection
    {
        return DB::table('achievement_user')->where('user_id', $user->getKey())->pluck('unlocked_at', 'achievement_slug');
    }

    /**
     * Desbloquea el logro una sola vez (unicidad user_id + achievement_slug): abona la recompensa y notifica.
     * Devuelve false si ya estaba desbloqueado y no cambia nada.
     *
     * @throws InvalidArgumentException si el slug no existe.
     */
    public function unlock(User $user, string $slug): bool
    {
        $achievement = $this->find($slug);

        return DB::transaction(function () use ($user, $slug, $achievement) {
            $inserted = DB::table('achievement_user')->insertOrIgnore([
                'user_id' => $user->getKey(),
                'achievement_slug' => $slug,
                'unlocked_at' => now(),
            ]);

            if ($inserted === 0) {
                return false;
            }

            app(Wallet::class)->credit($user, $achievement['reward'], CoinReason::Achievement, ['achievement' => $slug]);
            $user->notify(new AchievementUnlocked($achievement['name']));

            return true;
        });
    }
}

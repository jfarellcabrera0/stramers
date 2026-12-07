<?php

namespace App\Services;

use App\Enums\MatchMode;
use App\Enums\MatchStatus;
use App\Events\RivalPresenceChanged;
use App\Jobs\ForfeitIfAway;
use App\Models\GameMatch;
use Illuminate\Database\Eloquent\Builder;

/**
 * Presencia en las partidas entre amigos, controlada por el servidor (CAP18-F02-AC06, GAP-056): cada navegador late y el
 * barrido del programador marca como desconectado a quien lleva más de `presence_timeout_seconds` sin latido. Quien no vuelve
 * en `disconnect_grace_seconds` pierde por abandono (`MatchForfeit`). Todo son UPDATE condicionales, idempotentes: dos
 * barridos, un latido y el trabajo de abandono a la vez no marcan, limpian ni cierran dos veces.
 */
class MatchPresence
{
    public function __construct(private readonly MatchForfeit $forfeit) {}

    /**
     * Un latido, o cualquier señal de vida (acción, carga de la pantalla), del canal `$channel`. Devuelve true si estaba
     * marcado como desconectado y acaba de volver (el rival recibe «ha vuelto»).
     */
    public function seen(GameMatch $match, int $channel): bool
    {
        $started = GameMatch::query()->whereKey($match->id)->where('status', MatchStatus::Started->value);
        // Primero el latido y después limpiar la ausencia: así el barrido, que compara el latido en su propio UPDATE, no la vuelve a marcar.
        (clone $started)->update(["seen_at_{$channel}" => now()]);
        $returned = (clone $started)->where('away_channel', $channel)->update(['away_channel' => null, 'away_since' => null]) === 1;

        if ($returned) {
            $this->notify($match, 1 - $channel, away: false);
        }

        return $returned;
    }

    /**
     * Segundos que le quedan al canal ausente para volver, o null si nadie está ausente en la partida.
     *
     * @return array{channel: int, secondsLeft: int}|null
     */
    public function awayOf(GameMatch $match): ?array
    {
        if ($match->away_channel === null || $match->away_since === null || $match->status !== MatchStatus::Started) {
            return null;
        }
        $left = $match->away_since->getTimestamp() + (int) config('stramers.disconnect_grace_seconds') - now()->getTimestamp();

        return ['channel' => $match->away_channel, 'secondsLeft' => max(0, $left)];
    }

    /**
     * Barrido (cada minuto): marca como desconectados a los que llevan demasiado sin latido y cierra por abandono a los que
     * superaron la gracia (red de seguridad si se perdió el trabajo retrasado). Devuelve cuántos marcó y cuántas cerró.
     *
     * @return array{marked: int, forfeited: int}
     */
    public function sweep(): array
    {
        $cut = now()->subSeconds((int) config('stramers.presence_timeout_seconds'));
        $marked = 0;
        $forfeited = 0;

        $candidates = $this->running()->whereNull('away_channel')
            ->where(fn (Builder $q) => $q->whereRaw('COALESCE(seen_at_0, created_at) < ?', [$cut])->orWhereRaw('COALESCE(seen_at_1, created_at) < ?', [$cut]))
            ->get();
        foreach ($candidates as $match) {
            $marked += $this->markAway($match, $cut) ? 1 : 0;
        }

        $grace = (int) config('stramers.disconnect_grace_seconds');
        foreach ($this->running()->whereNotNull('away_channel')->where('away_since', '<=', now()->subSeconds($grace))->get() as $match) {
            $forfeited += $this->forfeit->forfeitIfDue($match, $match->away_channel, $match->away_since->getTimestamp()) ? 1 : 0;
        }

        return ['marked' => $marked, 'forfeited' => $forfeited];
    }

    /** Marca ausente al canal más antiguo sin latido (si los dos, solo uno: el otro no puede ganar una partida que ya perdió el primero). */
    private function markAway(GameMatch $match, \DateTimeInterface $cut): bool
    {
        $seen = [0 => $match->seen_at_0 ?? $match->created_at, 1 => $match->seen_at_1 ?? $match->created_at];
        $stale = array_filter($seen, fn ($at) => $at->lt($cut));
        if ($stale === []) {
            return false;
        }
        asort($stale);
        $channel = array_key_first($stale);
        $now = now();

        $saved = $this->running()->whereKey($match->id)->whereNull('away_channel')
            ->whereRaw("COALESCE(seen_at_{$channel}, created_at) < ?", [$cut])
            ->update(['away_channel' => $channel, 'away_since' => $now]);
        if ($saved === 0) {
            return false; // volvió, o se marcó en otro barrido
        }

        $this->notify($match, 1 - $channel, away: true, secondsLeft: (int) config('stramers.disconnect_grace_seconds'));
        ForfeitIfAway::dispatch($match->id, $channel, $now->getTimestamp())->delay($now->copy()->addSeconds((int) config('stramers.disconnect_grace_seconds')));

        return true;
    }

    private function running(): Builder
    {
        return GameMatch::query()->where('status', MatchStatus::Started->value)->where('mode', MatchMode::Friend->value);
    }

    private function notify(GameMatch $match, int $toChannel, bool $away, int $secondsLeft = 0): void
    {
        $toId = $toChannel === 0 ? $match->user_id : $match->opponent_id;
        if ($toId === null) { // cuenta borrada (GAP-061): nadie a quien avisar
            return;
        }

        try {
            RivalPresenceChanged::dispatch($toId, $match->id, $away, $secondsLeft);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}

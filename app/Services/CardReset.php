<?php

namespace App\Services;

use App\Enums\MatchStatus;
use App\Models\GameMatch;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Reinicia la colección de un jugador: la deja como al registrarse, con el kit inicial y su «Mazo inicial» seleccionado (GAP-089).
 * No toca monedas, XP, logros, amistades, mensajes, historial ni tutorial. El kit sale de StarterKit, su única fuente.
 *
 * Una transacción por jugador y bloqueo del jugador primero. Si el kit falla (catálogo sin sembrar), no cambia nada.
 */
class CardReset
{
    public function __construct(private readonly StarterKit $kit) {}

    /**
     * Qué cambiaría el reinicio, sin escribir nada.
     *
     * @return array{nick: string, cards_before: int, cards_after: int, decks_deleted: int, active_match: bool}
     *
     * @throws RuntimeException si el catálogo no tiene el kit inicial.
     */
    public function preview(User $user): array
    {
        $this->kit->catalogIds(); // el simulacro falla igual que fallaría el reinicio

        return [
            'nick' => $user->nick,
            'cards_before' => $user->cards()->count(),
            'cards_after' => count(config('stramers.starter_kit')),
            'decks_deleted' => $user->decks()->count(),
            'active_match' => $this->hasActiveMatch($user),
        ];
    }

    /**
     * @return array{nick: string, cards_before: int, cards_after: int, decks_deleted: int, active_match: bool}
     *
     * @throws RuntimeException si el catálogo no tiene el kit inicial (no se cambia nada).
     */
    public function reset(User $user): array
    {
        return DB::transaction(function () use ($user) {
            // Primero el jugador, como el resto de servicios.
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            $report = $this->preview($locked);

            // La partida en curso sigue: su mazo se fotografió al empezar. El mazo seleccionado pasa a null por la clave foránea.
            // Las filas de card_deck se van por la cascada de la clave foránea.
            $locked->decks()->delete();
            $locked->cards()->detach();

            $this->kit->grant($locked);

            $report['cards_after'] = $locked->cards()->count();

            return $report;
        });
    }

    private function hasActiveMatch(User $user): bool
    {
        return GameMatch::where('status', MatchStatus::Started->value)
            ->where(fn ($q) => $q->where('user_id', $user->id)->orWhere('opponent_id', $user->id))
            ->exists();
    }
}

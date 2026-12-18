<?php

namespace App\Http\Resources;

use App\Models\Card;
use App\Models\User;
use App\Services\Achievements;
use App\Services\Cosmetics;
use App\Services\DifficultyRecord;
use App\Services\FavoriteCards;
use App\Services\FriendMatchHistory;
use App\Services\PlayerStats;
use App\Services\Progression;
use Illuminate\Support\Carbon;

/**
 * Perfil público de un jugador (CAP15-F01). Lista blanca de campos: se construye a mano y nunca se serializa
 * el modelo `User` (error de la rama `joel`, docs/tech/legado.md). No lleva email, monedas, mazos, rol, ids ni
 * nada de la cuenta (CAP15-F01-AC03; GAP-030); el test de claves exactas falla si se añade un campo.
 */
class PublicProfile
{
    public function __construct(
        private readonly DifficultyRecord $record,
        private readonly FriendMatchHistory $friendMatches,
        private readonly Achievements $achievements,
        private readonly Progression $progression,
        private readonly PlayerStats $stats,
        private readonly FavoriteCards $favorites,
        private readonly Cosmetics $cosmetics,
    ) {}

    /** @return array<string, mixed> */
    public function for(User $viewer, User $player): array
    {
        $unlocked = $this->achievements->unlockedAt($player);
        // Solo los logros que siguen en logros.json, en su orden, con la fecha de desbloqueo.
        $list = $this->achievements->all()->filter(fn (array $a) => $unlocked->has($a['slug']))->values()
            ->map(fn (array $a) => [
                'slug' => $a['slug'],
                'name' => $a['name'],
                'description' => $a['description'],
                'icon' => $a['icon'],
                'unlocked_at' => Carbon::parse($unlocked->get($a['slug']))->toIso8601String(),
            ])->all();

        // Insignias: todas las del catálogo; las que faltan van con candado, sin fecha (v0.6/33).
        $badges = $this->achievements->all()->values()->map(fn (array $a) => [
            'slug' => $a['slug'],
            'name' => $a['name'],
            'icon' => $a['icon'],
            'unlocked' => $unlocked->has($a['slug']),
        ])->all();

        $own = $viewer->is($player);
        $xp = (int) $player->xp;

        return [
            'nick' => $player->nick,
            'own' => $own,
            'level' => $this->progression->levelFor($xp),
            // Barra de nivel del cartel (v0.6/33): solo la proporción, no la experiencia.
            'level_ratio' => $this->progression->progressFor($xp)['ratio'],
            'stats' => $this->stats->for($player),
            'favorites' => $this->favorites->for($player),
            // Reverso, marco y avatar equipados (v0.6/46): solo cosmética.
            'equipped' => $this->cosmetics->equipped($player),
            'badges' => $badges,
            // Para elegir favoritas: solo quien mira su propio perfil recibe sus cartas.
            'owned_cards' => $own ? $player->cards()->where('cards.is_token', false)->get()->map->toCatalogArray()->all() : [],
            // Solo la fecha (GAP-030): la hora de alta no aporta nada.
            'joined_at' => $player->created_at?->toDateString(),
            // Solo partidas válidas (CAP11-F01-AC12), por dificultad.
            'record' => $this->record->for($player),
            // Aparte (CAP18-F03-AC02, GAP-059): solo dos recuentos; ni el rival ni el detalle de las partidas.
            'friend_record' => $this->friendMatches->record($player),
            'collection' => [
                'owned' => $player->cards()->where('cards.is_token', false)->count(),
                'total' => Card::where('is_token', false)->count(),
            ],
            'achievements' => $list,
            'unlocked_count' => count($list),
        ];
    }
}

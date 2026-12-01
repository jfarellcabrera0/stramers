<?php

namespace App\Services;

use App\Enums\Difficulty;
use App\Enums\InvitationStatus;
use App\Enums\MatchMode;
use App\Enums\MatchStatus;
use App\Models\Deck;
use App\Models\GameMatch;
use App\Models\MatchInvitation;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Crea la partida entre dos amigos (ADR-0008): `$host` es el canal 0 y `$guest` el canal 1, sin IA, cada uno con su mazo; quién
 * empieza lo sortea el motor y quien empieza segundo recibe un Twitch. Va en dos pasos para que Node corra fuera de la
 * transacción de aceptar (ADR-0006): `prepare` ejecuta el motor y no toca la base; `persist` guarda y exige la invitación
 * aceptada (GAP-043, GAP-048).
 */
class FriendMatchStarter
{
    private const SEED_ATTEMPTS = 5;

    public function __construct(
        private readonly MatchEngine $engine,
        private readonly SeedGenerator $seeds,
        private readonly MatchService $matches,
        private readonly Friends $friends,
        private readonly TurnDeadline $deadlines,
    ) {}

    /** Paso 1, sin transacción: valida jugadores, mazos y amistad y ejecuta el motor. No guarda nada. */
    public function prepare(User $host, Deck $hostDeck, User $guest, Deck $guestDeck): GameMatch
    {
        if ($host->is($guest) || $hostDeck->user_id !== $host->id || $guestDeck->user_id !== $guest->id || ! $this->friends->areFriends($host, $guest)) {
            throw new \InvalidArgumentException('Una partida entre amigos necesita dos amigos distintos, cada uno con un mazo suyo.');
        }

        $snapshot = $this->matches->snapshot();
        $seed = $this->seeds->next();
        $result = $this->engine->createFriend($snapshot, [$this->matches->slugsOf($hostDeck), $this->matches->slugsOf($guestDeck)], $seed);

        $match = new GameMatch;
        $match->user_id = $host->id;
        $match->deck_id = $hostDeck->id;
        $match->opponent_id = $guest->id;
        $match->opponent_deck_id = $guestDeck->id;
        $match->mode = MatchMode::Friend;
        $match->status = MatchStatus::Started;
        $match->difficulty = Difficulty::Normal->value; // sin IA: el valor no se usa
        $match->seed = $seed;
        $match->catalog_snapshot = $snapshot;
        $match->state = $result['state'];
        $match->seq = 0;
        $match->last_response = MatchResponse::friend(0, $result, 0);

        return $match;
    }

    /**
     * Paso 2: guarda la partida preparada. La invitación debe estar aceptada, ser de esos dos jugadores y no tener ya partida.
     *
     * @throws UniqueConstraintViolationException si la semilla ya la usa otra partida del anfitrión
     */
    public function persist(GameMatch $match, MatchInvitation $invitation): GameMatch
    {
        if ($invitation->status !== InvitationStatus::Accepted || $invitation->match_id !== null || $invitation->from_id !== $match->user_id || $invitation->to_id !== $match->opponent_id) {
            throw new \InvalidArgumentException('Una partida entre amigos necesita una invitación aceptada entre los dos y sin partida.');
        }
        // El primer turno empieza al guardar la partida: plazo del servidor y vencimiento en la cola tras el commit (GAP-053).
        $match->turn_ends_at = $this->deadlines->newDeadline();
        DB::transaction(fn () => $match->save()); // punto de guardado bajo la transacción de aceptar (GAP-037)
        $this->deadlines->schedule($match->id, $match->state['turn'], $match->turn_ends_at);

        return $match;
    }

    /** Los dos pasos juntos, con nueva semilla si choca la del anfitrión (único (user_id, seed)). */
    public function start(User $host, Deck $hostDeck, User $guest, Deck $guestDeck, MatchInvitation $invitation): GameMatch
    {
        for ($attempt = 1; ; $attempt++) {
            $match = $this->prepare($host, $hostDeck, $guest, $guestDeck);
            try {
                return $this->persist($match, $invitation);
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= self::SEED_ATTEMPTS) {
                    throw $e;
                }
            }
        }
    }
}

<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\CardReset;
use Illuminate\Console\Command;
use Throwable;

/**
 * Reinicia la colección de un jugador (por su nick) o de todos: kit inicial y «Mazo inicial» (GAP-089).
 * Como el rol de administrador (CAP01-F03-AC03), se hace fuera de la web. La regla vive en CardReset.
 */
class ResetCards extends Command
{
    protected $signature = 'stramers:reiniciar-cartas
        {nick? : Nick exacto del jugador a reiniciar}
        {--todos : Reinicia a todos los jugadores (pide escribir REINICIAR)}
        {--force : Con --todos, no pide confirmación (para ejecuciones sin terminal)}
        {--dry-run : No escribe nada: dice a quién afectaría y qué perdería}';

    protected $description = 'Reinicia las cartas de un jugador o de todos al kit inicial y su Mazo inicial';

    public function handle(CardReset $reset): int
    {
        $nick = $this->argument('nick');
        $all = (bool) $this->option('todos');

        if (($nick === null) === (! $all)) {
            $this->error('Indica exactamente una forma: el nick de un jugador o --todos.');

            return self::FAILURE;
        }

        $user = null;
        if (! $all) {
            // Nick exacto: «ANA» no es «ana» aunque la base de datos no distinga mayúsculas.
            $user = User::where('nick', $nick)->get()->first(fn (User $u) => $u->nick === $nick);
            if (! $user) {
                $similar = User::whereRaw('lower(nick) = ?', [mb_strtolower($nick)])->value('nick');
                $this->error("No existe ningún jugador con el nick «{$nick}»".($similar ? ". ¿Quizá «{$similar}»?" : '.'));

                return self::FAILURE;
            }
        }

        $total = $all ? User::count() : 1;
        $dryRun = (bool) $this->option('dry-run');
        $this->info(($dryRun ? 'Simulacro: ' : '').'afecta a '.$total.' jugador(es).');

        // Reiniciar a un solo jugador por su nick no pide confirmación; --force con nick no cambia nada.
        if ($all && ! $dryRun && ! $this->option('force') && $this->ask('Escribe REINICIAR para confirmar') !== 'REINICIAR') {
            $this->error('No confirmado. No se ha cambiado nada.');

            return self::FAILURE;
        }

        $users = $all ? User::lazyById() : [$user];

        $cards = 0;
        $decks = 0;
        $failed = 0;

        foreach ($users as $user) {
            try {
                $r = $dryRun ? $reset->preview($user) : $reset->reset($user);
            } catch (Throwable $e) {
                $failed++;
                $this->error("{$user->nick}: no se ha reiniciado ({$e->getMessage()})");

                continue;
            }

            $cards += $r['cards_before'];
            $decks += $r['decks_deleted'];
            $this->line("{$r['nick']}: {$r['cards_before']} → {$r['cards_after']} cartas, {$r['decks_deleted']} mazos borrados");
            if ($r['active_match']) {
                $this->warn("{$r['nick']}: tiene una partida en curso; sigue con el mazo con el que empezó.");
            }
        }

        $done = $total - $failed;
        $this->info(($dryRun ? 'Simulacro: se reiniciarían' : 'Reiniciados').": {$done} jugador(es), {$cards} cartas antes, {$decks} mazos borrados, {$failed} con error.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}

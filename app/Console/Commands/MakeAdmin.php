<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * El rol de administrador se concede fuera de la web (CAP01-F03-AC03).
 */
class MakeAdmin extends Command
{
    protected $signature = 'stramers:admin {email : Email del jugador al que se concede el rol}';

    protected $description = 'Concede el rol de administrador a un jugador';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('No existe ningún jugador con ese email.');

            return self::FAILURE;
        }

        // is_admin no es asignable en masa: se fuerza solo desde la consola.
        $user->forceFill(['is_admin' => true])->save();
        $this->info("{$user->nick} ({$user->email}) es ahora administrador.");

        return self::SUCCESS;
    }
}

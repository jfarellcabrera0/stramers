<?php

namespace App\Console\Commands;

use App\Services\Invitations;
use Illuminate\Console\Command;

class ExpireInvitations extends Command
{
    protected $signature = 'invitations:expire';

    protected $description = 'Pasa a caducada la invitación pendiente que lleva más de 2 minutos sin respuesta (CAP18-F01-AC02)';

    public function handle(Invitations $invitations): int
    {
        $this->info("Invitaciones caducadas: {$invitations->expireStale()}");

        return self::SUCCESS;
    }
}

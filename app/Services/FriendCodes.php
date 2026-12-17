<?php

namespace App\Services;

use App\Models\User;

/**
 * Código de amigo (GAP-095): prefijo y caracteres aleatorios, único por jugador.
 * El formato sale de `config/stramers.php` (`friend_code`).
 */
class FriendCodes
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /** Genera un código que ningún jugador tiene todavía. */
    public function generate(): string
    {
        $prefix = (string) config('stramers.friend_code.prefix');
        $length = (int) config('stramers.friend_code.length');

        do {
            $suffix = '';
            for ($i = 0; $i < $length; $i++) {
                $suffix .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
            $code = $prefix.$suffix;
        } while (User::where('friend_code', $code)->exists());

        return $code;
    }

    /** Busca al jugador por su código, sin distinguir mayúsculas. */
    public function find(string $code): ?User
    {
        return User::where('friend_code', mb_strtoupper(trim($code)))->first();
    }
}

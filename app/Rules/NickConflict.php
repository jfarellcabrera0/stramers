<?php

namespace App\Rules;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

/**
 * La base de datos es la última barrera de la unicidad del nick (GAP-031): si dos peticiones pasan
 * `ValidNick` a la vez, la segunda choca con el índice y aquí se convierte en el mismo error de validación.
 */
class NickConflict
{
    public const MESSAGE = 'Ese nick ya está en uso';

    /**
     * @param  string|null  $errorBag  Bolsa de errores de la validación original (Jetstream usa una propia).
     *
     * @throws UniqueConstraintViolationException si la violación no es del nick
     */
    public static function convert(UniqueConstraintViolationException $e, ?string $errorBag = null): never
    {
        if (! self::isNickViolation($e)) {
            throw $e;
        }

        $exception = ValidationException::withMessages(['nick' => self::MESSAGE]);

        throw $errorBag ? $exception->errorBag($errorBag) : $exception;
    }

    /**
     * Decide con el índice, las columnas o el mensaje del driver (sin la SQL ni los bindings, que pueden
     * contener «nick» en un email o un nombre). Nombres: SQLite `index 'users_nick_lower_unique'` o
     * `users.nick`; Postgres `users_nick_lower_unique`/`users_nick_unique`; MySQL `users.users_nick_unique`.
     */
    private static function isNickViolation(UniqueConstraintViolationException $e): bool
    {
        $names = ['users_nick_lower_unique', 'users_nick_unique', 'users.nick'];

        if (in_array($e->index, ['users_nick_lower_unique', 'users_nick_unique'], true) || in_array('nick', $e->columns, true)) {
            return true;
        }

        $driverMessage = $e->getPrevious()?->getMessage() ?? '';

        foreach ($names as $name) {
            if (str_contains($driverMessage, $name)) {
                return true;
            }
        }

        return false;
    }
}

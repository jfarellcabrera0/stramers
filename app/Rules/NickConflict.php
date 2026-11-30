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
        if (! str_contains(strtolower($e->getMessage()), 'nick')) {
            throw $e;
        }

        $exception = ValidationException::withMessages(['nick' => self::MESSAGE]);

        throw $errorBag ? $exception->errorBag($errorBag) : $exception;
    }
}

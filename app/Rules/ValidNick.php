<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Nick de jugador: 3 a 20 caracteres (letras, números y guion bajo) y único sin distinguir mayúsculas.
 */
class ValidNick implements ValidationRule
{
    public const PATTERN = '/^[A-Za-z0-9_]{3,20}$/';

    public function __construct(private readonly ?int $ignoreUserId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match(self::PATTERN, $value)) {
            $fail('El nick debe tener de 3 a 20 caracteres: letras, números y guion bajo');

            return;
        }

        $taken = User::query()
            ->whereRaw('lower(nick) = ?', [mb_strtolower($value)])
            ->when($this->ignoreUserId, fn ($query) => $query->where('id', '!=', $this->ignoreUserId))
            ->exists();

        if ($taken) {
            $fail('Ese nick ya está en uso');
        }
    }
}

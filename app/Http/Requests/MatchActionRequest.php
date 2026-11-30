<?php

namespace App\Http\Requests;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * La acción que el navegador envía a la partida (CAP11-F01-AC08, OT-007): forma cerrada por tipo y 4 KB como máximo.
 * Solo comprueba la forma; si la acción es legal en este momento lo decide el motor.
 */
class MatchActionRequest extends FormRequest
{
    /** OT-007: tamaño máximo de una acción, en bytes. */
    public const MAX_BYTES = 4096;

    private const MAX_HAND_INDEX = 20;

    public function authorize(): bool|Response
    {
        // Solo el dueño; cualquier otro jugador recibe 404 antes de validar el cuerpo (no se revela qué partidas existen).
        return Gate::forUser($this->user())->inspect('play', $this->route('match'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $type = $this->input('action.type');
        $target = fn (string $attribute, mixed $value, \Closure $fail) => is_int($value) && $value > 0 || $value === 'face'
            ? null
            : $fail('El objetivo debe ser un creador o «face».');

        $rules = [
            'seq' => ['required', 'integer', 'min:1'],
            'action' => ['bail', 'required', 'array', fn ($a, $v, $fail) => strlen($this->getContent()) > self::MAX_BYTES ? $fail('La acción es demasiado grande.') : null],
            'action.type' => ['required', 'string', Rule::in(['endTurn', 'play', 'attack'])],
        ];

        // Lista cerrada de claves por tipo de acción.
        if ($type === 'play') {
            $rules['action'][] = 'array:type,handIndex,targets';
            $rules['action.handIndex'] = ['required', 'integer:strict', 'min:0', 'max:'.self::MAX_HAND_INDEX];
            $rules['action.targets'] = ['present', 'array', 'max:2'];
            $rules['action.targets.*'] = [$target];
        } elseif ($type === 'attack') {
            $rules['action'][] = 'array:type,attacker,target';
            $rules['action.attacker'] = ['required', 'integer:strict', 'min:1'];
            $rules['action.target'] = ['required', $target];
        } else {
            $rules['action'][] = 'array:type';
        }

        return $rules;
    }
}

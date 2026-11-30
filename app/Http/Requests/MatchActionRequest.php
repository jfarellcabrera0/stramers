<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MatchActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        // Unidad v0.2/01: solo se admite pasar el turno; jugar y atacar llegan en v0.2/02. Lista cerrada de claves.
        return [
            'seq' => ['required', 'integer', 'min:1'],
            'action' => ['required', 'array:type'],
            'action.type' => ['required', 'string', Rule::in(['endTurn'])],
        ];
    }
}

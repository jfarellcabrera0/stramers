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
        return [
            'seq' => ['required', 'integer', 'min:1'],
            'action' => ['required', 'array'],
            'action.type' => ['required', Rule::in(['play', 'attack', 'endTurn'])],
            'action.handIndex' => ['nullable', 'integer', 'min:0'],
            'action.targets' => ['nullable', 'array', 'max:2'],
            'action.attacker' => ['nullable', 'integer'],
            'action.target' => ['nullable'],
        ];
    }
}

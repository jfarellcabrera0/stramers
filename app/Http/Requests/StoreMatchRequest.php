<?php

namespace App\Http\Requests;

use App\Models\GameMatch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'result' => ['required', Rule::in(GameMatch::RESULTS)],
            'turns' => ['required', 'integer', 'between:1,200'],
            // La semilla del servidor cabe en 31 bits; se admite hasta un entero sin signo de 32 bits.
            'seed' => ['required', 'integer', 'between:0,4294967295'],
            'deck_id' => ['required', 'integer'],
        ];
    }
}

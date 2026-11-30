<?php

namespace App\Http\Requests;

use App\Enums\Difficulty;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * «Jugar» (CAP12-F01): el jugador solo elige la dificultad, de una lista cerrada. Una distinta de easy, normal o hard
 * no es válida (422 en peticiones JSON). Si no llega, la partida es normal (GAP-023). El mazo nunca viene de la petición.
 */
class StartMatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['difficulty' => ['sometimes', 'required', 'string', Rule::enum(Difficulty::class)]];
    }

    public function difficulty(): Difficulty
    {
        return Difficulty::tryFrom((string) $this->validated('difficulty', 'normal')) ?? Difficulty::Normal;
    }
}

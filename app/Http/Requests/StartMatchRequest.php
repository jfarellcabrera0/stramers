<?php

namespace App\Http\Requests;

use App\Enums\Difficulty;
use App\Services\DifficultyRecord;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * «Jugar» (CAP12-F01): el jugador solo elige la dificultad, de una lista cerrada. Una distinta de easy, normal o hard
 * no es válida (422 en peticiones JSON). Si no llega, se usa la última que usó o Normal (GAP-023). El mazo nunca viene de la petición.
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

    /** La elegida; por omisión, la propuesta del menú (última usada o Normal). */
    public function difficulty(): Difficulty
    {
        return Difficulty::from($this->validated('difficulty') ?? app(DifficultyRecord::class)->suggested($this->user()));
    }
}

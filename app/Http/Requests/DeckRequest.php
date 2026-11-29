<?php

namespace App\Http\Requests;

use App\Models\Deck;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Reglas de construcción de un mazo (CAP06-F01-AC03, OQ-005 opción A): nombre de 1 a 30 caracteres y
 * exactamente 20 cartas distintas de la colección del jugador de la sesión que no sean invocaciones.
 */
class DeckRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Al editar, solo el dueño pasa; para el resto responde 404 antes de validar nada.
        if ($deck = $this->route('deck')) {
            Gate::forUser($this->user())->authorize('update', $deck);
        }

        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:'.Deck::NAME_MAX],
            'cards' => ['required', 'array', 'size:'.Deck::SIZE],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'El mazo necesita un nombre',
            'name.max' => 'El nombre no puede superar '.Deck::NAME_MAX.' caracteres',
            'cards.required' => 'Un mazo tiene exactamente '.Deck::SIZE.' cartas',
            'cards.array' => 'Las cartas del mazo no son válidas',
            'cards.size' => 'Un mazo tiene exactamente '.Deck::SIZE.' cartas',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->has('cards')) {
                return;
            }

            $ids = $this->input('cards');
            foreach ($ids as $id) {
                if (! (is_int($id) || (is_string($id) && ctype_digit($id)))) {
                    $validator->errors()->add('cards', 'Hay cartas que no son válidas');

                    return;
                }
            }

            $ids = array_map('intval', $ids);
            if (count(array_unique($ids)) !== count($ids)) {
                $validator->errors()->add('cards', 'Hay cartas repetidas: no puede haber dos copias de la misma');

                return;
            }

            // Solo cuentan las cartas de la colección del jugador de la sesión.
            $owned = $this->user()->cards()->whereIn('cards.id', $ids)->get(['cards.id', 'cards.is_token']);

            if ($owned->count() !== count($ids)) {
                $validator->errors()->add('cards', 'Solo puedes usar cartas de tu colección');
            } elseif ($owned->contains('is_token', true)) {
                $validator->errors()->add('cards', 'Las invocaciones no van en el mazo');
            }
        }];
    }

    /** @return array<int, int> */
    public function cardIds(): array
    {
        return array_map('intval', $this->validated('cards'));
    }
}

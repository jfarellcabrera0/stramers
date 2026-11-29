<?php

namespace App\Http\Requests\Admin;

use App\Models\Card;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_admin;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $needsStats = fn () => $this->input('category') !== 'meme';
        $card = $this->route('card');

        $rules = [
            // Al editar, la unicidad no cuenta a la propia carta.
            'name' => ['required', 'string', 'min:2', 'max:255', Rule::unique('cards', 'name')->ignore($card)],
            'category' => ['required', Rule::in(Card::CATEGORIES)],
            'rarity' => ['required', Rule::in(Card::RARITIES)],
            'cost' => ['required', 'integer', 'between:0,30'],
            'atk' => [Rule::requiredIf($needsStats), 'nullable', 'integer', 'between:0,30'],
            'hp' => [Rule::requiredIf($needsStats), 'nullable', 'integer', 'between:0,30'],
            'text' => ['nullable', 'string', 'max:255'],
            // 2 MB como máximo. El límite de dimensiones evita imágenes enormes que agotarían la memoria al redimensionar.
            'image' => ['nullable', 'bail', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'dimensions:max_width=4000,max_height=4000'],
        ];

        if ($card) {
            // El slug es inmutable (ADR-0003): no se valida ni se usa; si llega, se ignora.
            $rules['obtainable'] = ['sometimes', 'boolean'];
        } else {
            $rules['slug'] = ['required', 'string', 'regex:/^[a-z0-9-]{2,40}$/', Rule::unique('cards', 'slug')];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre es obligatorio',
            'name.min' => 'El nombre debe tener entre 2 y 255 caracteres',
            'name.max' => 'El nombre debe tener entre 2 y 255 caracteres',
            'name.unique' => 'Ya existe una carta con ese nombre',
            'obtainable.boolean' => 'El valor de «obtenible» no es válido',
            'slug.required' => 'El slug es obligatorio',
            'slug.unique' => 'Ya existe una carta con ese slug',
            'slug.regex' => 'El slug debe tener de 2 a 40 caracteres: minúsculas, números y guion',
            'category.required' => 'Elige una categoría',
            'category.in' => 'La categoría no es válida',
            'rarity.required' => 'Elige una rareza',
            'rarity.in' => 'La rareza no es válida',
            'cost.required' => 'El coste es obligatorio',
            'cost.integer' => 'El coste debe ser un número entero entre 0 y 30',
            'cost.between' => 'El coste debe ser un número entero entre 0 y 30',
            'atk.required' => 'El daño es obligatorio',
            'atk.integer' => 'El daño debe ser un número entero entre 0 y 30',
            'atk.between' => 'El daño debe ser un número entero entre 0 y 30',
            'hp.required' => 'La vida es obligatoria',
            'hp.integer' => 'La vida debe ser un número entero entre 0 y 30',
            'hp.between' => 'La vida debe ser un número entero entre 0 y 30',
            'text.max' => 'El texto no puede superar 255 caracteres',
            'image.file' => 'La imagen no es válida',
            'image.mimes' => 'La imagen debe ser PNG, JPG o WebP',
            'image.max' => 'La imagen no puede superar 2 MB',
            'image.dimensions' => 'La imagen no puede superar 4000 × 4000 píxeles',
        ];
    }
}

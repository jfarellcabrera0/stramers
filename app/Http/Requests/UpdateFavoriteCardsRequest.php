<?php

namespace App\Http\Requests;

use App\Services\FavoriteCards;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class UpdateFavoriteCardsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'cards' => ['present', 'array', 'max:'.FavoriteCards::MAX],
            'cards.*' => ['string', 'distinct', function (string $attribute, mixed $slug, Closure $fail) {
                // Solo cartas que el jugador tiene (v0.6/33).
                if (! $this->user()->cards()->where('cards.is_token', false)->where('cards.slug', $slug)->exists()) {
                    $fail('Solo puedes elegir cartas que tienes.');
                }
            }],
        ];
    }
}

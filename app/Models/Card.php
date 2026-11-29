<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Card extends Model
{
    protected $fillable = [
        'slug', 'name', 'category', 'rarity', 'cost', 'atk', 'hp',
        'text', 'obtainable', 'is_token', 'image_path',
    ];

    protected function casts(): array
    {
        return [
            'cost' => 'integer',
            'atk' => 'integer',
            'hp' => 'integer',
            'obtainable' => 'boolean',
            'is_token' => 'boolean',
        ];
    }

    /** URL pública de la imagen subida, o null si la carta no tiene imagen (se usa el sprite). */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn () => $this->image_path ? Storage::disk('public')->url($this->image_path) : null);
    }
}

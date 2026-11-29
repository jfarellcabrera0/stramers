<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
}

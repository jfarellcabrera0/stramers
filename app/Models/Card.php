<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Card extends Model
{
    public const CATEGORIES = ['streamer', 'youtuber', 'meme', 'construccion'];

    public const RARITIES = ['comun', 'rara', 'epica', 'legendaria'];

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

    /** URL de la imagen subida (relativa al host de la petición), o null si no hay imagen y se usa el sprite. */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn () => $this->image_path ? asset('storage/'.$this->image_path) : null);
    }
}

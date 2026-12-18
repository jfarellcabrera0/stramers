<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Card extends Model
{
    public const CATEGORIES = ['streamer', 'youtuber', 'meme', 'lugar'];

    public const RARITIES = ['comun', 'rara', 'epica', 'legendaria'];

    /** Lugar que se juega siempre en la mesa, también con el experimento de escenarios apagado (CAP19-F02-AC03). */
    public const BOARD_PLACE = 'andorra';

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

    /** Escenarios nuevos: los lugares que no son Andorra. Solo existen como tales con el experimento encendido (CAP19-F02-AC03). */
    public function scopeStageOnly(Builder $query): void
    {
        $query->where('category', 'lugar')->where('slug', '!=', self::BOARD_PLACE);
    }

    /** Catálogo para jugadores: sin invocaciones, por rareza (legendaria primero) y coste ascendente (GAP-003). */
    public function scopeCatalog(Builder $query): void
    {
        $query->where('is_token', false)
            ->orderByRaw("case rarity when 'legendaria' then 0 when 'epica' then 1 when 'rara' then 2 else 3 end")
            ->orderBy('cost')
            ->orderBy('name');
    }

    /** @return array<string, mixed> Carta en el formato de las props de catálogo y colección. */
    public function toCatalogArray(): array
    {
        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'category' => $this->category,
            'rarity' => $this->rarity,
            'cost' => $this->cost,
            'atk' => $this->atk,
            'hp' => $this->hp,
            'text' => $this->text,
            'obtainable' => $this->obtainable,
            'is_token' => $this->is_token,
            'image_url' => $this->image_url,
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('created_at');
    }

    /** Copias máximas que se pueden tener y llevar en un mazo de una carta de esa rareza (GAP-095). */
    public static function maxCopies(string $rarity): int
    {
        return (int) config("stramers.max_copies.{$rarity}", 1);
    }
}

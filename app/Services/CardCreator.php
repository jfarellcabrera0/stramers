<?php

namespace App\Services;

use App\Models\Card;
use Illuminate\Http\UploadedFile;
use Throwable;

class CardCreator
{
    public function __construct(private readonly CardImageStore $images) {}

    /**
     * Crea una carta nueva. Siempre nace no obtenible y no es invocación (CAP03-F01-AC04).
     * Los memes no tienen daño ni vida (CAP02-F01-AC02).
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?UploadedFile $image = null): Card
    {
        $isMeme = $data['category'] === 'meme';

        $imagePath = $image ? $this->images->store($image, $data['slug']) : null;

        try {
            return Card::create([
                'slug' => $data['slug'],
                'name' => $data['name'],
                'category' => $data['category'],
                'rarity' => $data['rarity'],
                'cost' => $data['cost'],
                'atk' => $isMeme ? null : $data['atk'],
                'hp' => $isMeme ? null : $data['hp'],
                'text' => $data['text'] ?? '',
                'obtainable' => false,
                'is_token' => false,
                'image_path' => $imagePath,
            ]);
        } catch (Throwable $e) {
            // Si la carta no se guarda, no se queda una imagen huérfana.
            $this->images->delete($imagePath);

            throw $e;
        }
    }
}

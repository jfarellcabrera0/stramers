<?php

namespace App\Services;

use App\Models\Card;
use Illuminate\Http\UploadedFile;
use Throwable;

/**
 * Edita una carta existente. El slug es inmutable (ADR-0003) y una invocación nunca es obtenible
 * (CAP02-F01-AC03). Las colecciones y los mazos referencian la carta por id, así que no se tocan.
 */
class CardUpdater
{
    public function __construct(private readonly CardImageStore $images) {}

    /** @param  array<string, mixed>  $data */
    public function update(Card $card, array $data, ?UploadedFile $image = null): Card
    {
        $isMeme = $data['category'] === 'meme';
        $previous = $card->image_path;
        $newPath = $image ? $this->images->store($image, $card->slug) : null;

        try {
            $card->update([
                'name' => $data['name'],
                'category' => $data['category'],
                'rarity' => $data['rarity'],
                'cost' => $data['cost'],
                'atk' => $isMeme ? null : $data['atk'],
                'hp' => $isMeme ? null : $data['hp'],
                'text' => $data['text'] ?? '',
                'obtainable' => $card->is_token ? false : (bool) ($data['obtainable'] ?? $card->obtainable),
                'image_path' => $newPath ?? $previous,
            ]);
        } catch (Throwable $e) {
            // Si la carta no se guarda, no se queda la imagen nueva y se conserva la anterior.
            $this->images->delete($newPath);

            throw $e;
        }

        // Solo cuando la carta ya está guardada se borra la imagen que sustituye.
        if ($newPath) {
            $this->images->delete($previous);
        }

        return $card;
    }
}

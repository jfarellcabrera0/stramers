<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Guarda la imagen de una carta en el disco público, recortada y redimensionada a 274×364 (PNG).
 * Usa GD nativo: no añade dependencias (ADR-0003, CAP03-F01-AC03).
 */
class CardImageStore
{
    public const WIDTH = 274;

    public const HEIGHT = 364;

    public const DISK = 'public';

    /** Devuelve la ruta guardada, relativa al disco. */
    public function store(UploadedFile $file, string $slug): string
    {
        $source = @imagecreatefromstring($file->get());
        if ($source === false) {
            throw new RuntimeException('La imagen no se puede leer.');
        }

        $sw = imagesx($source);
        $sh = imagesy($source);

        // Recorte centrado que conserva la proporción (GAP-005).
        $scale = max(self::WIDTH / $sw, self::HEIGHT / $sh);
        $cropW = (int) round(self::WIDTH / $scale);
        $cropH = (int) round(self::HEIGHT / $scale);
        $cropX = intdiv($sw - $cropW, 2);
        $cropY = intdiv($sh - $cropH, 2);

        $target = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagefill($target, 0, 0, imagecolorallocatealpha($target, 0, 0, 0, 127));
        imagecopyresampled($target, $source, 0, 0, $cropX, $cropY, self::WIDTH, self::HEIGHT, $cropW, $cropH);

        ob_start();
        imagepng($target);
        $png = ob_get_clean();

        $path = 'cards/'.$slug.'-'.Str::lower(Str::random(8)).'.png';

        if (! Storage::disk(self::DISK)->put($path, $png)) {
            throw new RuntimeException('No se pudo guardar la imagen.');
        }

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path) {
            Storage::disk(self::DISK)->delete($path);
        }
    }
}

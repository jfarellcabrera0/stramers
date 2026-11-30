<?php

namespace App\Services;

/** Elige la semilla de cada partida. Es un servicio para poder fijarla en los tests (se sustituye en el contenedor). */
class SeedGenerator
{
    public function next(): int
    {
        return random_int(1, 2 ** 31 - 1);
    }
}

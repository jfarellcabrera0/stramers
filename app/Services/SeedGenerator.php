<?php

namespace App\Services;

/**
 * Elige la semilla de cada partida: 16 bytes del generador criptográfico del sistema, en 32 caracteres hexadecimales
 * (128 bits, CAP11-F01-AC14, GAP-015). Es una cadena y no un entero para no perder bits en PHP ni en JavaScript.
 * Es un servicio para poder fijarla en los tests (se sustituye en el contenedor).
 */
class SeedGenerator
{
    public function next(): string
    {
        return bin2hex(random_bytes(16));
    }
}

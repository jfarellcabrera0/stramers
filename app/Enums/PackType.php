<?php

namespace App\Enums;

/**
 * Tipos de sobre de la tienda. Es el contrato que usan el escaparate y PackOpener (v0.1/11).
 * Las rarezas que puede contener cada uno vienen de CAP05-F02-AC02; el precio, de config/stramers.php.
 */
enum PackType: string
{
    case Normal = 'normal';
    case Super = 'super';
    case Mega = 'mega';

    public function label(): string
    {
        return match ($this) {
            self::Normal => 'Normal',
            self::Super => 'Súper',
            self::Mega => 'Mega',
        };
    }

    /** Precio en monedas. */
    public function price(): int
    {
        return (int) config("stramers.packs.{$this->value}.price");
    }

    /** @return array<int, string> */
    public function rarities(): array
    {
        return match ($this) {
            self::Normal => ['comun', 'rara'],
            self::Super => ['comun', 'rara', 'epica'],
            self::Mega => ['rara', 'epica', 'legendaria'],
        };
    }
}

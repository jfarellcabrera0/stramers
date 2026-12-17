<?php

namespace App\Exceptions;

use RuntimeException;

/** El cosmético no se puede comprar o equipar (v0.6/46). `$reason`: owned, locked, not_owned. */
class CosmeticUnavailable extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct("Cosmético no disponible: {$reason}");
    }
}

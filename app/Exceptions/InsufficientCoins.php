<?php

namespace App\Exceptions;

use RuntimeException;

class InsufficientCoins extends RuntimeException
{
    public function __construct(public readonly int $balance, public readonly int $required)
    {
        parent::__construct("Saldo insuficiente: hay {$balance} monedas y hacen falta {$required}.");
    }
}

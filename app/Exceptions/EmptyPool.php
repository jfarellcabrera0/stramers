<?php

namespace App\Exceptions;

use RuntimeException;

/** No hay cartas obtenibles (y que no sean invocación) de las rarezas del sobre. */
class EmptyPool extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('No hay cartas obtenibles de las rarezas de este sobre.');
    }
}

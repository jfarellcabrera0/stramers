<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Monedas
    |--------------------------------------------------------------------------
    |
    | Los valores del juego viven aquí (ADR-0004). Saldo inicial decidido en OQ-002 (opción A).
    |
    */

    'starting_coins' => (int) env('STRAMERS_STARTING_COINS', 2000),

];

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

    /*
    |--------------------------------------------------------------------------
    | Sobres
    |--------------------------------------------------------------------------
    |
    | Precio en monedas de cada sobre (OQ-002, opción A, decidida por el responsable).
    | Las rarezas de cada sobre están en App\Enums\PackType.
    |
    */

    'packs' => [
        'normal' => ['price' => (int) env('STRAMERS_PACK_NORMAL_PRICE', 1000)],
        'super' => ['price' => (int) env('STRAMERS_PACK_SUPER_PRICE', 2500)],
        'mega' => ['price' => (int) env('STRAMERS_PACK_MEGA_PRICE', 5000)],
    ],

];

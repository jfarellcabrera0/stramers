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
    | Kit inicial
    |--------------------------------------------------------------------------
    |
    | Cartas que recibe un jugador al registrarse (OQ-003, opción C): las 16 comunes del catálogo
    | y 4 raras (GAP-008). Con ellas se monta un mazo de 20 cartas distintas.
    |
    */

    'starter_kit' => [
        // 16 comunes
        'paracetamor', 'tonacho', 'streamer', 'hottub', 'garmy', 'andiamo', 'programador', 'otaku',
        'mldr', 'barbeq', 'chungus', 'lucille', 'shylily', 'esport', 'callate', 'piromancia',
        // 4 raras
        'horcus', 'mixwell', 'asmr', 'lag',
    ],

    /*
    |--------------------------------------------------------------------------
    | Sobres
    |--------------------------------------------------------------------------
    |
    | Precio en monedas de cada sobre (OQ-002, opción A, decidida por el responsable).
    | Las rarezas de cada sobre están en App\Enums\PackType.
    |
    */

    /*
    | Monedas que da una carta repetida, según su rareza (CAP05-F02-AC08, OQ-021, opción A). Regla CAP05-F02-AC09:
    | para todo sobre, CARDS_PER_PACK x la repetida más valiosa que puede contener < su precio. La hace cumplir
    | PackEconomyTest (CI) y la comprueba AppServiceProvider al arrancar en local y testing.
    */

    'duplicate_coins' => [
        'comun' => 50,
        'rara' => 100,
        'epica' => 300,
        'legendaria' => 800,
    ],

    /*
    | Recompensa por victoria válida (OQ-011, opción A, decidida por el responsable): monedas según la dificultad
    | de la partida y número máximo de victorias recompensadas por día natural en `timezone`. Pasado el tope la
    | victoria cuenta, pero no da monedas (CAP11-F02).
    */

    'rewards' => [
        'coins' => ['easy' => 50, 'normal' => 100, 'hard' => 200],
        'daily_cap' => 5,
        'timezone' => 'Europe/Madrid',
    ],

    /*
    | Experiencia y nivel (OQ-014, opción A, decidida por el responsable): XP base por resultado, multiplicada por la
    | dificultad y redondeada hacia abajo. Pasar del nivel N al N+1 cuesta `level_step` x N XP, hasta `max_level`.
    | Cada nivel nuevo da `level_reward` monedas (0 = ninguna).
    */

    'xp' => [
        'base' => ['win' => 30, 'draw' => 15, 'lose' => 10],
        'multiplier' => ['easy' => 1, 'normal' => 1.5, 'hard' => 2],
        'level_step' => 100,
        'max_level' => 50,
        'level_reward' => 200,
    ],

    /*
    | Motor de combate en el servidor (ADR-0006, OT-007, OT-008): Node lanzado en cada acción.
    */

    'engine' => [
        'node' => env('STRAMERS_NODE_BINARY', 'node'),
        'timeout' => (int) env('STRAMERS_ENGINE_TIMEOUT', 3),
        // Solo los tests lo cambian con config() (script de prueba); null = resources/js/Game/server/cli.js.
        'script' => null,
    ],

    /*
    | Invitaciones a partidas entre amigos (OQ-018, abierta con defecto propuesto): segundos hasta que caducan.
    */

    'invitations' => [
        'ttl_seconds' => (int) env('STRAMERS_INVITATION_TTL', 120),
        // Segundos que espera aceptar a los cerrojos «iniciar partida» de los dos jugadores antes de pedir que se reintente (GAP-048).
        'lock_wait_seconds' => (int) env('STRAMERS_INVITATION_LOCK_WAIT', 2),
    ],

    /*
    | Tiempo de turno en las partidas entre amigos (CAP18-F02-AC04 y AC05, OT-010, OQ-019): segundos que dura un turno, segundos
    | finales en los que los dos ven la cuenta atrás y turnos agotados SEGUIDOS tras los que se pierde por abandono.
    */

    'turn_seconds' => (int) env('STRAMERS_TURN_SECONDS', 75),
    'turn_countdown_seconds' => 15,
    'turn_timeouts_to_forfeit' => (int) env('STRAMERS_TURN_TIMEOUTS_TO_FORFEIT', 3),

    /*
    | Desconexión en partidas entre amigos (CAP18-F02-AC06, OQ-018, GAP-056): el navegador late cada 15 s; sin latido durante
    | `presence_timeout_seconds` se le da por desconectado y, si no vuelve en `disconnect_grace_seconds`, pierde por abandono.
    | El umbral (90 s) supera la limitación de temporizadores de las pestañas ocultas (Chrome, hasta uno por minuto tras 5 min): un latido cada 60 s no se marca.
    */

    'presence_timeout_seconds' => (int) env('STRAMERS_PRESENCE_TIMEOUT', 90),
    'disconnect_grace_seconds' => (int) env('STRAMERS_DISCONNECT_GRACE', 120),

    'packs' => [
        'normal' => ['price' => (int) env('STRAMERS_PACK_NORMAL_PRICE', 1000)],
        'super' => ['price' => (int) env('STRAMERS_PACK_SUPER_PRICE', 2500)],
        'mega' => ['price' => (int) env('STRAMERS_PACK_MEGA_PRICE', 5000)],
    ],

];

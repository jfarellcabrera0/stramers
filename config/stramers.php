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

    /*
    |--------------------------------------------------------------------------
    | Código de amigo
    |--------------------------------------------------------------------------
    |
    | Prefijo y caracteres del código de amigo (GAP-095). Cifras provisionales del diseño.
    |
    */

    'friend_code' => [
        'prefix' => 'ST-',
        'length' => 4,
    ],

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
    | Copias máximas de una carta, en la colección y en un mazo, según su rareza (GAP-095, cifras provisionales):
    | 2 de cada carta y 1 si es legendaria. Una repetida por encima del límite da monedas (`duplicate_coins`).
    */

    'max_copies' => [
        'comun' => 2,
        'rara' => 2,
        'epica' => 2,
        'legendaria' => 1,
    ],

    /*
    | Monedas que da una carta repetida, según su rareza (CAP05-F02-AC08, OQ-021). Regla (CAP05-F02-AC09): 5 repetidas
    | de la rareza más valiosa de un sobre deben valer menos que su precio; si cambias un valor o un precio,
    | PackEconomyTest comprueba que ningún sobre da beneficio.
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
        // Sobre sin abrir por cada victoria válida (GAP-095, cifras provisionales). Sin tope diario. `count` 0 = ninguno.
        'won_pack' => ['type' => 'normal', 'count' => 1],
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

    /*
    | Tutorial (v0.4/07, CAP22-F01-AC02): semilla y mazos fijos de la partida guiada, contra la IA Normal. La semilla hace que empiece
    | el jugador (GAP-066) y que las manos y los `uid` de `resources/js/Game/tutorial/steps.js` sean siempre los mismos (GAP-078).
    | Si cambias el catálogo, un mazo o la IA, TutorialTest y steps.test.js dicen si los pasos siguen valiendo.
    */

    'tutorial' => [
        'seed' => '00000000000000000000000000000014',
        'player_deck' => [
            'streamer', 'otaku', 'programador', 'tonacho', 'andiamo', 'hottub', 'mldr', 'paracetamor', 'garmy', 'callate',
            'streamer', 'otaku', 'programador', 'tonacho', 'andiamo', 'hottub', 'mldr', 'paracetamor', 'garmy', 'callate',
        ],
        'ai_deck' => [
            'streamer', 'otaku', 'tonacho', 'andiamo', 'hottub', 'mldr', 'paracetamor', 'garmy', 'programador', 'hottub',
            'streamer', 'otaku', 'tonacho', 'andiamo', 'hottub', 'mldr', 'paracetamor', 'garmy', 'programador', 'hottub',
        ],
    ],

    /*
    | Misiones diarias y semanales (v0.6/45, GAP-095). Cifras provisionales del diseño. `type`: `matches_played` (partidas válidas
    | terminadas), `wins` (victorias), `streamers_played` (cartas streamer jugadas) o `days_played` (días distintos con partida).
    | Recompensa: `coins` y/o `pack` (tipo de sobre sin abrir). Las diarias se renuevan a medianoche y la semanal el lunes, en
    | la zona de `rewards.timezone`.
    */

    'missions' => [
        'daily' => [
            ['key' => 'play_3', 'title' => 'Juega 3 partidas', 'type' => 'matches_played', 'target' => 3, 'coins' => 50],
            ['key' => 'win_1', 'title' => 'Gana una partida', 'type' => 'wins', 'target' => 1, 'pack' => 'normal'],
            ['key' => 'streamers_10', 'title' => 'Juega 10 streamers', 'type' => 'streamers_played', 'target' => 10, 'coins' => 50],
        ],
        'weekly' => [
            ['key' => 'days_5', 'title' => 'Juega 5 días distintos de la semana', 'type' => 'days_played', 'target' => 5, 'coins' => 200, 'pack' => 'normal'],
        ],
    ],

    /*
    | Estado en línea de los amigos (v0.6/48, GAP-095, cifras provisionales): un jugador está «en el menú» si usó la web hace menos de
    | `online_seconds`; si no, está desconectado. `seen_throttle_seconds` es cada cuánto se guarda su última actividad.
    */

    'presence' => [
        'online_seconds' => (int) env('STRAMERS_ONLINE_SECONDS', 300),
        'seen_throttle_seconds' => 60,
    ],

    'packs' => [
        'normal' => ['price' => (int) env('STRAMERS_PACK_NORMAL_PRICE', 1000)],
        'super' => ['price' => (int) env('STRAMERS_PACK_SUPER_PRICE', 2500)],
        'mega' => ['price' => (int) env('STRAMERS_PACK_MEGA_PRICE', 5000)],
    ],

    /*
    |--------------------------------------------------------------------------
    | Cosméticos (v0.6/46, GAP-095)
    |--------------------------------------------------------------------------
    |
    | Reversos de carta, marcos de perfil y avatares. Cifras de ejemplo del diseño, provisionales. Cada uno
    | se compra por `price` monedas o se desbloquea al llegar a `unlock_level`. No dan ventaja en partida.
    |
    */

    'cosmetics' => [
        ['slug' => 'reverso-nocturno', 'kind' => 'card_back', 'name' => 'Reverso nocturno', 'price' => 400],
        ['slug' => 'reverso-glitch', 'kind' => 'card_back', 'name' => 'Reverso glitch', 'price' => 600],
        ['slug' => 'reverso-clasico', 'kind' => 'card_back', 'name' => 'Reverso clásico', 'unlock_level' => 12],
        ['slug' => 'marco-dorado', 'kind' => 'frame', 'name' => 'Marco dorado', 'price' => 400],
        ['slug' => 'marco-neon', 'kind' => 'frame', 'name' => 'Marco neón', 'price' => 250],
        ['slug' => 'marco-veterano', 'kind' => 'frame', 'name' => 'Marco veterano', 'unlock_level' => 25],
        ['slug' => 'avatar-llamas', 'kind' => 'avatar', 'name' => 'Avatar llamas', 'price' => 250],
        ['slug' => 'avatar-directo', 'kind' => 'avatar', 'name' => 'Avatar directo', 'price' => 400],
        ['slug' => 'avatar-estrella', 'kind' => 'avatar', 'name' => 'Avatar estrella', 'price' => 600],
    ],

];

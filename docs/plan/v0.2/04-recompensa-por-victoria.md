---
{"scheduling": {"version": 1, "id": "v0.2/04", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 4, "tier": "L", "dependencies": [{"task": "v0.2/02", "gate": "start"}], "domains": ["PRG", "COL", "CMB"], "paths": ["app/Services/Progression.php", "app/Enums/CoinReason.php", "config/stramers.php", "app/Services/MatchCloser.php", "resources/js/Pages/Match/Play.vue", "tests/Feature/Progression/MatchRewardTest.php"], "hotspots": ["config/stramers.php", "app/Enums/CoinReason.php"]}}
---
# Unidad v0.2/04: Una victoria válida da monedas según la dificultad, con un tope diario

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.2-04-recompensa-por-victoria`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.2/02](02-partidas-no-validas-y-abandonadas.md) (start).

## Qué construir
Primer dominio PRG: las victorias válidas dan monedas a través de `Wallet`, con un tope diario y un aviso claro en la pantalla de fin.

## Alcance y camino
Servicio, configuración y pantalla de fin.

## Dominios afectados
PRG (Progresión), COL (Colección y monedas), CMB (Combate). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `app/Services/Progression.php`: rewardMatch: monedas (luego XP y logros) (planificada)
- `app/Enums/CoinReason.php`: match_reward (existente)
- `config/stramers.php`: recompensas por dificultad y tope diario (existente)
- `app/Services/MatchCloser.php`: llama a Progression dentro de la transacción (existente)
- `resources/js/Pages/Match/Play.vue`: «+N monedas» y aviso de tope (existente)
- `tests/Feature/Progression/MatchRewardTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP11-F02-AC01:** Dada una victoria válida, entonces el jugador recibe la recompensa en monedas configurada para la dificultad de la partida, con un movimiento de monedas de motivo «recompensa de partida». La pantalla de fin muestra «+N monedas».
- **CAP11-F02-AC02:** Dado un jugador que ya ha cobrado el número máximo de victorias recompensadas del día (según la configuración), cuando gana otra partida válida, entonces la victoria cuenta pero no da monedas, y la pantalla de fin indica que ya ha llegado al máximo de hoy.
- **CAP11-F02-AC03:** Dada una derrota, un empate o una partida no válida, entonces no da monedas.

## Contratos de implementación
El tope cuenta las partidas `valid` con `reward_coins > 0` del día natural en `Europe/Madrid`. `reward_coins` se guarda en la partida, así que un segundo cierre no vuelve a abonar (v0.2/02).

## Ajustes y glosario
Recompensa, Monedas, Partida válida, Dificultad.

## Diseño
Chip «+N monedas» con el color `--coin` en la pantalla de fin.

## Relaciones y prerrequisitos
**OQ-011 (valores).** Sin resolver, se usan los del defecto A desde la configuración y se anota como GAP. ADR-0004.

## Primer checkpoint
Falla primero `test_CAP11_F02_AC01_victoria_valida_abona_recompensa`.

## Definition of Done
- [ ] test_CAP11_F02_AC01_victoria_valida_abona_segun_dificultad_con_movimiento
- [ ] test_CAP11_F02_AC02_tope_diario_cuenta_victoria_sin_monedas_y_avisa (incluye el cambio de día en Europe/Madrid)
- [ ] test_CAP11_F02_AC03_derrota_empate_e_invalida_no_dan_monedas
- [ ] CI en verde

## Tamaño y planificación
Tier **L**. L: monedas (`Wallet`) dentro de la transacción del cierre.

## Fuera de alcance
Experiencia, nivel y logros.

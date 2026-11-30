---
{"scheduling": {"version": 1, "id": "v0.2.1/01", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 1, "tier": "L", "dependencies": [], "domains": ["CMB"], "paths": ["resources/js/Game/engine/rng.js", "resources/js/Game/engine/state.js", "app/Services/SeedGenerator.php", "database/migrations/*_widen_matches_seed.php", "resources/js/Game/sim/", "tests/"], "hotspots": ["resources/js/Game/", "database/migrations/"]}}
---
# Unidad v0.2.1/01: La semilla y el azar de la partida tienen 128 bits y no se pueden adivinar

## Identidad y resultado
- **Tipo:** fix. **Rama:** `fix/v0.2.1-01-semilla-128-bits`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.

## Qué construir
Sustituir mulberry32 (32 bits) por un generador con 128 bits de estado y que el servidor genere semillas de 128 bits, para que el estado visible del jugador no permita adivinar la semilla por fuerza bruta (GAP-015).

## Alcance y camino
Motor, servicio de semillas y una migración. El motor sigue siendo determinista y su interfaz no cambia. Las partidas grabadas de v0.2/05 (Normal igual que v0.1) se regeneran una vez y quedan como las nuevas partidas de referencia. Las partidas `started` existentes se abandonan en la migración, porque su `state.rng` es del generador anterior.

## Dominios afectados
CMB (Combate). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Game/engine/rng.js`: generador con 128 bits de estado (por ejemplo, sfc32), con la misma interfaz (existente)
- `resources/js/Game/engine/state.js`: sembrar el estado a partir de la semilla de 128 bits (existente)
- `app/Services/SeedGenerator.php`: 16 bytes de random_bytes, en hexadecimal (existente)
- `database/migrations/*_widen_matches_seed.php`: seed como cadena de 32 caracteres hexadecimales; las partidas antiguas se conservan (planificada)
- `resources/js/Game/sim/`: semillas del informe de equilibrio y de las partidas grabadas (existente)
- `tests/`: fixtures y semillas regeneradas (existente)

## Criterios de aceptación
- **CAP11-F01-AC14:** Dada una partida nueva, entonces su semilla tiene al menos 128 bits elegidos al azar por el servidor y el generador de azar del motor tiene al menos 128 bits de estado, de modo que el estado visible del jugador no permite deducir la semilla por fuerza bruta.

## Contratos de implementación
La semilla viaja como cadena hexadecimal de 32 caracteres y nunca sale del servidor (CAP11-F01-AC07). `state.rng` pasa a ser un array de 4 enteros sin signo de 32 bits, serializable en JSON. La simulación y los tests de equilibrio aceptan semillas enteras pequeñas, que se expanden de forma determinista a 128 bits.

## Ajustes y glosario
Semilla, Motor de combate.

## Diseño
No aplica.

## Relaciones y prerrequisitos
GAP-015 (resuelto), ADR-0006. El test de equilibrio (CAP12-F02-AC02) debe seguir en verde con semillas nuevas; si una semilla queda fuera de rango solo por cambiar el azar, se elige otra semilla separada y se explica en el PR. Las cartas no se tocan.

## Primer checkpoint
Falla primero `test_CAP11_F01_AC14_semilla_de_128_bits` (hoy `random_int` hasta 2^31).

## Definition of Done
- [ ] test_CAP11_F01_AC14_semilla_de_128_bits_y_unica
- [ ] CAP11_F01_AC14 el generador tiene 128 bits de estado y es determinista (Vitest)
- [ ] CAP08_F01_AC04 y CAP12_F01_AC02 siguen en verde con las fixtures regeneradas
- [ ] CAP12_F02_AC02 sigue dentro de rangos
- [ ] test_partidas_started_antiguas_se_abandonan_en_la_migracion
- [ ] CI en verde

## Tamaño y planificación
Tier **L**. L: cambia una pieza del motor que usan el servidor, la IA y la simulación.

## Fuera de alcance
Cambiar reglas o cartas.

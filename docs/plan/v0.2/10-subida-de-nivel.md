---
{"scheduling": {"version": 1, "id": "v0.2/10", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 10, "tier": "M", "dependencies": [{"task": "v0.2/09", "gate": "start"}], "domains": ["PRG", "COL"], "paths": ["app/Services/Progression.php", "app/Enums/CoinReason.php", "resources/js/Pages/Match/Play.vue", "tests/Feature/Progression/LevelUpTest.php"], "hotspots": ["app/Enums/CoinReason.php"]}}
---
# Unidad v0.2/10: Subir de nivel da monedas y se celebra en la pantalla de fin

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.2-10-subida-de-nivel`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.2/09](09-experiencia-y-nivel.md) (start).

## Qué construir
Al cruzar uno o varios niveles con una partida, se abona la recompensa de cada nivel nuevo y la pantalla de fin lo muestra.

## Alcance y camino
Servicio e interfaz.

## Dominios afectados
PRG (Progresión), COL (Colección y monedas). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `app/Services/Progression.php`: detectar subidas (también varias de golpe) y abonar (existente)
- `app/Enums/CoinReason.php`: level_up (existente)
- `resources/js/Pages/Match/Play.vue`: «¡Nivel N!» (existente)
- `tests/Feature/Progression/LevelUpTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP13-F01-AC03:** Dado un jugador que sube de nivel, entonces recibe las monedas configuradas para el nuevo nivel (pueden ser 0) con un movimiento de motivo «subida de nivel», y la pantalla de fin muestra «¡Nivel N!».

## Contratos de implementación
Un movimiento de monedas por cada nivel cruzado, con `meta.level`. Todo dentro de la transacción del cierre.

## Ajustes y glosario
Nivel, Recompensa.

## Diseño
Cartel retro «¡Nivel N!», como el banner de turno del prototipo.

## Relaciones y prerrequisitos
OQ-014.

## Primer checkpoint
Falla primero `test_CAP13_F01_AC03_subir_nivel_abona_y_muestra`.

## Definition of Done
- [ ] test_CAP13_F01_AC03_subir_un_nivel_abona_y_muestra
- [ ] test_CAP13_F01_AC03_cruzar_dos_niveles_abona_ambos
- [ ] test_nivel_maximo_no_abona_mas
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M: monedas.

## Fuera de alcance
Recompensas que no sean monedas.

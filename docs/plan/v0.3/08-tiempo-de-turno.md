---
{"scheduling": {"version": 1, "id": "v0.3/08", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 8, "tier": "M", "dependencies": [{"task": "v0.3/07", "gate": "start"}], "domains": ["CMB", "PLT"], "paths": ["app/Jobs/TurnTimeout.php", "app/Services/MatchService.php", "resources/js/Pages/Match/Play.vue", "config/stramers.php", "tests/Feature/Match/TurnTimeoutTest.php"], "hotspots": ["config/stramers.php"]}}
---
# Unidad v0.3/08: Cada turno dura 75 segundos con cuenta atrás y el servidor lo pasa al agotarse

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.3-08-tiempo-de-turno`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.3/07](07-jugada-del-rival-en-tiempo-real.md) (start).

## Qué construir
Tiempo de turno controlado por el servidor, con la cuenta atrás visible para los dos y la derrota por abandono tras varios turnos agotados seguidos.

## Alcance y camino
Trabajo en cola, servicio, configuración e interfaz.

## Dominios afectados
CMB (Combate), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `app/Jobs/TurnTimeout.php`: pasa el turno si el seq no ha cambiado (planificada)
- `app/Services/MatchService.php`: turn_ends_at y programar el trabajo en cada turno (existente)
- `resources/js/Pages/Match/Play.vue`: cuenta atrás en los últimos 15 s (existente)
- `config/stramers.php`: duración del turno y turnos agotados seguidos (existente)
- `tests/Feature/Match/TurnTimeoutTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP18-F02-AC04:** Dado un turno, entonces dura como máximo 75 segundos. Los dos jugadores ven una cuenta atrás en los últimos 15 segundos y, si se agota, el servidor pasa el turno.
- **CAP18-F02-AC05:** Dado un jugador que agota seguidos el número de turnos de OQ-019, entonces pierde la partida por abandono.

## Contratos de implementación
`turn_ends_at` viaja en `view`. El navegador calcula la cuenta atrás con la hora del servidor (se corrige el desfase al recibir cada `view`).

## Ajustes y glosario
Tiempo de turno.

## Diseño
Contador pixelado rojo en los últimos 15 s, con pitido si el sonido está activado.

## Relaciones y prerrequisitos
OT-010 y OQ-019 (resuelta: 3 turnos, configurable).

## Primer checkpoint
Falla primero `test_CAP18_F02_AC04_turno_agotado_pasa_solo`.

## Definition of Done
- [ ] test_CAP18_F02_AC04_turno_agotado_pasa_solo_y_no_si_el_seq_cambio
- [ ] test_CAP18_F02_AC05_n_turnos_agotados_seguidos_pierde
- [ ] Vitest: la cuenta atrás aparece en los últimos 15 s
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M.

## Fuera de alcance
Turnos de duración elegible.

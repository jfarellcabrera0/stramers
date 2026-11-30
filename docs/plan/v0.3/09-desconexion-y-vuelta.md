---
{"scheduling": {"version": 1, "id": "v0.3/09", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 9, "tier": "M", "dependencies": [{"task": "v0.3/07", "gate": "start"}], "domains": ["CMB", "PLT"], "paths": ["app/Jobs/ForfeitIfAway.php", "app/Listeners/PresenceChanged.php", "resources/js/Pages/Match/Play.vue", "tests/Feature/Match/DisconnectTest.php"], "hotspots": []}}
---
# Unidad v0.3/09: Si un jugador se desconecta, tiene 2 minutos para volver o pierde

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.3-09-desconexion-y-vuelta`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.3/07](07-jugada-del-rival-en-tiempo-real.md) (start).

## Qué construir
Detectar que el rival ha salido, avisar al otro, darle 2 minutos y retomar si vuelve.

## Alcance y camino
Webhooks o eventos de presencia de Reverb, trabajo en cola e interfaz.

## Dominios afectados
CMB (Combate), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `app/Jobs/ForfeitIfAway.php`: derrota por abandono si no ha vuelto (planificada)
- `app/Listeners/PresenceChanged.php`: salidas y entradas del canal de presencia (planificada)
- `resources/js/Pages/Match/Play.vue`: «Esperando a <nick>» (existente)
- `tests/Feature/Match/DisconnectTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP18-F02-AC06:** Dado un jugador que pierde la conexión, entonces el rival ve «Esperando a <nick>», el turno sigue corriendo y, si no vuelve en 2 minutos, pierde por abandono. Si vuelve antes, retoma la partida en el mismo punto.

## Contratos de implementación
Volver dentro del plazo cancela la derrota (el trabajo comprueba si el jugador está presente). El tiempo de turno sigue corriendo mientras tanto (v0.3/08).

## Ajustes y glosario
Partida entre amigos.

## Diseño
Banner «Esperando a <nick>… 1:45».

## Relaciones y prerrequisitos
ADR-0008.

## Primer checkpoint
Falla primero `test_CAP18_F02_AC06_sin_volver_en_2_minutos_pierde`.

## Definition of Done
- [ ] test_CAP18_F02_AC06_sin_volver_en_2_minutos_pierde
- [ ] test_CAP18_F02_AC06_vuelve_a_tiempo_y_retoma
- [ ] Prueba manual cerrando un navegador, documentada en el PR
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M.

## Fuera de alcance
Reconectar a otra partida.

---
{"scheduling": {"version": 1, "id": "v0.4/01", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 1, "tier": "L", "dependencies": [], "domains": ["CMB", "CAT", "PLT"], "paths": ["config/stramers.php", "resources/js/Game/engine/state.js", "resources/js/Game/engine/rules.js", "resources/js/Game/engine/view.js", "app/Services/MatchService.php", "resources/js/Components/Match/StageTile.vue", "tests/Feature/Match/StageTest.php"], "hotspots": ["resources/js/Game/", "config/stramers.php"]}}
---
# Unidad v0.4/01: Tracer: con el interruptor encendido, Andorra se juega en el escenario compartido y se ve entre las dos mesas

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.4-01-tracer-escenario`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.

## Qué construir
Fontanería completa del escenario con una sola carta: con el interruptor encendido, Andorra va a la zona de escenario (no a la mesa), cura según su efecto de escenario, no se puede atacar y se ve entre las dos mesas. Con el interruptor apagado, todo es exactamente v0.3.

## Alcance y camino
Configuración, motor, servidor e interfaz. Solo Andorra; la categoría y los escenarios nuevos llegan en v0.4/02.

## Dominios afectados
CMB (Combate), CAT (Catálogo), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `config/stramers.php`: experiments.stage (STRAMERS_ESCENARIOS) (existente)
- `resources/js/Game/engine/state.js`: state.stage y experiments en createMatch (existente)
- `resources/js/Game/engine/rules.js`: jugar un lugar en el escenario; Andorra como escenario (existente)
- `resources/js/Game/engine/view.js`: stage en viewFor (existente)
- `app/Services/MatchService.php`: pasar el interruptor al crear la partida (existente)
- `resources/js/Components/Match/StageTile.vue`: ficha del escenario (planificada)
- `tests/Feature/Match/StageTest.php`: tests con Node real (planificada)

## Criterios de aceptación
- **CAP19-F01-AC01:** Dado el experimento activado, entonces cada partida tiene una zona de escenario compartida por los dos canales, que empieza vacía y que los dos jugadores ven.
- **CAP19-F01-AC02:** Dado un escenario en la mano, cuando un jugador lo juega pagando su coste, entonces queda en la zona de escenario como suyo. Si ya había otro escenario, de cualquiera de los dos, el anterior se descarta.
- **CAP19-F01-AC03:** Dado un escenario en juego, entonces no ocupa ningún hueco de la mesa, no ataca y no puede ser objetivo de ataques, daño, silencio ni destrucción.
- **CAP19-F01-AC04:** Dado un escenario en juego, entonces permanece hasta que alguien juegue otro escenario.
- **CAP19-F01-AC06:** Dado el experimento desactivado, entonces el juego es igual que en v0.3: Andorra se juega en la mesa, los escenarios nuevos no son obtenibles y las partidas grabadas dan el mismo resultado.
- **CAP19-F03-AC01:** Dado un escenario en juego, entonces se ve en el centro de la mesa, entre las dos mesas, con el color de su dueño y la indicación «tuyo» o «del rival». Al tocarlo se abre en grande. En pantallas de 600 px o menos no aparece desplazamiento horizontal.

## Contratos de implementación
Según docs/tech/arquitectura.md (sección v0.4). El interruptor se fija al crear la partida y viaja en el estado. Las partidas grabadas y el informe de equilibrio con el interruptor apagado no cambian (CAP19-F01-AC06).

## Ajustes y glosario
Escenario, Lugar, Echar un escenario.

## Diseño
Ficha pixelada en la franja del turno con el sprite del lugar, borde con el color del dueño y la etiqueta «tuyo» o «del rival». Si no hay escenario: «Sin escenario».

## Relaciones y prerrequisitos
OQ-023 (interruptor). OQ-022 (valores de Andorra como escenario: sin resolver, cura 2 y coste 2 como en la propuesta, con un GAP).

## Primer checkpoint
Falla primero `test_CAP19_F01_AC02_jugar_andorra_la_pone_en_el_escenario` (Node real, interruptor encendido).

## Definition of Done
- [ ] test_CAP19_F01_AC01_zona_de_escenario_vacia_y_visible_para_los_dos
- [ ] test_CAP19_F01_AC02_jugar_un_lugar_lo_pone_en_el_escenario_y_echa_el_anterior
- [ ] test_CAP19_F01_AC03_el_escenario_no_ocupa_hueco_ni_es_objetivo
- [ ] CAP19_F01_AC04 el escenario sigue hasta que se juega otro (Vitest)
- [ ] CAP19_F01_AC06 con el interruptor apagado las partidas grabadas dan lo mismo y Andorra va a la mesa (Vitest)
- [ ] Prueba manual a 390 px de CAP19-F03-AC01, documentada en el PR (GAP-004)
- [ ] CI en verde

## Tamaño y planificación
Tier **L**. L: cambia el estado del motor, que comparten el servidor, la IA, la simulación y las partidas guardadas.

## Fuera de alcance
Los escenarios nuevos, la IA y la animación de echar un escenario.

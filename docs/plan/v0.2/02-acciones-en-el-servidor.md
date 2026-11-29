---
{"scheduling": {"version": 1, "id": "v0.2/02", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 2, "tier": "L", "dependencies": [{"task": "v0.2/01", "gate": "start"}], "domains": ["CMB", "CAT"], "paths": ["app/Services/MatchService.php", "app/Http/Requests/MatchActionRequest.php", "resources/js/Game/ui/useMatch.js", "resources/js/Pages/Match/Play.vue", "tests/Feature/Match/MatchActionsTest.php"], "hotspots": ["resources/js/Game/"]}}
---
# Unidad v0.2/02: Todas las acciones del jugador las aplica el servidor, sin duplicados y con las cartas del inicio

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.2-02-acciones-en-el-servidor`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.2/01](01-tracer-servidor-dirige-partida.md) (start).

## Qué construir
Jugar cartas (con objetivos) y atacar pasan por el servidor. Las acciones ilegales se rechazan, un reintento no duplica nada y la partida termina en el servidor como partida válida, con resultado, turnos y `stats`. La partida usa siempre la instantánea del catálogo del inicio.

## Alcance y camino
Servidor y navegador. Al terminar esta unidad, la partida vuelve a ser jugable de principio a fin como en v0.1.

## Dominios afectados
CMB (Combate), CAT (Catálogo). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `app/Services/MatchService.php`: acciones, seq idempotente, 409 de resincronización y fin (existente)
- `app/Http/Requests/MatchActionRequest.php`: forma y tamaño de la acción (planificada)
- `resources/js/Game/ui/useMatch.js`: jugar cartas y atacar desde legalActions; reintento con el mismo seq (existente)
- `resources/js/Pages/Match/Play.vue`: acciones de jugar y atacar (existente)
- `tests/Feature/Match/MatchActionsTest.php`: tests con Node real (planificada)

## Criterios de aceptación
- **CAP11-F01-AC08:** Dada una acción del jugador, cuando el navegador la envía, entonces el servidor la aplica con el motor de combate y responde con los eventos, el estado visible y las acciones posibles. Si la acción no es legal, se rechaza con un error de validación y la partida no cambia.
- **CAP11-F01-AC11:** Dada una acción ya aplicada, cuando el navegador la vuelve a enviar con el mismo número de secuencia, entonces no se aplica dos veces y la respuesta es la misma. Dos acciones simultáneas de la misma partida nunca se aplican a la vez.
- **CAP11-F01-AC12:** Dada una partida que el servidor ha llevado hasta el final, entonces es una partida válida: solo estas cuentan en las victorias y derrotas y dan monedas, experiencia o logros.
- **CAP11-F01-AC13:** Dada una partida en curso, cuando un administrador edita una de sus cartas, entonces la partida sigue usando los valores que tenían las cartas al empezar.

## Contratos de implementación
Un `seq` repetido devuelve `last_response`. Un `seq` adelantado o atrasado devuelve 409 con el `view` actual. Solo el dueño puede actuar (404 si no lo es). El bloqueo de la fila (`lockForUpdate`) serializa las acciones simultáneas. El fin y las recompensas van en la misma transacción que la última acción (las recompensas llegan en v0.2/04).

## Ajustes y glosario
Acción, Partida válida, Estado visible.

## Diseño
Igual que v0.1: con la acción en vuelo, los botones se desactivan; si hay un error, aviso «No se ha podido aplicar, inténtalo de nuevo».

## Relaciones y prerrequisitos
OT-007, ADR-0003.

## Primer checkpoint
Falla primero `test_CAP11_F01_AC08_accion_ilegal_422_sin_cambios`.

## Definition of Done
- [ ] test_CAP11_F01_AC08_jugar_carta_y_atacar_por_servidor (Node real)
- [ ] test_CAP11_F01_AC08_accion_ilegal_422_sin_cambios
- [ ] test_CAP11_F01_AC11_mismo_seq_misma_respuesta_y_concurrentes_serializadas
- [ ] test_CAP11_F01_AC12_partida_terminada_en_servidor_es_valida_y_cuenta_en_vd
- [ ] test_CAP11_F01_AC13_editar_carta_durante_partida_no_cambia_la_partida
- [ ] Prueba manual a 390 px de una partida completa, documentada en el PR (GAP-004)
- [ ] CI en verde

## Tamaño y planificación
Tier **L**. L: concurrencia, entrada no confiable y contrato compartido.

## Fuera de alcance
Retomar y abandonar (v0.2/03), recompensas (v0.2/04).

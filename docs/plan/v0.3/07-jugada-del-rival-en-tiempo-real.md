---
{"scheduling": {"version": 1, "id": "v0.3/07", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 7, "tier": "L", "dependencies": [{"task": "v0.3/05", "gate": "start"}], "domains": ["CMB", "PLT"], "paths": ["app/Events/MatchAdvanced.php", "routes/channels.php", "app/Services/MatchService.php", "resources/js/Game/ui/useMatch.js", "tests/Feature/Match/FriendMatchRealtimeTest.php"], "hotspots": ["resources/js/Game/", "routes/channels.php"]}}
---
# Unidad v0.3/07: Cada jugador ve la jugada del rival al momento, paso a paso

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.3-07-jugada-del-rival-en-tiempo-real`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.3/05](05-aceptar-invitacion.md) (start).

## Qué construir
Cuando un jugador actúa, el rival recibe por websocket los pasos de esa acción, filtrados para él, y los ve reproducidos como el turno de la IA. El chat del directo reacciona en cada navegador.

## Alcance y camino
Evento, canal de presencia y navegador.

## Dominios afectados
CMB (Combate), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `app/Events/MatchAdvanced.php`: { seq, steps } filtrados para el rival (planificada)
- `routes/channels.php`: presence-match.{id} (existente)
- `app/Services/MatchService.php`: emitir MatchAdvanced tras aplicar (existente)
- `resources/js/Game/ui/useMatch.js`: reproducir steps recibidos por websocket y resincronizar por seq (existente)
- `tests/Feature/Match/FriendMatchRealtimeTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP18-F02-AC02:** Dada una acción del rival, entonces el otro jugador la ve aparecer sin recargar, reproducida paso a paso como el turno de la IA (CAP11-F01-AC15).
- **CAP18-F02-AC07:** Dada una partida entre amigos, entonces el chat del directo simulado sigue reaccionando para cada jugador desde su punto de vista.

## Contratos de implementación
Si un navegador recibe un `seq` que no es el siguiente, pide el estado con `GET /partidas/{match}` y se resincroniza. El evento nunca lleva información oculta del receptor.

## Ajustes y glosario
Partida entre amigos, Estado visible, Chat del directo.

## Diseño
Igual que el turno de la IA de v0.2.1/02.

## Relaciones y prerrequisitos
ADR-0008, v0.2.1/02.

## Primer checkpoint
Falla primero `test_CAP18_F02_AC02_accion_emite_match_advanced_filtrado_para_el_rival`.

## Definition of Done
- [ ] test_CAP18_F02_AC02_accion_emite_match_advanced_filtrado_para_el_rival
- [ ] Vitest: el navegador aplica steps en orden y se resincroniza ante un hueco de seq
- [ ] CAP18_F02_AC07 el chat reacciona a los eventos del rival (Vitest)
- [ ] Prueba manual con dos navegadores, documentada en el PR
- [ ] CI en verde

## Tamaño y planificación
Tier **L**. L: contrato de tiempo real con información oculta.

## Fuera de alcance
Tiempo de turno y desconexión.

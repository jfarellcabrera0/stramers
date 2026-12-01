---
{"scheduling": {"version": 1, "id": "v0.3.1/02", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 2, "tier": "M", "dependencies": [], "domains": ["CMB", "PLT"], "paths": ["resources/js/Game/ui/rivalFeed.js", "resources/js/Game/ui/reloadView.js", "app/Http/Controllers/MatchController.php", "resources/js/Game/ui/__tests__/", "tests/Feature/Match/FriendMatchPollTest.php"], "hotspots": ["resources/js/Game/"]}}
---
# Unidad v0.3.1/02: Si se pierde un aviso del rival, el navegador se pone al día solo en 10 segundos

## Identidad y resultado
- **Tipo:** fix. **Rama:** `fix/v0.3.1-02-consulta-de-respaldo`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.

## Qué construir
Durante una partida entre amigos, el navegador pregunta cada 10 s por el `seq` actual. Si es mayor que el suyo, se resincroniza como ya hace ante un hueco de `seq` (GAP-052).

## Alcance y camino
Navegador y una respuesta ligera en el servidor.

## Dominios afectados
CMB (Combate), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Game/ui/rivalFeed.js`: consulta de respaldo durante la partida entre amigos (existente)
- `resources/js/Game/ui/reloadView.js`: resincronización (existente)
- `app/Http/Controllers/MatchController.php`: respuesta ligera con el seq actual (existente)
- `resources/js/Game/ui/__tests__/`: tests (existente)
- `tests/Feature/Match/FriendMatchPollTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP18-F02-AC08:** Dado un aviso del rival que no llega por el websocket, entonces el navegador lo detecta en 10 segundos como máximo, consultando al servidor, y se pone al día sin recargar.

## Contratos de implementación
`GET /partidas/{match}?seq=1` responde `{ seq }`, sin datos de la partida. Solo los jugadores de la partida pueden pedirlo (404 para el resto). La consulta se pausa con la pestaña oculta y se reanuda al volver. Usa el latido existente si basta (GAP-056); si el latido ya devuelve el `seq`, no hace falta una ruta nueva.

## Ajustes y glosario
Partida entre amigos, Estado visible.

## Diseño
No aplica.

## Relaciones y prerrequisitos
GAP-052 (resuelto).

## Primer checkpoint
Falla primero `CAP18_F02_AC08 sin aviso, la consulta detecta el seq nuevo y resincroniza` (Vitest con temporizadores simulados).

## Definition of Done
- [ ] CAP18_F02_AC08 sin aviso por websocket, la consulta detecta el seq nuevo y resincroniza en 10 s como máximo (Vitest)
- [ ] test_consulta_de_seq_solo_para_los_jugadores (Feature)
- [ ] Prueba manual parando Reverb a mitad de partida, documentada en el PR
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M: toca el bucle de tiempo real del navegador.

## Fuera de alcance
Consulta de respaldo en las partidas contra la IA (no la necesitan: la respuesta llega en la petición).

---
{"scheduling": {"version": 1, "id": "v0.2.1/02", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 2, "tier": "M", "dependencies": [{"task": "v0.2.1/01", "gate": "integration"}], "domains": ["CMB", "PLT"], "paths": ["resources/js/Game/server/cli.js", "resources/js/Game/engine/view.js", "app/Services/MatchService.php", "resources/js/Game/ui/useMatch.js", "tests/Feature/Match/AiStepsTest.php"], "hotspots": ["resources/js/Game/"]}}
---
# Unidad v0.2.1/02: El turno de la IA se ve acción a acción, como en v0.1

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.2.1-02-turno-ia-paso-a-paso`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.2.1/01](01-semilla-128-bits.md) (integration).

## Qué construir
La respuesta a «Pasar turno» trae `steps: [{ events, view }]`, uno por cada acción de la IA, y el navegador los reproduce con la misma cadencia que v0.1: pausa, embestida, efectos, sonido y chat.

## Alcance y camino
Contrato de la respuesta, motor en el servidor y navegador. Es el mismo mecanismo que usará v0.3 para enseñar la jugada de un amigo.

## Dominios afectados
CMB (Combate), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Game/server/cli.js`: respuesta con `steps` de la IA (existente)
- `resources/js/Game/engine/view.js`: view filtrado por paso (existente)
- `app/Services/MatchService.php`: pasar `steps` y guardarlos en last_response (existente)
- `resources/js/Game/ui/useMatch.js`: reproducir steps con pausas y embestidas (existente)
- `tests/Feature/Match/AiStepsTest.php`: tests con Node real (planificada)

## Criterios de aceptación
- **CAP11-F01-AC15:** Dado el turno de la IA, entonces el navegador lo reproduce acción a acción, con las pausas, embestidas y efectos de v0.1, mostrando tras cada acción lo que el jugador puede ver en ese momento.

## Contratos de implementación
`steps` sustituye a la lista plana de eventos de la IA. Cada `view` está filtrado para el jugador y nunca muestra la mano de la IA. El `view` final sigue en la raíz de la respuesta. Con `prefers-reduced-motion`, los pasos se muestran sin pausas. La respuesta de una acción no supera 64 KB (si lo hace, se omiten los `view` intermedios y solo van eventos).

## Ajustes y glosario
Estado visible, Acción, IA.

## Diseño
Igual que el prototipo v0.10: unos 450 ms entre acciones de la IA y embestida antes de cada ataque.

## Relaciones y prerrequisitos
GAP-013 y GAP-017 (resueltos).

## Primer checkpoint
Falla primero `test_CAP11_F01_AC15_pasar_turno_trae_un_step_por_accion_de_la_ia`.

## Definition of Done
- [ ] test_CAP11_F01_AC15_pasar_turno_trae_un_step_por_accion_de_la_ia_sin_informacion_oculta (Node real)
- [ ] Vitest: useMatch reproduce los steps en orden y con pausas (temporizadores simulados)
- [ ] Prueba manual a 390 px, documentada en el PR (GAP-004)
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M: cambia un contrato compartido, pero acotado a una clave nueva.

## Fuera de alcance
Partidas entre jugadores (v0.3).

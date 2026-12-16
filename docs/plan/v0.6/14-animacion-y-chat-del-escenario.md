---
{"scheduling": {"version": 1, "id": "v0.6/14", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 14, "tier": "S", "dependencies": [{"task": "v0.6/11", "gate": "start"}], "domains": ["CMB", "PLT"], "paths": ["resources/js/Game/ui/effects.js", "resources/js/Game/ui/sound.js", "resources/js/Game/ui/chat.js"], "hotspots": ["resources/js/Game/"]}}
---
# Unidad v0.6/14: Echar un escenario se anima, suena y el chat reacciona

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-14-animacion-y-chat-del-escenario`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.6/11](11-tracer-escenario.md) (start).

## Qué construir
El evento `stageSet` con `replaced` tiene animación (la ficha antigua sale y la nueva entra), sonido y reacción del chat, como el resto de efectos del prototipo.

## Alcance y camino
Solo interfaz.

## Dominios afectados
CMB (Combate), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Game/ui/effects.js`: animación de cambio de escenario (existente)
- `resources/js/Game/ui/sound.js`: sonido (existente)
- `resources/js/Game/ui/chat.js`: frases del chat al echar un escenario (existente)

## Criterios de aceptación
- **CAP19-F03-AC02:** Dado un escenario que echa a otro, entonces el cambio se anima, suena y el chat del directo reacciona.

## Contratos de implementación
Consume `stageSet` sin cambiarlo. Respeta `prefers-reduced-motion`.

## Ajustes y glosario
Escenario, Echar un escenario, Chat del directo.

## Diseño
Animación en pasos (`steps()`), como las demás.

## Relaciones y prerrequisitos
—

## Primer checkpoint
Falla primero el test de componente que comprueba la frase del chat al echar un escenario.

## Definition of Done
- [ ] CAP19_F03_AC02 al echar un escenario hay animación, sonido y frase del chat (Vitest con temporizadores simulados)
- [ ] CI en verde

## Tamaño y planificación
Tier **S**. S: solo interfaz.

## Fuera de alcance
Música.

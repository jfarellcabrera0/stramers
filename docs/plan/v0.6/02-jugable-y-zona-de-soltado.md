---
{"scheduling": {"version": 1, "id": "v0.6/02", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 2, "tier": "S", "dependencies": [{"task": "v0.6/01", "gate": "start"}], "domains": ["CMB"], "paths": ["resources/js/Components/Match/", "resources/js/Pages/Match/Play.vue"], "hotspots": []}}
---
# Unidad v0.6/02: Se ve qué carta se puede jugar, dónde soltarla y cuándo acabar el turno

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-02-jugable-y-zona-de-soltado`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.6/01](01-tracer-cola-de-animaciones.md) (start).
- **Origen:** «Stramers · Rediseño de cartas», página «Rediseño total» (Design, https://claude.ai/code/artifact/af5c2e0d-dd76-45ae-b950-8eb7d22655b4); artboards: Partida y game feel (5 y 6); Dirección §06 (3 y 5). Petición de la persona responsable del 2026-12-16 (GAP-090).

## Qué construir
1. Una carta de la mano lleva borde lima si te llegan los bits y queda apagada si no.
2. Al arrastrar, la zona válida se ilumina, enseña cómo quedará la carta y la carta se inclina hacia ella.
3. El botón FIN DE TURNO late solo cuando no queda ninguna jugada posible.
4. Se puede jugar la siguiente carta mientras la anterior termina de animarse.

## Alcance y camino
Interfaz (Vue) salvo que se diga lo contrario. Sin cambios de reglas del motor, de catálogo ni de economía.

## Dominios afectados
CMB. Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Components/Match/`
- `resources/js/Pages/Match/Play.vue`

## Criterios de aceptación
La spec no tiene ACs para este rediseño. Criterios locales (GAP-090), sin referencia `CAP` salvo las que se citan:
- **Jugable:** dada una mano con una carta de coste ≤ bits y otra de coste > bits, entonces la primera lleva el borde de jugable y la segunda está apagada.
- **Soltado:** dado un arrastre, cuando la carta está sobre una zona válida, entonces la zona se ilumina.
- **Fin de turno:** dado que no queda ninguna jugada, entonces el botón late; si queda alguna, no.

## Contratos de implementación
«Jugada posible» se calcula en el cliente con las reglas que ya expone el motor (bits, huecos libres, atacantes disponibles). Sin cambios de servidor.

## Ajustes y glosario
Términos de `GLOSSARY.md` (bits, viewers, sobre, mesa, invocación…). «Expansión» no está en el glosario: si se usa en la interfaz, hay que añadirlo antes con un PR de documentación.

## Diseño
Artboards citados en «Origen». Tiempos, tamaños y colores salen de ahí; si chocan con `docs/design/estilo.md`, manda `estilo.md` hasta que se actualice.

## Relaciones y prerrequisitos
GAP-090. Preguntas abiertas en el [PLAN](PLAN.md).

## Primer checkpoint
El primer test del DoD falla; el camino mínimo que lo pasa es el punto 1 de «Qué construir».

## Definition of Done
- [ ] Test del criterio «Jugable»
- [ ] Test del criterio «Soltado»
- [ ] Test del criterio «Fin de turno»
- [ ] Respeta `prefers-reduced-motion` donde haya movimiento
- [ ] Sin desplazamiento horizontal a 360 y 390 px
- [ ] CI en verde

## Tamaño y planificación
Tier S.

## Fuera de alcance
Expansiones nuevas con cartas nuevas, «Próximamente», el regalo de 2 sobres al salir una expansión (P2: va con la primera expansión) y cualquier cambio de precios, recompensas o equilibrio.

---
{"scheduling": {"version": 1, "id": "v0.6/08", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 8, "tier": "M", "dependencies": [{"task": "v0.6/02", "gate": "start"}], "domains": ["CMB", "PLT"], "paths": ["resources/js/Pages/Match/Play.vue", "resources/js/Components/Match/", "resources/js/Components/Match/MatchCard.vue", "resources/css/match.css"], "hotspots": []}}
---
# Unidad v0.6/08: La partida en el móvil se juega con una mano: tocar y tocar

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-08-partida-movil-pulgar`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.6/02](02-jugable-y-zona-de-soltado.md) (start).
- **Origen:** «Stramers · Rediseño de cartas», página «Rediseño total» (Design, https://claude.ai/code/artifact/af5c2e0d-dd76-45ae-b950-8eb7d22655b4); artboards: Partida · móvil. Petición de la persona responsable del 2026-12-16 (GAP-090).

## Qué construir
1. Tocar una carta de la mano la sube y hace latir los huecos válidos; tocar el hueco la juega. Arrastrar sigue siendo opcional.
2. Pulsación larga abre la carta entera; deslizar hacia arriba la juega, soltar la cierra.
3. Atacar: tocar a tu criatura y luego al objetivo; el golpe dura 0,6 s y se salta con un toque.
4. Mano, FIN DE TURNO (160×64) y bits en el tercio inferior; objetivos de 84×116; en la mano, cartas compactas.
5. `MatchCard.vue` (mano, inspector y hoja) pasa al diseño de carta de v0.4/10 en versión compacta, como en el artboard: cierra GAP-088.

## Alcance y camino
Interfaz (Vue) salvo que se diga lo contrario. Sin cambios de reglas del motor, de catálogo ni de economía.

## Dominios afectados
CMB, PLT. Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Pages/Match/Play.vue`
- `resources/js/Components/Match/`

## Criterios de aceptación
La spec no tiene ACs para este rediseño. Criterios locales (GAP-090), sin referencia `CAP` salvo las que se citan:
- **Tocar y tocar:** dada una carta jugable, cuando se toca y luego se toca un hueco válido, entonces se juega.
- **Vista ampliada:** cuando se mantiene pulsada una carta, entonces se ve entera; al soltar, se cierra sin jugarla.
- **Tamaños:** a 390 px, FIN DE TURNO mide al menos 160×64 y cada objetivo al menos 84×116.
- **Sin regresión:** los tests de la partida de v0.4 siguen en verde.

## Contratos de implementación
Solo interfaz.

## Ajustes y glosario
Términos de `GLOSSARY.md` (bits, viewers, sobre, mesa, invocación…). «Expansión» no está en el glosario: si se usa en la interfaz, hay que añadirlo antes con un PR de documentación.

## Diseño
Artboards citados en «Origen». Tiempos, tamaños y colores salen de ahí; si chocan con `docs/design/estilo.md`, manda `estilo.md` hasta que se actualice.

## Relaciones y prerrequisitos
GAP-090. Preguntas abiertas en el [PLAN](PLAN.md).

## Primer checkpoint
El primer test del DoD falla; el camino mínimo que lo pasa es el punto 1 de «Qué construir».

## Definition of Done
- [ ] Test del criterio «Tocar y tocar»
- [ ] Test del criterio «Vista ampliada»
- [ ] Test del criterio «Tamaños»
- [ ] Test del criterio «Sin regresión»
- [ ] Respeta `prefers-reduced-motion` donde haya movimiento
- [ ] Sin desplazamiento horizontal a 360 y 390 px
- [ ] CI en verde

## Tamaño y planificación
Tier M.

## Fuera de alcance
Expansiones nuevas con cartas nuevas, «Próximamente», el regalo de 2 sobres al salir una expansión (P2: va con la primera expansión) y cualquier cambio de precios, recompensas o equilibrio.

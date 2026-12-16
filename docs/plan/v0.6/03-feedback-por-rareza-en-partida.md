---
{"scheduling": {"version": 1, "id": "v0.6/03", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 3, "tier": "S", "dependencies": [{"task": "v0.6/01", "gate": "start"}], "domains": ["CMB", "CAT"], "paths": ["resources/js/Game/ui/", "resources/js/Components/Match/"], "hotspots": []}}
---
# Unidad v0.6/03: Jugar una carta responde más fuerte cuanto más rara es

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-03-feedback-por-rareza-en-partida`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.6/01](01-tracer-cola-de-animaciones.md) (start).
- **Origen:** «Stramers · Rediseño de cartas», página «Rediseño total» (Design, https://claude.ai/code/artifact/af5c2e0d-dd76-45ae-b950-8eb7d22655b4); artboards: Dirección §05, columna «Al jugarla en partida». Petición de la persona responsable del 2026-12-16 (GAP-090).

## Qué construir
Al jugar una carta desde la mano:
- **Común:** vuela en arco 280 ms y aterriza con un POP.
- **Rara:** además, anillo azul al aterrizar y 6 chispas.
- **Épica:** onda de choque, sacudida de 4 px y la pantalla se oscurece un instante.
- **Legendaria:** cae desde arriba con rayos, 24 partículas y un brillo animado que se queda en el tablero.

## Alcance y camino
Interfaz (Vue) salvo que se diga lo contrario. Sin cambios de reglas del motor, de catálogo ni de economía.

## Dominios afectados
CMB, CAT. Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Game/ui/`
- `resources/js/Components/Match/`

## Criterios de aceptación
La spec no tiene ACs para este rediseño. Criterios locales (GAP-090), sin referencia `CAP` salvo las que se citan:
- **Rareza:** dada una carta de cada rareza, cuando se juega, entonces se reproduce el efecto de su fila y no otro.
- **Movimiento reducido:** sin rayos, sacudidas ni partículas; la carta aparece en su hueco.

## Contratos de implementación
Usa la cola de v0.6/01. El sonido de cada rareza lo añade v0.6/06.

## Ajustes y glosario
Términos de `GLOSSARY.md` (bits, viewers, sobre, mesa, invocación…). «Expansión» no está en el glosario: si se usa en la interfaz, hay que añadirlo antes con un PR de documentación.

## Diseño
Artboards citados en «Origen». Tiempos, tamaños y colores salen de ahí; si chocan con `docs/design/estilo.md`, manda `estilo.md` hasta que se actualice.

## Relaciones y prerrequisitos
GAP-090. Preguntas abiertas en el [PLAN](PLAN.md).

## Primer checkpoint
El primer test del DoD falla; el camino mínimo que lo pasa es el punto 1 de «Qué construir».

## Definition of Done
- [ ] Test del criterio «Rareza»
- [ ] Test del criterio «Movimiento reducido»
- [ ] Respeta `prefers-reduced-motion` donde haya movimiento
- [ ] Sin desplazamiento horizontal a 360 y 390 px
- [ ] CI en verde

## Tamaño y planificación
Tier S.

## Fuera de alcance
Expansiones nuevas con cartas nuevas, «Próximamente», el regalo de 2 sobres al salir una expansión (P2: va con la primera expansión) y cualquier cambio de precios, recompensas o equilibrio.

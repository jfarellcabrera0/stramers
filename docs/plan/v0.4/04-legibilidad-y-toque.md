---
{"scheduling": {"version": 1, "id": "v0.4/04", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 4, "tier": "M", "dependencies": [{"task": "v0.4/01", "gate": "start"}], "domains": ["PLT"], "paths": ["resources/css/app.css", "tailwind.config.js", "resources/js/Components/Pixel/", "tests/browser/"], "hotspots": ["resources/css/app.css", "tailwind.config.js"]}}
---
# Unidad v0.4/04: Textos legibles, contraste suficiente y zonas de toque de 44 px en todas las pantallas

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.4-04-legibilidad-y-toque`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.4/01](01-tracer-cabecera-y-barra.md) (start).

## Qué construir
Repaso de tamaños de texto, contraste y zonas de toque en todas las pantallas, y desplazamiento horizontal cero a 360 y 390 px.

## Alcance y camino
Estilos y componentes compartidos. Si añadir Playwright a la CI cabe en la unidad (un script que recorre las pantallas y mide), se añade y cierra en parte GAP-004; si no, prueba manual.

## Dominios afectados
PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/css/app.css`: tamaños mínimos y tokens de color ajustados (existente)
- `tailwind.config.js`: escala tipográfica (existente)
- `resources/js/Components/Pixel/`: PixelButton y Chip con zona de toque (existente)
- `tests/browser/`: comprobación automática con Playwright (opcional, si se añade a la CI) (planificada)

## Criterios de aceptación
- **CAP21-F01-AC01:** Dada una pantalla de 600 px de ancho o menos, entonces el texto de lectura mide al menos 16 px y el texto y los iconos tienen un contraste de al menos 4,5:1 con su fondo.
- **CAP21-F01-AC02:** Dado cualquier elemento que se puede tocar, entonces su zona de toque mide al menos 44×44 px.
- **CAP21-F01-AC03:** Dada cualquier pantalla, entonces no tiene desplazamiento horizontal ni a 360 px ni a 390 px de ancho.

## Contratos de implementación
Contraste calculado con la fórmula de WCAG sobre los tokens (un test de Vitest que comprueba los pares texto/fondo definidos en el diseño).

## Ajustes y glosario
—

## Diseño
docs/design/estilo.md, «Tamaños y contraste».

## Relaciones y prerrequisitos
GAP-004 (pruebas visuales manuales).

## Primer checkpoint
Falla primero `CAP21_F01_AC01 contraste de los pares de tokens` (Vitest), si `--muted` sobre `--panel` no llega a 4,5:1.

## Definition of Done
- [ ] Vitest: CAP21_F01_AC01 todos los pares texto/fondo de los tokens llegan a 4,5:1
- [ ] Vitest: CAP21_F01_AC02 PixelButton y Chip tocables miden al menos 44 px
- [ ] CAP21_F01_AC03 recorrido de todas las pantallas a 360 y 390 px sin desplazamiento horizontal (Playwright en la CI o manual con capturas)
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M.

## Fuera de alcance
Rediseño de la partida (v0.4/05).

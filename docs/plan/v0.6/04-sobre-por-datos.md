---
{"scheduling": {"version": 1, "id": "v0.6/04", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 4, "tier": "M", "dependencies": [], "domains": ["TND", "PLT"], "paths": ["resources/js/Components/Shop/", "resources/js/data/expansions/"], "hotspots": []}}
---
# Unidad v0.6/04: El sobre es un componente que se dibuja a partir de un archivo de datos

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-04-sobre-por-datos`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** «Stramers · Rediseño de cartas», página «Rediseño total» (Design, https://claude.ai/code/artifact/af5c2e0d-dd76-45ae-b950-8eb7d22655b4); artboards: Sobres y expansiones; Dirección §07. Petición de la persona responsable del 2026-12-16 (GAP-090).

## Qué construir
1. Componente de sobre de 240×344: grapado de onda cuadrada arriba y abajo, contorno de 3 px, flotación, sombra que respira, medallón octogonal con emblema de 24×24 y pie «5 CARTAS» con el color de la mejor rareza garantizada.
2. Lo que cambia por expansión sale de un archivo de datos (`id`, `nombre`, `numero`, `colores` ×3, `acento`, `emblema`, `patron` ∈ scan/cielo/calor/glitch, `particulas` ∈ estrellas/brasas/barras, `explosion`).
3. Estados: reposo (flota y brilla cada 3 s), hover (escala 1,07 e inclinación 2,5°), pulsado (0,97 en 80 ms) y etiqueta «NUEVO» opcional.
4. En esta unidad solo existe el set base «DIRECTO» (patrón scan, partículas estrellas). La tienda y la apertura lo usan en lugar del sobre actual.

## Alcance y camino
Interfaz (Vue) salvo que se diga lo contrario. Sin cambios de reglas del motor, de catálogo ni de economía.

## Dominios afectados
TND, PLT. Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Components/Shop/`
- `resources/js/data/expansions/`

## Criterios de aceptación
La spec no tiene ACs para este rediseño. Criterios locales (GAP-090), sin referencia `CAP` salvo las que se citan:
- **Datos:** dado un archivo de expansión válido, cuando se dibuja el sobre, entonces usa sus colores, emblema, patrón y partículas.
- **Validación:** dado un archivo con un patrón o tipo de partículas desconocido, entonces falla el test de datos.
- **Estados:** hover escala e inclina; pulsado aplasta; reposo flota.

## Contratos de implementación
Los datos de expansión son de presentación: no cambian precios, probabilidades (OQ-004) ni catálogo. Ver «Fuera de alcance».

## Ajustes y glosario
Términos de `GLOSSARY.md` (bits, viewers, sobre, mesa, invocación…). «Expansión» no está en el glosario: si se usa en la interfaz, hay que añadirlo antes con un PR de documentación.

## Diseño
Artboards citados en «Origen». Tiempos, tamaños y colores salen de ahí; si chocan con `docs/design/estilo.md`, manda `estilo.md` hasta que se actualice.

## Relaciones y prerrequisitos
GAP-090. Preguntas abiertas en el [PLAN](PLAN.md).

## Primer checkpoint
El primer test del DoD falla; el camino mínimo que lo pasa es el punto 1 de «Qué construir».

## Definition of Done
- [ ] Test del criterio «Datos»
- [ ] Test del criterio «Validación»
- [ ] Test del criterio «Estados»
- [ ] Respeta `prefers-reduced-motion` donde haya movimiento
- [ ] Sin desplazamiento horizontal a 360 y 390 px
- [ ] CI en verde

## Tamaño y planificación
Tier M.

## Fuera de alcance
Expansiones nuevas con cartas nuevas, «Próximamente», el regalo de 2 sobres al salir una expansión (P2: va con la primera expansión) y cualquier cambio de precios, recompensas o equilibrio.

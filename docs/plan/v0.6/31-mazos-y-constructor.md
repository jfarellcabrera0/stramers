---
{"scheduling": {"version": 1, "id": "v0.6/31", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 31, "tier": "L", "dependencies": [{"task": "v0.6/22", "gate": "start"}], "domains": ["COL", "PLT"], "paths": ["resources/js/Pages/Decks/"], "hotspots": []}}
---
# Unidad v0.6/31: Mazos con icono y progreso, y un constructor con curva de coste

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-31-mazos-y-constructor`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.6/22](22-barra-de-5-pestanas.md) (start).
- **Origen:** «Stramers · Rediseño de cartas», página «Rediseño total» (Design, https://claude.ai/code/artifact/af5c2e0d-dd76-45ae-b950-8eb7d22655b4); artboards: Mazos (1 · Mazos y 2 · Constructor) y MazosPC. Revisión del rediseño pedida por la persona responsable el 2026-12-17 (GAP-095).

## Qué construir
1. Lista de mazos con icono, nombre, cartas y barra de progreso; el activo marcado; hueco «+ NUEVO MAZO» con borde discontinuo.
2. Constructor: curva de coste por barras (tocar una barra filtra), lista compacta con coste, nombre, rareza y número, quitar deslizando a la izquierda, AÑADIR CARTAS y GUARDAR MAZO abajo.
3. En escritorio, la colección a la izquierda y el mazo a la derecha, arrastrar para añadir.

## Alcance y camino
Ver «Qué construir». Lo que el diseño muestra y depende de una decisión pendiente (GAP-095: tienda de cosméticos, misiones, clasificatoria y rangos, estado en línea, copias, sobre ganado, añadir amigos por código) no entra.

## Dominios afectados
COL, PLT.

## Rutas afectadas
- `resources/js/Pages/Decks/` (existente o planificada)

## Criterios de aceptación
Criterios locales (CAP23, GAP-095):
- **Lista:** se ve el mazo activo marcado y el progreso de cada mazo.
- **Curva:** tocar una barra filtra la lista por ese coste.
- **Quitar:** deslizar a la izquierda enseña QUITAR y solo se quita al tocarlo.
- **Reglas iguales:** las reglas de mazo de hoy no cambian.

## Contratos de implementación
Sin cambios de reglas del motor, economía ni catálogo.

## Ajustes y glosario
Términos de `GLOSSARY.md`.

## Diseño
Mazos (1 · Mazos y 2 · Constructor) y MazosPC. Comparar con capturas a 390 px y 1280 px.
Imágenes en el repo: `docs/design/rediseno/mazos.png` `docs/design/rediseno/mazos-pc.png` 

## Relaciones y prerrequisitos
GAP-095, CAP23.

## Primer checkpoint
Falla el test de «Lista».

## Definition of Done
- [ ] Test «Lista»
- [ ] Test «Curva»
- [ ] Test «Quitar»
- [ ] Test «Reglas iguales»
- [ ] Respeta `prefers-reduced-motion` donde haya movimiento
- [ ] CI en verde

## Tamaño y planificación
Tier L.

## Fuera de alcance
Lo de GAP-095 pendiente de decisión.

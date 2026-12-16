---
{"scheduling": {"version": 1, "id": "v0.6/10", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 10, "tier": "S", "dependencies": [], "domains": ["PLT"], "paths": ["resources/css/", "tailwind.config.js", "docs/design/estilo.md"], "hotspots": []}}
---
# Unidad v0.6/10: Paleta «Noche de directo» y tamaños mínimos de tipografía

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-10-paleta-y-tipografia`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** «Stramers · Rediseño de cartas», página «Rediseño total» (Design, https://claude.ai/code/artifact/af5c2e0d-dd76-45ae-b950-8eb7d22655b4); artboards: Dirección §02 y §03. Petición de la persona responsable del 2026-12-16 (GAP-090).

## Qué construir
Tokens nuevos de suelo, panel, elevado, línea, texto y texto suave (violeta profundo), acción lima `#9BFF5B` y neón magenta `#FF4FD8`; se mantienen los colores semánticos de carta. Press Start 2P mínimo 10 px en mayúsculas con interlineado 1,4; VT323 mínimo 18 px en menús y 20 px en las cartas del móvil.

**Decidido (P1, 2026-12-16):** se usa la paleta violeta de la dirección en todas las pantallas, también en el móvil, aunque los artboards «Partida · estética clásica», «Partida · móvil» y «Menú · móvil» enseñen la clásica. Los colores semánticos de carta no cambian.

## Alcance y camino
Interfaz (Vue) salvo que se diga lo contrario. Sin cambios de reglas del motor, de catálogo ni de economía.

## Dominios afectados
PLT. Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/css/`
- `tailwind.config.js`
- `docs/design/estilo.md`

## Criterios de aceptación
La spec no tiene ACs para este rediseño. Criterios locales (GAP-090), sin referencia `CAP` salvo las que se citan:
- **Contraste:** todo texto sobre su fondo ≥ 4,5:1 con los tokens nuevos (CAP21-F01-AC01).
- **Mínimos:** ningún texto en Press Start 2P por debajo de 10 px ni en VT323 por debajo de 18 px.

## Contratos de implementación
Cambia tokens compartidos por todas las pantallas.

## Ajustes y glosario
Términos de `GLOSSARY.md` (bits, viewers, sobre, mesa, invocación…). «Expansión» no está en el glosario: si se usa en la interfaz, hay que añadirlo antes con un PR de documentación.

## Diseño
Artboards citados en «Origen». Tiempos, tamaños y colores salen de ahí; si chocan con `docs/design/estilo.md`, manda `estilo.md` hasta que se actualice.

## Relaciones y prerrequisitos
GAP-090. Preguntas abiertas en el [PLAN](PLAN.md).

## Primer checkpoint
El primer test del DoD falla; el camino mínimo que lo pasa es el punto 1 de «Qué construir».

## Definition of Done
- [ ] Test del criterio «Contraste»
- [ ] Test del criterio «Mínimos»
- [ ] Respeta `prefers-reduced-motion` donde haya movimiento
- [ ] Sin desplazamiento horizontal a 360 y 390 px
- [ ] CI en verde

## Tamaño y planificación
Tier S.

## Fuera de alcance
Expansiones nuevas con cartas nuevas, «Próximamente», el regalo de 2 sobres al salir una expansión (P2: va con la primera expansión) y cualquier cambio de precios, recompensas o equilibrio.

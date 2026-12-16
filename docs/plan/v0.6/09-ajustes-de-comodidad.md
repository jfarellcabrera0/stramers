---
{"scheduling": {"version": 1, "id": "v0.6/09", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 9, "tier": "M", "dependencies": [{"task": "v0.6/01", "gate": "start"}, {"task": "v0.6/06", "gate": "start"}], "domains": ["PLT"], "paths": ["resources/js/Pages/Settings/", "resources/js/composables/useComfort.js"], "hotspots": []}}
---
# Unidad v0.6/09: Ajustes de comodidad: vibración, animaciones rápidas, reducir movimiento, sonido, mano izquierda y texto grande

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-09-ajustes-de-comodidad`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.6/01](01-tracer-cola-de-animaciones.md) (start); [v0.6/06](06-audio-sintetizado.md) (start).
- **Origen:** «Stramers · Rediseño de cartas», página «Rediseño total» (Design, https://claude.ai/code/artifact/af5c2e0d-dd76-45ae-b950-8eb7d22655b4); artboards: Menú · móvil (3 · Ajustes). Petición de la persona responsable del 2026-12-16 (GAP-090).

## Qué construir
Pantalla AJUSTES con seis interruptores y «PROBAR VIBRACIÓN»:
- Vibración (al elegir, impactar y morir), con `navigator.vibrate` si existe.
- Animaciones rápidas (los ataques duran 0,3 s).
- Reducir movimiento (sin temblor ni destellos; por defecto sigue a `prefers-reduced-motion`).
- Sonido (efectos y música).
- Mano izquierda (FIN DE TURNO pasa a la izquierda).
- Texto grande (más grande en las cartas).

## Alcance y camino
Interfaz (Vue) salvo que se diga lo contrario. Sin cambios de reglas del motor, de catálogo ni de economía.

## Dominios afectados
PLT. Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Pages/Settings/`
- `resources/js/composables/useComfort.js`

## Criterios de aceptación
La spec no tiene ACs para este rediseño. Criterios locales (GAP-090), sin referencia `CAP` salvo las que se citan:
- **Persistencia:** dado un ajuste cambiado, cuando se recarga, entonces se conserva.
- **Efecto:** cada interruptor cambia lo que dice su texto (comprobado en la cola de animaciones, el audio y la partida).

## Contratos de implementación
Defecto reversible: los ajustes se guardan en el dispositivo (`localStorage`), no en el perfil. Si se quieren en la cuenta, es otra unidad.

## Ajustes y glosario
Términos de `GLOSSARY.md` (bits, viewers, sobre, mesa, invocación…). «Expansión» no está en el glosario: si se usa en la interfaz, hay que añadirlo antes con un PR de documentación.

## Diseño
Artboards citados en «Origen». Tiempos, tamaños y colores salen de ahí; si chocan con `docs/design/estilo.md`, manda `estilo.md` hasta que se actualice.

## Relaciones y prerrequisitos
GAP-090. Preguntas abiertas en el [PLAN](PLAN.md).

## Primer checkpoint
El primer test del DoD falla; el camino mínimo que lo pasa es el punto 1 de «Qué construir».

## Definition of Done
- [ ] Test del criterio «Persistencia»
- [ ] Test del criterio «Efecto»
- [ ] Respeta `prefers-reduced-motion` donde haya movimiento
- [ ] Sin desplazamiento horizontal a 360 y 390 px
- [ ] CI en verde

## Tamaño y planificación
Tier M.

## Fuera de alcance
Expansiones nuevas con cartas nuevas, «Próximamente», el regalo de 2 sobres al salir una expansión (P2: va con la primera expansión) y cualquier cambio de precios, recompensas o equilibrio.

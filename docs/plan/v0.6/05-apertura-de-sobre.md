---
{"scheduling": {"version": 1, "id": "v0.6/05", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 5, "tier": "M", "dependencies": [{"task": "v0.6/01", "gate": "start"}, {"task": "v0.6/04", "gate": "start"}], "domains": ["TND", "PLT"], "paths": ["resources/js/Pages/Shop/", "resources/js/Components/Shop/"], "hotspots": []}}
---
# Unidad v0.6/05: Abrir un sobre es un momento: se agita, se rompe y las cartas se giran con fuerza según su rareza

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-05-apertura-de-sobre`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.6/01](01-tracer-cola-de-animaciones.md) (start); [v0.6/04](04-sobre-por-datos.md) (start).
- **Origen:** «Stramers · Rediseño de cartas», página «Rediseño total» (Design, https://claude.ai/code/artifact/af5c2e0d-dd76-45ae-b950-8eb7d22655b4); artboards: Apertura de sobre; Dirección §05, columna «Al revelar en el sobre». Petición de la persona responsable del 2026-12-16 (GAP-090).

## Qué construir
1. «PULSA PARA ABRIR»: el sobre tiembla, se rasga, destella y deja 5 cartas boca abajo.
2. «Pulsa cada carta para darle la vuelta» (GIRO 450 ms), botón «REVELAR TODAS» y, al acabar, «ABRIR OTRO SOBRE» si quedan.
3. Efecto al revelar por rareza: común giro y POP; rara halo azul, anillo y sacudida de 2 px; épica onda morada, 12 partículas, sacudida de 4 px y 60 ms de hit-stop; legendaria destello dorado a pantalla completa, rayos giratorios, cámara lenta de 250 ms y sacudida de 8 px.
4. Un clic salta la animación en curso.

## Alcance y camino
Interfaz (Vue) salvo que se diga lo contrario. Sin cambios de reglas del motor, de catálogo ni de economía.

## Dominios afectados
TND, PLT. Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Pages/Shop/`
- `resources/js/Components/Shop/`

## Criterios de aceptación
La spec no tiene ACs para este rediseño. Criterios locales (GAP-090), sin referencia `CAP` salvo las que se citan:
- **Revelado:** dado un sobre abierto, cuando se pulsa una carta, entonces gira y muestra la carta que dio el servidor.
- **Revelar todas:** cuando se pulsa, entonces se giran las restantes.
- **Rareza:** cada rareza dispara su efecto de la tabla.
- **Sin regresión:** se mantienen los tests de CAP05-F02 (el contenido del sobre no cambia).

## Contratos de implementación
Solo cambia la presentación del revelado de v0.1/12; el reparto lo sigue haciendo el servidor.

## Ajustes y glosario
Términos de `GLOSSARY.md` (bits, viewers, sobre, mesa, invocación…). «Expansión» no está en el glosario: si se usa en la interfaz, hay que añadirlo antes con un PR de documentación.

## Diseño
Artboards citados en «Origen». Tiempos, tamaños y colores salen de ahí; si chocan con `docs/design/estilo.md`, manda `estilo.md` hasta que se actualice.

## Relaciones y prerrequisitos
GAP-090. Preguntas abiertas en el [PLAN](PLAN.md).

## Primer checkpoint
El primer test del DoD falla; el camino mínimo que lo pasa es el punto 1 de «Qué construir».

## Definition of Done
- [ ] Test del criterio «Revelado»
- [ ] Test del criterio «Revelar todas»
- [ ] Test del criterio «Rareza»
- [ ] Test del criterio «Sin regresión»
- [ ] Respeta `prefers-reduced-motion` donde haya movimiento
- [ ] Sin desplazamiento horizontal a 360 y 390 px
- [ ] CI en verde

## Tamaño y planificación
Tier M.

## Fuera de alcance
Expansiones nuevas con cartas nuevas, «Próximamente», el regalo de 2 sobres al salir una expansión (P2: va con la primera expansión) y cualquier cambio de precios, recompensas o equilibrio.

---
{"scheduling": {"version": 1, "id": "v0.6/01", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 1, "tier": "L", "dependencies": [], "domains": ["CMB", "PLT"], "paths": ["resources/js/Game/ui/", "resources/js/Components/Match/", "resources/js/Pages/Match/Play.vue"], "hotspots": []}}
---
# Unidad v0.6/01: Tracer: el ataque se siente (tres tiempos, hit-stop, números de daño, muerte en píxeles) y se salta con un clic

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-01-tracer-cola-de-animaciones`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** «Stramers · Rediseño de cartas», página «Rediseño total» (Design, https://claude.ai/code/artifact/af5c2e0d-dd76-45ae-b950-8eb7d22655b4); artboards: Partida y game feel; Dirección §04 y §06. Petición de la persona responsable del 2026-12-16 (GAP-090).

## Qué construir
Una cola de animaciones del cliente con los cinco gestos de la dirección (POP 140 ms, DESLIZAR 220 ms, SACUDIDA 2–8 px/350 ms, GIRO 450 ms, HIT-STOP 70 ms) y su primer uso de punta a punta: el ataque en partida.
1. Atacar tiene tres tiempos: anticipación (80 ms, la carta se encoge y sale la flecha de objetivo), golpe con hit-stop (70 ms, la víctima parpadea y el tablero vibra 4 px) y retroceso (200 ms).
2. Números de daño en naranja (`#FF8A3D`) que crecen en dos fotogramas y suben mientras se apagan.
3. Muerte en píxeles en cuatro pasos, sin frenar el siguiente movimiento.
4. Las animaciones se encolan; el bloqueo máximo al jugador es de 250 ms y un clic en cualquier sitio salta la animación en curso.
5. Con `prefers-reduced-motion` se quitan sacudidas y destellos; los cambios de estado siguen igual de claros.

## Alcance y camino
Interfaz (Vue) salvo que se diga lo contrario. Sin cambios de reglas del motor, de catálogo ni de economía.

## Dominios afectados
CMB, PLT. Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Game/ui/`
- `resources/js/Components/Match/`
- `resources/js/Pages/Match/Play.vue`

## Criterios de aceptación
La spec no tiene ACs para este rediseño. Criterios locales (GAP-090), sin referencia `CAP` salvo las que se citan:
- **Ataque:** dado un ataque, cuando se resuelve, entonces se ven anticipación, golpe con hit-stop y retroceso, en ese orden y con esas duraciones.
- **Daño:** dado un golpe de N, entonces aparece «-N» en naranja sobre la víctima y desaparece solo.
- **Fluidez:** dada una animación en curso, cuando el jugador hace clic, entonces termina al instante y el estado final es el mismo.
- **Bloqueo:** ninguna animación impide jugar más de 250 ms.
- **Movimiento reducido:** con `prefers-reduced-motion: reduce` no hay sacudida ni destello.

## Contratos de implementación
El motor y el servidor no cambian: la cola solo reproduce los eventos que ya llegan. Contrato compartido (la usan 02, 03, 05 y 08): `useAnimations()` con `play(gesto, el, opciones)`, `skip()` y `reducedMotion`. Señal L: contrato con varios consumidores.

## Ajustes y glosario
Términos de `GLOSSARY.md` (bits, viewers, sobre, mesa, invocación…). «Expansión» no está en el glosario: si se usa en la interfaz, hay que añadirlo antes con un PR de documentación.

## Diseño
Artboards citados en «Origen». Tiempos, tamaños y colores salen de ahí; si chocan con `docs/design/estilo.md`, manda `estilo.md` hasta que se actualice.

## Relaciones y prerrequisitos
GAP-090. Preguntas abiertas en el [PLAN](PLAN.md).

## Primer checkpoint
El primer test del DoD falla; el camino mínimo que lo pasa es el punto 1 de «Qué construir».

## Definition of Done
- [ ] Test del criterio «Ataque»
- [ ] Test del criterio «Daño»
- [ ] Test del criterio «Fluidez»
- [ ] Test del criterio «Bloqueo»
- [ ] Test del criterio «Movimiento reducido»
- [ ] Respeta `prefers-reduced-motion` donde haya movimiento
- [ ] Sin desplazamiento horizontal a 360 y 390 px
- [ ] CI en verde

## Tamaño y planificación
Tier L.

## Fuera de alcance
Expansiones nuevas con cartas nuevas, «Próximamente», el regalo de 2 sobres al salir una expansión (P2: va con la primera expansión) y cualquier cambio de precios, recompensas o equilibrio.

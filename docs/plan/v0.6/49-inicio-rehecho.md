---
{"scheduling": {"version": 1, "id": "v0.6/49", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 49, "tier": "L", "dependencies": [{"task": "v0.6/50", "gate": "start"}, {"task": "v0.6/52", "gate": "start"}], "domains": ["PLT", "TND", "PRG"], "paths": ["resources/js/Pages/Menu.vue", "resources/js/Components/Home/"], "hotspots": []}}
---
# Unidad v0.6/49: Inicio rehecho desde cero con la composición del diseño, sin perder ninguna opción

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-49-inicio-rehecho`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.6/50](50-fondo-cielo-nocturno.md) (start), [v0.6/52](52-sobres-por-expansion.md) (start).
- **Origen:** revisión completa del front-end pedida por la persona responsable el 2026-12-18: el diseño se parece más al nuevo, pero faltan aspectos; Inicio no se parece y se rehace el apartado visual desde cero, sin perder opciones.

## Qué construir
1. **Rehacer desde cero el apartado visual de Inicio** (`Menu.vue` y sus componentes de presentación), sin partir del maquetado actual. La lógica (props, rutas, llamadas, eventos) se conserva y se reutiliza.
2. **Móvil (390 px), según `menu-movil.png` (1 · Inicio):** chip del jugador arriba a la izquierda (avatar y nick); logo con el monitor y «STRAMERS» en lima con el subtítulo «El juego de cartas del directo»; en el centro, el sobre destacado (el de la expansión más reciente con sobres sin abrir, o si no hay, el de la última expansión) bajo un foco de luz, con cinta NUEVO y contador ×N, y «Toca el sobre para abrirlo»; abajo, sobre la barra de pestañas, el botón JUGAR (358×76 px) con «Partida rápida».
3. **Escritorio (1280 px), según `menu.png`:** columna izquierda con logo, JUGAR grande y los accesos (Sobres con su contador, Colección, Mazos, Ajustes); a la derecha, el sobre destacado bajo el foco con la ficha de la expansión (nombre, texto y ABRIR AHORA) y, debajo, los demás sobres sin abrir en fila con su contador y su nombre; pie «Cada expansión llega gratis y se anuncia aquí.».
4. **Ninguna opción se pierde.** Se reubican sin bloque de cajas sueltas: nivel y barra de XP en el chip del jugador; monedas solo en su sitio fijo (no repetidas); victorias y derrotas, a Perfil o a un chip compacto; mazo activo y dificultad junto a JUGAR (por ejemplo, una línea bajo «Partida rápida» que se toca para cambiarlos); CONTINUAR PARTIDA sustituye a JUGAR cuando hay partida abierta; JUGAR CONTRA UN AMIGO, tutorial y notificaciones siguen accesibles.
5. Sin la barra «STR Inicio» duplicada en Inicio: el diseño no la tiene (la campana pasa al chip del jugador o a la esquina).
6. Sin el nick repetido ni el planeta del logo actual.

## Alcance y camino
Copiar la composición de la imagen (disposición, tamaños, jerarquía, iconos, escenas) con los componentes y tokens del repo. Colores: la paleta violeta y lima de `docs/design/estilo.md` (GAP-096); de las artboards en azul marino solo se copia la composición. Solo cambia lo visual: sin cambios de reglas, economía ni catálogo.

## Criterios de aceptación
Criterios locales (CAP23, GAP-095, GAP-096):
- **Opciones:** un test recorre todas las acciones que hoy ofrece Inicio (jugar, continuar, dificultad, mazo, contra un amigo, tutorial, abrir sobre, colección, mazos, ajustes, notificaciones) y las encuentra en la pantalla nueva.
- **Sobre destacado:** con sobres sin abrir, tocar el sobre abre la apertura; sin sobres, no hay acción de abrir.
- **Pulgar:** a 390 px, JUGAR queda justo encima de las pestañas, a 358 px de ancho como mínimo.
- **Escritorio:** a 1280 px, accesos a la izquierda y sobre a la derecha, sin desplazamiento.
- **Sin regresión:** los tests de `Menu` siguen en verde o se adaptan sin perder lo que comprueban.
- **Sin desplazamiento horizontal** a 360, 390 y 1280 px, y nada cortado.

## Contratos de implementación
Sin cambios de reglas del motor, economía ni catálogo. Se conservan props, rutas y eventos existentes.

## Diseño
Imágenes en el repo: `docs/design/rediseno/menu-movil.png` `docs/design/rediseno/menu.png` `docs/design/rediseno/apertura-movil.png`
El PR adjunta capturas de la app a 390 px y 1280 px junto a la imagen (ver `docs/design/rediseno/README.md`).

## Primer checkpoint
Captura de la pantalla actual junto a la imagen, con la lista de diferencias.

## Definition of Done
- [ ] Tests de los criterios
- [ ] Capturas a 390 y 1280 px en el PR, junto a la imagen
- [ ] Respeta `prefers-reduced-motion`
- [ ] CI en verde

## Fuera de alcance
Cambios de paleta, clasificatoria y rangos (`LATER.md`), y cualquier cambio de reglas o cifras.

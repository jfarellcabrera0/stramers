---
{"scheduling": {"version": 1, "id": "v0.6/52", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 52, "tier": "M", "dependencies": [], "domains": ["TND", "PLT"], "paths": ["resources/js/Components/Home/", "resources/js/Components/Shop/", "resources/css/"], "hotspots": []}}
---
# Unidad v0.6/52: Cada expansión tiene su sobre: colores, patrón, partículas y animación propios, y carrusel

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-52-sobres-por-expansion`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** revisión completa del front-end pedida por la persona responsable el 2026-12-18: el diseño se parece más al nuevo, pero faltan aspectos; Inicio no se parece y se rehace el apartado visual desde cero, sin perder opciones.

## Qué construir
1. Base común del sobre (medidas 240×344 a escala, grapado de onda cuadrada arriba y abajo, contorno de 3 px, flotación y sombra, pie «5 CARTAS» con el color de la mejor rareza garantizada).
2. Por expansión, según `sobres.png`: tres colores de fondo y acento, emblema 24×24 sobre el medallón octogonal, patrón del fondo, tipo de partículas y titular (Directo: escaneo y retícula turquesa; Maratón Nocturno: cielo estrellado violeta y estrella fugaz; Subs en Llamas: naranja con lengüetas y brasas; Glitch: separación RGB y sacudidas). Los datos salen del manifiesto de la expansión; una expansión sin datos usa los de la base.
3. Estados: reposo (flota y brilla cada 3 s), hover (escala 1,07 e inclinación 2,5°), pulsado (0,97 en 80 ms) y NUEVO (etiqueta magenta en la esquina).
4. Hueco «PRÓXIMAMENTE · Gratis para todos» con «?» al final del carrusel.
5. Pantalla de sobres en móvil como carrusel (`menu-movil.png` 2 · Sobres): se desliza entre expansiones, los vecinos asoman, puntos de posición y ABRIR SOBRE grande abajo.

## Alcance y camino
Copiar la composición de la imagen (disposición, tamaños, jerarquía, iconos, escenas) con los componentes y tokens del repo. Colores: la paleta violeta y lima de `docs/design/estilo.md` (GAP-096); de las artboards en azul marino solo se copia la composición. Solo cambia lo visual: sin cambios de reglas, economía ni catálogo.

## Criterios de aceptación
Criterios locales (CAP23, GAP-095, GAP-096):
- **Aspecto:** cada expansión del catálogo se dibuja con sus colores; dos expansiones distintas no se ven iguales.
- **Estados:** NUEVO aparece solo en la expansión nueva; con movimiento reducido no flota ni brilla.
- **Carrusel:** deslizar cambia de expansión y ABRIR SOBRE abre la mostrada.
- **Sin regresión:** abrir sobres sigue funcionando.
- **Sin desplazamiento horizontal** a 360, 390 y 1280 px, y nada cortado.

## Contratos de implementación
Sin cambios de reglas del motor, economía ni catálogo. Se conservan props, rutas y eventos existentes.

## Diseño
Imágenes en el repo: `docs/design/rediseno/sobres.png` `docs/design/rediseno/menu-movil.png` `docs/design/rediseno/apertura.png` `docs/design/rediseno/apertura-movil.png`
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

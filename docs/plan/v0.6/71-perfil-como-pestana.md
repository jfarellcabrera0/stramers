---
{"scheduling": {"version": 1, "id": "v0.6/71", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 71, "tier": "M", "dependencies": [], "domains": ["PRG", "COL", "PLT"], "paths": ["resources/js/Pages/More.vue", "resources/js/Pages/Profile/", "resources/js/Components/Nav/", "routes/web.php"], "hotspots": []}}
---
# Unidad v0.6/71: La pestaña Perfil abre la tarjeta de jugador, con EDITAR PERFIL y AJUSTES abajo

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-71-perfil-como-pestana`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** revisión de la app frente al diseño, 2026-12-19, pedida por la persona responsable.

## Diagnóstico (estado de `main` en 61daada, medido en local a 390 y 1280 px)
- La pestaña Perfil abre una lista de botones (Misiones, Logros, Mi perfil, Cuenta, Ajustes, Tutorial, Cerrar sesión); la tarjeta de jugador está un nivel más abajo.
- La tarjeta muestra «Alta: fecha» y la barra de nivel vacía sin cifras; el avatar no tiene marco.
- Las 4 estadísticas van en 2×2; el diseño las pone en una fila.
- Las insignias son cajas grandes con texto; el diseño las muestra como iconos pequeños en fila, en color las conseguidas y con candado las que faltan, con «N/M».
- EDITAR CUENTA y AJUSTES van arriba; en el diseño, abajo.

## Qué construir
1. La pestaña Perfil abre directamente la tarjeta de jugador propia, como `social.png` (móvil) y la ficha de `social-pc.png` (escritorio).
2. Tarjeta: avatar con el marco equipado, nick, «Nivel N» y barra de nivel con cifras; botón de Ajustes (engranaje) arriba a la derecha.
3. Estadísticas en una fila de 4: partidas, victorias, % de victorias y racha.
4. Cartas favoritas: tres huecos con la carta compacta y un hueco «+» para elegir.
5. Insignias: iconos pequeños en fila con «N/M»; tocarlos muestra su nombre y condición.
6. Abajo, EDITAR PERFIL (abre la cuenta) y AJUSTES. Misiones, Logros, Tutorial y Cerrar sesión siguen accesibles desde la tarjeta (enlaces bajo los botones o el engranaje). Ninguna opción actual se pierde.

## Alcance y camino
Pantallas y navegación. La ruta del perfil público de otros jugadores no cambia.

## Criterios de aceptación
Criterios locales (GAP-095, GAP-096):
- **Pestaña:** test: tocar Perfil abre la tarjeta propia, no un menú.
- **Opciones:** test: Misiones, Logros, Cuenta, Ajustes, Tutorial y Cerrar sesión siguen alcanzables desde la tarjeta.
- **Estadísticas:** test: se ven las 4 en una fila a 390 px.
- **Insignias:** test: las conseguidas en color y las demás con candado, con «N/M».
- **CAP15:** los tests del perfil público siguen en verde.
- **Sin desplazamiento horizontal** a 360, 390 y 1280 px.

## Contratos de implementación
Se conservan props, rutas y eventos existentes salvo lo que diga «Qué construir». Sin cambios de reglas del motor, economía ni catálogo.

## Diseño
Imágenes en el repo: `docs/design/rediseno/social.png`, `docs/design/rediseno/social-pc.png`.
Paleta violeta y lima de `docs/design/estilo.md` (GAP-096): de la imagen se copia la composición, no los colores. El PR adjunta capturas de la app a 390 px y 1280 px junto a la imagen (ver `docs/design/rediseno/README.md`).

## Relaciones y prerrequisitos
CAP15-F01, v0.6/33.

## Primer checkpoint
Captura de la pantalla actual junto a la imagen, con la lista de diferencias de «Diagnóstico» comprobada.

## Definition of Done
- [ ] Tests de los criterios
- [ ] Capturas a 390 px y 1280 px junto a la imagen
- [ ] CI en verde

## Tamaño y planificación
M: cambia la navegación de una pestaña y la composición del perfil, sin persistencia nueva.

## Fuera de alcance
Rangos (LATER.md) y cosméticos nuevos.

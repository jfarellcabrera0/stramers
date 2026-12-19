---
{"scheduling": {"version": 1, "id": "v0.6/73", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 73, "tier": "S", "dependencies": [], "domains": ["PRG", "PLT"], "paths": ["resources/js/Pages/Missions/", "resources/js/Components/Missions/"], "hotspots": []}}
---
# Unidad v0.6/73: Misiones con pestañas DIARIAS y SEMANAL, cuenta atrás y sus tres estados

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-73-misiones-con-pestanas`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** revisión de la app frente al diseño, 2026-12-19, pedida por la persona responsable.

## Diagnóstico (estado de `main` en 61daada, medido en local a 390 y 1280 px)
- Todas las misiones van en una lista larga con cabeceras «Diarias» y «Semanal»; el diseño usa pestañas.
- No hay chip «nuevas en H:MM».
- La recompensa va como texto bajo la barra y RECOGER es un botón gris; el diseño pone la recompensa en una caja a la derecha, la misión lista con borde dorado y RECOGER dorado, y la terminada con HECHA.

## Qué construir
1. Pestañas DIARIAS | SEMANAL y chip «nuevas en H:MM» con el tiempo hasta la renovación (medianoche Europe/Madrid o el lunes).
2. Cada misión: título, subtítulo, recompensa en caja a la derecha, barra a lo ancho con «N/M».
3. Tres estados: en curso, lista (borde y RECOGER dorados) y HECHA (apagada).
4. La misión semanal también como tarjeta con su icono, como en `resultado.png`.

## Alcance y camino
Pantalla de Misiones.

## Criterios de aceptación
Criterios locales (GAP-095, GAP-096):
- **Pestañas:** test: DIARIAS muestra solo las diarias y SEMANAL la semanal.
- **Estados:** test: una misión cumplida sin recoger lleva RECOGER dorado y una recogida, HECHA.
- **Cuenta atrás:** test: el chip muestra el tiempo hasta la siguiente renovación.
- **Sin regresión:** los tests de misiones (v0.6/45, 54) siguen en verde.
- **Sin desplazamiento horizontal** a 360, 390 y 1280 px.

## Contratos de implementación
Se conservan props, rutas y eventos existentes salvo lo que diga «Qué construir». Sin cambios de reglas del motor, economía ni catálogo.

## Diseño
Imágenes en el repo: `docs/design/rediseno/resultado.png`, `docs/design/rediseno/resultado-pc.png`.
Paleta violeta y lima de `docs/design/estilo.md` (GAP-096): de la imagen se copia la composición, no los colores. El PR adjunta capturas de la app a 390 px y 1280 px junto a la imagen (ver `docs/design/rediseno/README.md`).

## Relaciones y prerrequisitos
v0.6/45, v0.6/54.

## Primer checkpoint
Captura de la pantalla actual junto a la imagen, con la lista de diferencias de «Diagnóstico» comprobada.

## Definition of Done
- [ ] Tests de los criterios
- [ ] Capturas a 390 px y 1280 px junto a la imagen
- [ ] CI en verde

## Tamaño y planificación
S: pequeña, una pantalla sin contrato nuevo.

## Fuera de alcance
Misiones nuevas o recompensas distintas (decisión de producto).

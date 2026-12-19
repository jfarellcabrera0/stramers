---
{"scheduling": {"version": 1, "id": "v0.6/72", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 72, "tier": "M", "dependencies": [{"task": "v0.6/71", "gate": "integration"}], "domains": ["COL", "PLT"], "paths": ["resources/js/Pages/Decks/", "resources/js/Components/Decks/"], "hotspots": []}}
---
# Unidad v0.6/72: Mazos en filas con icono y récord, y constructor de escritorio con la colección a la izquierda y el mazo a la derecha

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-72-mazos-lista-y-constructor`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** v0.6/71 (integration).
- **Origen:** revisión de la app frente al diseño, 2026-12-19, pedida por la persona responsable.

## Diagnóstico (estado de `main` en 61daada, medido en local a 390 y 1280 px)
- Cada mazo lleva una letra («M») en vez de un icono, no muestra su récord y tiene botones EDITAR y BORRAR grandes; en el diseño es una fila que se abre con un toque.
- Constructor de escritorio: el panel del nombre va arriba a la derecha y la lista y GUARDAR quedan bajo el pliegue; faltan los filtros y PROBAR EN PARTIDA.
- Constructor móvil: cerca del diseño; falta la cabecera «NOMBRE · N/20» con «‹».

## Qué construir
1. Lista: cada mazo en una fila con el icono de la expansión que más usa, nombre, «N/20 cartas · NV ND» (victorias y derrotas con ese mazo), barra de progreso, ACTIVO si es el seleccionado y una flecha. Tocar la fila abre el constructor; borrar pasa dentro del constructor.
2. Constructor de escritorio como `mazos-pc.png`: a la izquierda la colección con los filtros de v0.6/71; a la derecha el panel del mazo (icono, nombre, «Activo», contador, curva de coste, lista compacta, GUARDAR MAZO y PROBAR EN PARTIDA), todo visible a 1280×800.
3. PROBAR EN PARTIDA guarda el mazo y empieza una partida contra la IA con él.
4. Constructor móvil: cabecera «‹ NOMBRE · N/20» y GUARDAR MAZO bajo AÑADIR CARTAS.

## Alcance y camino
Pantallas de Mazos. El récord por mazo sale de las partidas guardadas; si no se guarda qué mazo jugó cada partida, se muestra «sin jugar» y se anota en SPEC-GAPS.

## Criterios de aceptación
Criterios locales (GAP-095, GAP-096):
- **Fila:** test: cada mazo muestra icono, cartas, récord y ACTIVO si es el seleccionado.
- **Constructor a pantalla:** test: a 1280×800 se ven a la vez la curva, la lista y GUARDAR MAZO.
- **Probar:** test: PROBAR EN PARTIDA crea una partida con ese mazo.
- **Sin regresión:** los tests de mazos (CAP06, v0.6/31, 40) siguen en verde.
- **Sin desplazamiento horizontal** a 360, 390 y 1280 px.

## Contratos de implementación
Se conservan props, rutas y eventos existentes salvo lo que diga «Qué construir». Sin cambios de reglas del motor, economía ni catálogo.

## Diseño
Imágenes en el repo: `docs/design/rediseno/mazos.png`, `docs/design/rediseno/mazos-pc.png`.
Paleta violeta y lima de `docs/design/estilo.md` (GAP-096): de la imagen se copia la composición, no los colores. El PR adjunta capturas de la app a 390 px y 1280 px junto a la imagen (ver `docs/design/rediseno/README.md`).

## Relaciones y prerrequisitos
CAP06, v0.6/31, v0.6/40, v0.6/71 (filtros).

## Primer checkpoint
Captura de la pantalla actual junto a la imagen, con la lista de diferencias de «Diagnóstico» comprobada.

## Definition of Done
- [ ] Tests de los criterios
- [ ] Capturas a 390 px y 1280 px junto a la imagen
- [ ] CI en verde

## Tamaño y planificación
M: composición nueva y un dato derivado, sin persistencia nueva.

## Fuera de alcance
Pantalla «Buscar partida» del diseño (la clasificatoria está en LATER.md) y límites de mazos.

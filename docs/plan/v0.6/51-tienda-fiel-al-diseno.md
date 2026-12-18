---
{"scheduling": {"version": 1, "id": "v0.6/51", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 51, "tier": "M", "dependencies": [{"task": "v0.6/52", "gate": "start"}], "domains": ["TND", "PLT"], "paths": ["resources/js/Pages/Shop/", "resources/js/Components/Shop/"], "hotspots": []}}
---
# Unidad v0.6/51: La tienda se parece a la imagen: pestañas, destacado con reloj y estados claros

## Identidad y resultado
- **Tipo:** fix. **Rama:** `fix/v0.6-51-tienda-fiel-al-diseno`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.6/52](52-sobres-por-expansion.md) (start).
- **Origen:** revisión completa del front-end pedida por la persona responsable el 2026-12-18: el diseño se parece más al nuevo, pero faltan aspectos; Inicio no se parece y se rehace el apartado visual desde cero, sin perder opciones.

## Qué construir
1. Cabecera «TIENDA» con el saldo arriba a la derecha (sin el panel «Monedas: N» aparte).
2. Pestañas DESTACADO, REVERSOS, MARCOS y AVATARES (más SOBRES si la tienda sigue vendiendo sobres).
3. Destacado: el reverso de la expansión nueva en primer plano, con su nombre, la cinta NUEVO, el reloj «Quedan N d N h» y su precio.
4. Aviso «Todo es cosmético. Las expansiones siguen siendo gratis y nada da ventaja en partida.».
5. Rejilla de dos columnas con los cuatro estados del botón: precio, COMPRADO, EQUIPADO y bloqueado por nivel; el botón dice lo que pasará al pulsarlo.
6. El sobre de la tienda, si sigue, usa el componente de sobre por expansión (v0.6/52) a tamaño de rejilla, no a toda la pantalla.

## Alcance y camino
Copiar la composición de la imagen (disposición, tamaños, jerarquía, iconos, escenas) con los componentes y tokens del repo. Colores: la paleta violeta y lima de `docs/design/estilo.md` (GAP-096); de las artboards en azul marino solo se copia la composición. Solo cambia lo visual: sin cambios de reglas, economía ni catálogo.

## Criterios de aceptación
Criterios locales (CAP23, GAP-095, GAP-096):
- **Pestañas:** cada pestaña muestra solo su tipo de cosmético.
- **Estados:** hay un test por cada uno de los cuatro estados del botón.
- **Reloj:** el destacado muestra el tiempo restante con el formato «Quedan N d N h»; si no hay fecha de fin, no hay reloj.
- **Sin regresión:** comprar y equipar siguen funcionando (tests de v0.6/46 en verde).
- **Sin desplazamiento horizontal** a 360, 390 y 1280 px, y nada cortado.

## Contratos de implementación
Sin cambios de reglas del motor, economía ni catálogo. Se conservan props, rutas y eventos existentes.

## Diseño
Imágenes en el repo: `docs/design/rediseno/economia.png` `docs/design/rediseno/tienda-pc.png`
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

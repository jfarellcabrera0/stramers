---
{"scheduling": {"version": 1, "id": "v0.6/36", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 36, "tier": "M", "dependencies": [], "domains": ["CMB", "PLT"], "paths": ["resources/js/Pages/Match/", "resources/js/Components/Match/", "resources/css/"], "hotspots": []}}
---
# Unidad v0.6/36: La mesa de la partida se parece a la imagen y no se sale de la pantalla

## Identidad y resultado
- **Tipo:** fix. **Rama:** `fix/v0.6-36-mesa-fiel-al-diseno`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** comparación de main con el diseño pedida por la persona responsable el 2026-12-17. Las unidades anteriores cumplen sus criterios pero la pantalla no se parece a la imagen: esta unidad la ajusta a la imagen.

## Qué construir
1. Unidades de la mesa como cartas cuadradas compactas (~80 px en móvil) con retrato, nombre, ataque y vida; nunca se estiran a todo el ancho.
2. Los 5 huecos caben siempre en el ancho de la mesa.
3. Retrato del canal enmarcado con su vida, «TU TURNO» como cinta entre las dos mesas.
4. Mano compacta en abanico que cabe entera (la primera y la última carta no se cortan); al mantener pulsado se ve entera.
5. Zona del pulgar: gemas de bits y FIN DE TURNO juntos abajo; la etiqueta BITS en tamaño normal.
6. El flotante «+1 bit» no tapa el nombre del canal.

## Alcance y camino
Copiar la composición de la imagen (disposición, tamaños, jerarquía, iconos, escenas) con los componentes y tokens del repo. Colores: los de `docs/design/estilo.md` (GAP-096). Lo que depende de GAP-095 no entra.

## Criterios de aceptación
Criterios locales (CAP23, GAP-095, GAP-096):
- **Mesa:** con 1 y con 5 unidades, todas las cartas de la mesa miden lo mismo y muestran nombre, ataque y vida.
- **Mano:** con 7 cartas en mano a 390 px, todas se ven sin cortes.
- **Pulgar:** a 390 px, mano, bits y FIN DE TURNO están en el tercio inferior.
- **Sin desplazamiento horizontal** a 360, 390 y 1280 px, y nada cortado.
- **Sin regresión:** los tests existentes de la pantalla siguen en verde.

## Contratos de implementación
Sin cambios de reglas del motor, economía ni catálogo.

## Diseño
Imágenes en el repo: `docs/design/rediseno/partida-movil.png` `docs/design/rediseno/partida-clasica.png` `docs/design/rediseno/partida.png`
El PR adjunta capturas de la app a 390 px y 1280 px junto a la imagen (ver `docs/design/rediseno/README.md`).

## Primer checkpoint
Captura de la pantalla actual junto a la imagen, con la lista de diferencias.

## Definition of Done
- [ ] Tests de los criterios
- [ ] Capturas a 390 y 1280 px en el PR, junto a la imagen
- [ ] Respeta `prefers-reduced-motion`
- [ ] CI en verde

## Fuera de alcance
Lo de GAP-095 pendiente de decisión y cualquier cambio de paleta (GAP-096).

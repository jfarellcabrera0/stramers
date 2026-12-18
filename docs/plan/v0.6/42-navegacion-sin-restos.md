---
{"scheduling": {"version": 1, "id": "v0.6/42", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 42, "tier": "S", "dependencies": [], "domains": ["PLT"], "paths": ["resources/js/Pages/"], "hotspots": []}}
---
# Unidad v0.6/42: Sin restos de la navegación antigua: botones «Volver al menú» y Sonido duplicado

## Identidad y resultado
- **Tipo:** fix. **Rama:** `fix/v0.6-42-navegacion-sin-restos`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** comparación de main con el diseño pedida por la persona responsable el 2026-12-17. Las unidades anteriores cumplen sus criterios pero la pantalla no se parece a la imagen: esta unidad la ajusta a la imagen.

## Qué construir
1. Se quitan los botones «Volver al menú» de las pantallas a las que ya lleva la barra (Amigos, Catálogo y las demás que lo tengan), salvo el resultado de partida.
2. Sonido aparece solo en Ajustes; se quita la entrada de Perfil.

## Alcance y camino
Copiar la composición de la imagen (disposición, tamaños, jerarquía, iconos, escenas) con los componentes y tokens del repo. Colores: los de `docs/design/estilo.md` (GAP-096). Lo que depende de GAP-095 no entra.

## Criterios de aceptación
Criterios locales (CAP23, GAP-095, GAP-096):
- **Sin restos:** ninguna pantalla con barra de pestañas tiene «Volver al menú».
- **Sonido:** el interruptor está en Ajustes y no en Perfil.
- **Sin desplazamiento horizontal** a 360, 390 y 1280 px, y nada cortado.
- **Sin regresión:** los tests existentes de la pantalla siguen en verde.

## Contratos de implementación
Sin cambios de reglas del motor, economía ni catálogo.

## Diseño
Imágenes en el repo: `docs/design/rediseno/mapa.png` `docs/design/rediseno/social.png`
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

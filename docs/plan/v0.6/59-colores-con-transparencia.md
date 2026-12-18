---
{"scheduling": {"version": 1, "id": "v0.6/59", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 59, "tier": "S", "dependencies": [], "domains": ["PLT"], "paths": ["tailwind.config.js", "resources/css/", "resources/js/"], "hotspots": ["tailwind.config.js"]}}
---
# Unidad v0.6/59: Las clases de color con transparencia (bg-panel/90 y similares) pintan su fondo

## Identidad y resultado
- **Tipo:** fix. **Rama:** `fix/v0.6-59-colores-con-transparencia`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** revisión en producción del 2026-12-18. En `tailwind.config.js` los colores son variables CSS con hex (`ink: 'var(--ink)'`), y Tailwind 3 no genera los modificadores de opacidad sobre ellas: `bg-panel/90`, `bg-ink/70`, `from-neon/40`… no producen ninguna regla. Así fallaron el foco de Inicio (arreglado en v0.6/55 con `color-mix`) y el fondo de «No tienes sobres sin abrir» (PR #255).

## Qué construir
1. Los colores de `theme.extend.colors` admiten modificador de opacidad. Defecto: definirlos con `<alpha-value>` y `color-mix`, por ejemplo `ink: 'color-mix(in srgb, var(--ink) calc(<alpha-value> * 100%), transparent)'`, sin tocar los valores de `resources/css/app.css`. Sin modificador, el color sale como ahora (opaco).
2. Los usos que hoy no pintan pasan a pintar con su transparencia: `bg-panel/90` (5), `bg-panel-2/90`, `bg-ink/90` y `bg-ink/70`. Localizarlos con `grep -rE "(bg|text|border|from|to|via)-(ink|panel|panel-2|line|text|muted|neon|action|live|coin|ok)/[0-9]+" resources/js`.
3. Revisar cada pantalla afectada: si un panel que antes era transparente queda peor con fondo, se ajusta ese uso, no la configuración.

## Alcance y camino
Solo configuración de Tailwind y las clases afectadas. Sin cambios de paleta (GAP-096), reglas, economía ni catálogo.

## Criterios de aceptación
Criterios locales (GAP-096):
- **Genera:** test sobre el CSS compilado: `bg-panel/90`, `bg-ink/70` y `from-neon/40` producen regla con el color de su variable y su transparencia.
- **Sin cambio sin modificador:** `bg-panel` y `text-text` siguen resolviendo a su variable sin transparencia.
- **Sin regresión:** la suite de Vitest y los tests de v0.6/55 siguen en verde.

## Contratos de implementación
Se conservan los nombres de color y las variables CSS. Sin cambios de props, rutas ni eventos.

## Diseño
El PR adjunta capturas a 390 y 1280 px de cada pantalla con un uso afectado, antes y después.

## Primer checkpoint
Lista de los usos afectados con su pantalla.

## Definition of Done
- [ ] Tests de los criterios
- [ ] Capturas antes y después en el PR
- [ ] CI en verde

## Fuera de alcance
Cambios de paleta o de tokens, y migrar a Tailwind 4.

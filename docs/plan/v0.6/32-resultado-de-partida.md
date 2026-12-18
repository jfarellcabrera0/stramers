---
{"scheduling": {"version": 1, "id": "v0.6/32", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 32, "tier": "M", "dependencies": [], "domains": ["CMB", "PRG", "PLT"], "paths": ["resources/js/Pages/Match/", "resources/js/Components/Match/"], "hotspots": []}}
---
# Unidad v0.6/32: Pantalla de resultado de partida: victoria o derrota con estadísticas y recompensas

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-32-resultado-de-partida`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** «Stramers · Rediseño de cartas», página «Rediseño total» (Design, https://claude.ai/code/artifact/af5c2e0d-dd76-45ae-b950-8eb7d22655b4); artboards: Resultado (1 · Victoria y 2 · Derrota) y ResultadoPC. Revisión del rediseño pedida por la persona responsable el 2026-12-17 (GAP-095).

## Qué construir
1. VICTORIA en verde con rebote y brillo, o DERROTA con un mensaje amable («Casi. Al rival le quedaban 3 de vida»).
2. Tres cifras: turnos, daño y cartas jugadas.
3. Recompensas que ya existen: monedas y experiencia, con la barra de nivel.
4. En la derrota, qué carta te hizo más daño.
5. OTRA PARTIDA / REVANCHA (mismo mazo, misma dificultad o mismo amigo) y VOLVER AL MENÚ.

## Alcance y camino
Ver «Qué construir». Lo que el diseño muestra y depende de una decisión pendiente (GAP-095: tienda de cosméticos, misiones, clasificatoria y rangos, estado en línea, copias, sobre ganado, añadir amigos por código) no entra.

## Dominios afectados
CMB, PRG, PLT.

## Rutas afectadas
- `resources/js/Pages/Match/` (existente o planificada)
- `resources/js/Components/Match/` (existente o planificada)

## Criterios de aceptación
Criterios locales (CAP23, GAP-095):
- **Cifras:** al terminar se ven turnos, daño y cartas jugadas de esa partida.
- **Recompensas:** se ven las monedas y la experiencia ganadas y la barra de nivel.
- **Otra partida:** empieza una partida nueva con el mismo mazo y dificultad.
- **Movimiento reducido:** sin rebote ni brillo.

## Contratos de implementación
Sin cambios de reglas del motor, economía ni catálogo.

## Ajustes y glosario
Términos de `GLOSSARY.md`.

## Diseño
Resultado (1 · Victoria y 2 · Derrota) y ResultadoPC. Comparar con capturas a 390 px y 1280 px.
Imágenes en el repo: `docs/design/rediseno/resultado.png` `docs/design/rediseno/resultado-pc.png` 

## Relaciones y prerrequisitos
GAP-095, CAP23.

## Primer checkpoint
Falla el test de «Cifras».

## Definition of Done
- [ ] Test «Cifras»
- [ ] Test «Recompensas»
- [ ] Test «Otra partida»
- [ ] Test «Movimiento reducido»
- [ ] Respeta `prefers-reduced-motion` donde haya movimiento
- [ ] CI en verde

## Tamaño y planificación
Tier M.

## Fuera de alcance
Lo de GAP-095 pendiente de decisión.

---
{"scheduling": {"version": 1, "id": "v0.6/21", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 21, "tier": "S", "dependencies": [], "domains": ["PLT"], "paths": ["resources/css/app.css", "resources/js/Components/Card/Card.vue", "resources/css/__tests__/contrast.test.js"], "hotspots": []}}
---
# Unidad v0.6/21: La vida de la carta vuelve a texto blanco sobre un rojo más oscuro

## Identidad y resultado
- **Tipo:** fix. **Rama:** `fix/v0.6-21-vida-texto-blanco`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** GAP-087, decisión de la persona responsable del 2026-12-17: oscurecer el fondo de la vida y mantener el texto blanco, como en el diseño.

## Qué construir
1. El fondo de la vida (`--card-hp`, hoy `#ff3b5c`) se oscurece lo justo para que el texto blanco llegue a 4,5:1, manteniendo el tono rojo-rosa. El bisel (`--card-hp-bevel`) se ajusta para que siga viéndose el relieve.
2. La vida lleva texto blanco en todas las cartas (colección, mano, mesa e inspector).
3. El daño no cambia.

## Alcance y camino
Solo CSS y la carta.

## Dominios afectados
PLT.

## Rutas afectadas
- `resources/css/app.css` (existente)
- `resources/js/Components/Card/Card.vue` (existente)
- `resources/css/__tests__/contrast.test.js` (existente)

## Criterios de aceptación
- **CAP21-F01-AC01:** el texto blanco sobre el fondo de la vida tiene un contraste de al menos 4,5:1.
- **Color:** el fondo sigue siendo un rojo-rosa reconocible (mismo tono, solo más oscuro).
- **Sin regresión:** el resto de pares de `contrast.test.js` sigue en verde.

## Contratos de implementación
Sin cambios.

## Ajustes y glosario
Vida.

## Diseño
Diseño de cartas: vida en blanco.

## Relaciones y prerrequisitos
GAP-087, GAP-086.

## Primer checkpoint
Falla `CAP21_F01_AC01 el texto blanco de la vida llega a 4,5:1`.

## Definition of Done
- [ ] Test «CAP21-F01-AC01»
- [ ] Test «Sin regresión»
- [ ] CI en verde

## Tamaño y planificación
Tier S.

## Fuera de alcance
El daño y el resto de colores de la carta.

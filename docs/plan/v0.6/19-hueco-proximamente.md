---
{"scheduling": {"version": 1, "id": "v0.6/19", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 19, "tier": "S", "dependencies": [{"task": "v0.6/04", "gate": "start"}, {"task": "v0.6/07", "gate": "start"}], "domains": ["TND", "PLT"], "paths": ["resources/js/data/expansions/", "resources/js/Components/Shop/", "resources/js/Components/Home/"], "hotspots": []}}
---
# Unidad v0.6/19: Una expansión anunciada se ve como «Próximamente» en el menú y al final del carrusel

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-19-hueco-proximamente`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.6/04](04-sobre-por-datos.md) (start); [v0.6/07](07-menu-principal.md) (start).
- **Origen:** «Stramers · Rediseño de cartas», página «Rediseño total» (Design, https://claude.ai/code/artifact/af5c2e0d-dd76-45ae-b950-8eb7d22655b4); artboards: Sobres y expansiones («Expansión 05 · Próximamente · Gratis para todos»), Menú · móvil («El último hueco será "Próximamente"»). Decisión de la persona responsable del 2026-12-17 (GAP-094).

## Qué construir
1. El archivo de datos de una expansión admite `"estado": "proximamente"`. Sin ese campo, la expansión está disponible como hasta ahora.
2. `PackSleeve` dibuja una expansión próxima con su número, «PRÓXIMAMENTE» y «GRATIS PARA TODOS», en gris y sin brillo, flotación ni partículas, y no se puede abrir ni comprar.
3. El carrusel de sobres del menú termina con ese hueco si hay una expansión próxima. Si no hay ninguna, no aparece nada.

## Alcance y camino
Solo cliente y datos de presentación. No crea ninguna expansión real: los tests usan una de prueba.

## Dominios afectados
TND, PLT.

## Rutas afectadas
- `resources/js/data/expansions/index.js` (existente)
- `resources/js/Components/Shop/PackSleeve.vue` (existente)
- `resources/js/Components/Home/PacksView.vue` (existente)

## Criterios de aceptación
Sin AC en la spec (GAP-090). Criterios locales:
- **Hueco:** dada una expansión con `estado: "proximamente"`, entonces el carrusel termina con un sobre «PRÓXIMAMENTE · GRATIS PARA TODOS» con su número.
- **No se abre:** ese sobre no tiene acción de abrir ni de comprar, y tocarlo no hace nada.
- **Sin anuncio:** sin expansiones próximas, el carrusel es el mismo de hoy.
- **Movimiento reducido:** el hueco no se anima nunca.

## Contratos de implementación
El estado vive en el archivo de datos de la expansión (v0.6/04): anunciar una expansión es añadir su archivo con ese campo.

## Ajustes y glosario
Expansión, Sobre.

## Diseño
Sobres y expansiones: hueco «Expansión 05 · Próximamente».

## Relaciones y prerrequisitos
P2 del PLAN (el regalo va con la primera expansión, fuera de esta unidad), GAP-094.

## Primer checkpoint
Falla `GAP094_PROX_AC01 una expansión próxima cierra el carrusel`.

## Definition of Done
- [ ] Test «Hueco»
- [ ] Test «No se abre»
- [ ] Test «Sin anuncio»
- [ ] Test «Movimiento reducido»
- [ ] CI en verde

## Tamaño y planificación
Tier S.

## Fuera de alcance
Expansiones reales, sus cartas y nombres, y el regalo de 2 sobres (P2).

---
{"scheduling": {"version": 1, "id": "v0.1/18", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 18, "tier": "L", "dependencies": [{"task": "v0.1/16", "gate": "start"}, {"task": "v0.1/07", "gate": "integration"}], "domains": ["CMB", "CAT", "ADM"], "paths": ["resources/js/Game/engine/cards.js", "resources/js/Game/engine/effects/", "app/Http/Controllers/MatchController.php", "tests/Feature/Match/CardsFromCatalogTest.php"], "hotspots": ["database/data/cartas.json"]}}
---
# Unidad v0.1/18: La partida usa los datos de cartas del catálogo y nunca una copia en el cliente

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.1-18-cartas-de-partida-desde-bd`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.1/16](16-partida-ia-en-app.md) (start), [v0.1/07](07-admin-editar-carta.md) (integration).

## Qué construir
Garantizar que coste, daño, vida, categoría, rareza y texto vienen del catálogo: si un administrador cambia una estadística, la siguiente partida la usa. Se elimina del cliente cualquier tabla de cartas que haya quedado del port.

## Alcance y camino
Motor y controlador. Si v0.1/16 ya lo cumple del todo, esta unidad se reduce a los tests y a borrar las copias que queden.

## Dominios afectados
CMB (Combate), CAT (Catálogo), ADM (Administración). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Game/engine/cards.js`: construye las definiciones desde props y efectos por slug (existente)
- `resources/js/Game/engine/effects/`: efectos indexados por slug (existente)
- `app/Http/Controllers/MatchController.php`: props cards (existente)
- `tests/Feature/Match/CardsFromCatalogTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP08-F01-AC05:** Dada una partida, entonces coste, daño, vida, categoría, rareza y texto de cada carta salen del catálogo y no de una copia en el código del cliente. Los efectos de las cartas se identifican por su slug.

## Contratos de implementación
Un slug sin efecto programado no rompe la partida: se juega como creador o meme sin efecto (ADR-0003). Al arrancar, el motor avisa en consola de los slugs del catálogo sin efecto (para el administrador, OQ-007).

## Ajustes y glosario
Catálogo, Slug de carta, Motor de combate.

## Diseño
No aplica.

## Relaciones y prerrequisitos
ADR-0003, OQ-007. Dependencia `integration` con v0.1/07 para la prueba de punta a punta (editar y jugar).

## Primer checkpoint
Falla primero `CAP08_F01_AC05 una carta con coste cambiado en props cuesta lo nuevo en el motor`.

## Definition of Done
- [ ] CAP08_F01_AC05 coste, daño y vida cambiados en las props se aplican en el motor (Vitest)
- [ ] test_CAP08_F01_AC05_props_de_partida_salen_de_la_bd (Feature)
- [ ] CAP08_F01_AC05 un slug sin efecto se juega sin romper (Vitest)
- [ ] No queda ninguna tabla de estadísticas de cartas en `resources/js` (comprobación con grep en la CI o en un test)
- [ ] CI en verde

## Tamaño y planificación
Tier **L**. L: contrato compartido entre el catálogo (CAT y ADM) y el motor (CMB).

## Fuera de alcance
Programar efectos nuevos.

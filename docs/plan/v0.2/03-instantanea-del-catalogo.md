---
{"scheduling": {"version": 1, "id": "v0.2/03", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 3, "tier": "M", "dependencies": [{"task": "v0.2/01", "gate": "start"}], "domains": ["CMB", "CAT", "ADM"], "paths": ["app/Http/Controllers/MatchController.php", "app/Services/MatchReplayer.php", "tests/Feature/Match/CatalogSnapshotTest.php"], "hotspots": []}}
---
# Unidad v0.2/03: Una edición de cartas en mitad de una partida no cambia su repetición

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.2-03-instantanea-del-catalogo`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.2/01](01-tracer-partida-validada.md) (start).

## Qué construir
Garantizar y probar que la repetición usa la instantánea guardada al empezar, aunque un administrador edite una carta mientras tanto.

## Alcance y camino
Servidor. Si v0.2/01 ya lo cumple, esta unidad añade el test de punta a punta y cierra los huecos que encuentre.

## Dominios afectados
CMB (Combate), CAT (Catálogo), ADM (Administración). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `app/Http/Controllers/MatchController.php`: props cards = catalog_snapshot (existente)
- `app/Services/MatchReplayer.php`: usar catalog_snapshot (existente)
- `tests/Feature/Match/CatalogSnapshotTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP11-F01-AC06:** Dada una partida en curso, cuando un administrador edita una de sus cartas, entonces la repetición usa los valores que tenían las cartas al empezar la partida.

## Contratos de implementación
El navegador recibe exactamente `catalog_snapshot` y nunca otra lectura del catálogo.

## Ajustes y glosario
Catálogo, Repetición.

## Diseño
No aplica.

## Relaciones y prerrequisitos
ADR-0003, ADR-0005.

## Primer checkpoint
Falla primero `test_CAP11_F01_AC06_editar_carta_durante_partida_no_cambia_repeticion`.

## Definition of Done
- [ ] test_CAP11_F01_AC06_editar_carta_durante_partida_no_cambia_repeticion (sube el coste de una carta de la partida entre empezar y cerrar)
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M: contrato compartido entre CAT y CMB, pero pequeño.

## Fuera de alcance
Versionado del catálogo.

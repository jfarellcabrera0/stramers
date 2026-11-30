---
{"scheduling": {"version": 1, "id": "v0.2.1/04", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 4, "tier": "S", "dependencies": [{"task": "v0.2.1/01", "gate": "integration"}], "domains": ["PRG"], "paths": ["tests/Feature/Progression/MatchAchievementsTest.php", "database/data/logros.json", "database/migrations/*_rename_vuelta_epica.php"], "hotspots": ["database/data/logros.json"]}}
---
# Unidad v0.2.1/04: El test del récord de TheGrefg deja de fallar a veces y el logro de remontar se llama «Vuelta épica»

## Identidad y resultado
- **Tipo:** fix. **Rama:** `fix/v0.2.1-04-test-estable-y-vuelta-epica`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.2.1/01](01-semilla-128-bits.md) (integration).

## Qué construir
Dos arreglos pequeños:
- el test `MatchAchievementsTest` del récord de TheGrefg no fija la semilla, y en una de cada 5 o 6 ejecuciones la IA elimina a TheGrefg antes del récord;
- el logro con slug `remontada` pasa a mostrarse como «Vuelta épica» (GAP-012). El slug no cambia, porque es inmutable.

## Alcance y camino
Un test y un dato.

## Dominios afectados
PRG (Progresión). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `tests/Feature/Progression/MatchAchievementsTest.php`: semilla fija en el caso del récord de TheGrefg (existente)
- `database/data/logros.json`: nombre mostrado del logro de remontar (existente)
- `database/migrations/*_rename_vuelta_epica.php`: no hace falta si el nombre se lee del JSON; solo si se guarda en BD (planificada)

## Criterios de aceptación
- Ninguno propio: refuerza ACs ya cubiertos o cierra un hueco (ver «Qué construir»).

## Contratos de implementación
Con un motor de test que use un doble, o con una semilla y una mesa con las que la IA no pueda eliminar a TheGrefg. El test se ejecuta 20 veces seguidas en el PR para demostrar que es estable.

## Ajustes y glosario
Logro, Remontada (el término del glosario sigue siendo el bit extra del chat).

## Diseño
No aplica.

## Relaciones y prerrequisitos
GAP-012 (resuelto).

## Primer checkpoint
Falla primero `test_logro_remontar_se_muestra_como_vuelta_epica`.

## Definition of Done
- [ ] MatchAchievementsTest estable en 20 ejecuciones seguidas (salida en el PR)
- [ ] test_logro_remontar_se_muestra_como_vuelta_epica
- [ ] CI en verde

## Tamaño y planificación
Tier **S**. S.

## Fuera de alcance
Otros logros.

---
{"scheduling": {"version": 1, "id": "v0.2/08", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 8, "tier": "M", "dependencies": [{"task": "v0.2/07", "gate": "start"}], "domains": ["CAT", "CMB"], "paths": ["database/data/cartas.json", "database/migrations/*_rebalance_cards_v0_2.php", "docs/tech/equilibrio.md", "tests/Feature/Catalog/BalanceV02Test.php"], "hotspots": ["database/data/cartas.json", "database/migrations/"]}}
---
# Unidad v0.2/08: El catálogo queda dentro de los rangos de equilibrio, con cada cambio aprobado por un humano

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.2-08-ajuste-de-equilibrio`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.2/07](07-informe-de-equilibrio.md) (start).

## Qué construir
Proponer, con el informe de v0.2/07, los cambios mínimos de valores (coste, daño o vida) para que quien empieza y todas las cartas queden dentro de los rangos. Los efectos no cambian. El PR incluye una tabla carta → cambio → efecto medido para que un humano apruebe cada fila.

## Alcance y camino
Datos y una migración de datos. **No se fusiona sin la aprobación explícita, carta a carta, de la persona responsable** (CLAUDE.md: el equilibrio de cartas es una decisión de producto).

## Dominios afectados
CAT (Catálogo), CMB (Combate). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `database/data/cartas.json`: valores de las cartas ajustadas (existente)
- `database/migrations/*_rebalance_cards_v0_2.php`: aplica los mismos cambios en bases de datos ya sembradas (la siembra no actualiza, OT-005) (planificada)
- `docs/tech/equilibrio.md`: informe antes y después (existente)
- `tests/Feature/Catalog/BalanceV02Test.php`: tests (planificada)

## Criterios de aceptación
- **CAP12-F02-AC02:** Dado el informe de equilibrio sobre el catálogo sembrado, entonces quien empieza gana entre el 50 % y el 56 % de las partidas, y ninguna carta obtenible queda por debajo del 44 % ni por encima del 56 % de victorias cuando está en el mazo. Cada cambio de valores de una carta lo aprueba un humano en el PR.

## Contratos de implementación
Solo cambian `cost`, `atk` y `hp`. Los slugs, los textos y los efectos no se tocan. La migración actualiza por slug y solo si el valor actual es el original (para no pisar ediciones hechas desde administración).

## Ajustes y glosario
Informe de equilibrio, Carta.

## Diseño
No aplica.

## Relaciones y prerrequisitos
**OQ-013.** Si se elige C (no tocar cartas), esta unidad se cancela y CAP12-F02-AC02 se retira.

## Primer checkpoint
Falla primero `CAP12_F02_AC02 rangos` sobre el catálogo actual (Andorra, TheGrefg y AuronPlay están por debajo).

## Definition of Done
- [ ] CAP12_F02_AC02 el informe de 4000 partidas queda dentro de los rangos (Vitest con semilla fija; puede tardar: se ejecuta en la CI como job aparte si supera 60 s)
- [ ] test_migracion_actualiza_por_slug_solo_valores_originales
- [ ] Tabla de cambios aprobada en el PR por la persona responsable
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M: pocos ficheros, pero la decisión es de producto.

## Fuera de alcance
Cambiar efectos o crear cartas.

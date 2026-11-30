---
{"scheduling": {"version": 1, "id": "v0.2.1/03", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 3, "tier": "M", "dependencies": [], "domains": ["IDN"], "paths": ["database/migrations/*_unique_lower_nick.php", "app/Rules/ValidNick.php", "app/Actions/Fortify/CreateNewUser.php", "tests/Feature/Identity/NickTest.php"], "hotspots": ["database/migrations/"]}}
---
# Unidad v0.2.1/03: La base de datos impide dos nicks que solo cambian en mayúsculas

## Identidad y resultado
- **Tipo:** fix. **Rama:** `fix/v0.2.1-03-nick-unico-sin-mayusculas`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.

## Qué construir
Índice único sobre `lower(nick)` (GAP-031), para que dos registros simultáneos no puedan crear «Ana» y «ana». La migración falla con un mensaje claro si ya existen duplicados, sin tocar datos.

## Alcance y camino
Base de datos y el tratamiento del error de unicidad. Refuerza CAP01-F01-AC02 (v0.1), que ya está cubierto; esta unidad no añade ACs.

## Dominios afectados
IDN (Identidad). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `database/migrations/*_unique_lower_nick.php`: índice único sobre lower(nick) (planificada)
- `app/Rules/ValidNick.php`: se mantiene; la base de datos es la última barrera (existente)
- `app/Actions/Fortify/CreateNewUser.php`: error de unicidad de la base de datos convertido en el mensaje «Ese nick ya está en uso» (existente)
- `tests/Feature/Identity/NickTest.php`: tests (existente)

## Criterios de aceptación
- Ninguno propio: refuerza ACs ya cubiertos o cierra un hueco (ver «Qué construir»).

## Contratos de implementación
Índice de expresión, válido en SQLite y en Postgres. El perfil público (`/jugadores/{nick}`) sigue buscando sin distinguir mayúsculas.

## Ajustes y glosario
Nick.

## Diseño
No aplica.

## Relaciones y prerrequisitos
GAP-031 (resuelto).

## Primer checkpoint
Falla primero `test_CAP01_F01_AC02_indice_impide_nick_igual_en_minusculas` (insertando directamente en la base de datos).

## Definition of Done
- [ ] test_CAP01_F01_AC02_indice_impide_nick_igual_en_minusculas
- [ ] test_carrera_de_registro_da_nick_en_uso_y_no_500
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M: toca la tabla `users`, que usan todos los dominios.

## Fuera de alcance
Cambiar el formato del nick.

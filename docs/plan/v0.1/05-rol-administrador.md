---
{"scheduling": {"version": 1, "id": "v0.1/05", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 5, "tier": "L", "dependencies": [{"task": "v0.1/02", "gate": "start"}], "domains": ["IDN", "ADM", "PLT"], "paths": ["database/migrations/*_add_is_admin_to_users_table.php", "app/Http/Middleware/EnsureAdmin.php", "bootstrap/app.php", "app/Console/Commands/MakeAdmin.php", "routes/web.php", "resources/js/Pages/Admin/Cards/Index.vue", "resources/js/Pages/Menu.vue", "tests/Feature/Admin/AdminAccessTest.php"], "hotspots": ["app/Models/User.php", "database/migrations/", "routes/web.php", "resources/js/Pages/Menu.vue"]}}
---
# Unidad v0.1/05: Solo los administradores ven y abren las pantallas de administración

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.1-05-rol-administrador`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.1/02](02-menu-principal.md) (start).

## Qué construir
Rol de administrador, el middleware, el comando de consola para concederlo y una lista de cartas en `/admin/cartas` visible solo para administradores.

## Alcance y camino
Base de datos, middleware, comando, una ruta y una página mínima.

## Dominios afectados
IDN (Identidad), ADM (Administración), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `database/migrations/*_add_is_admin_to_users_table.php`: columna is_admin (planificada)
- `app/Http/Middleware/EnsureAdmin.php`: 403 si no es administrador (planificada)
- `bootstrap/app.php`: alias del middleware (existente)
- `app/Console/Commands/MakeAdmin.php`: `php artisan stramers:admin {email}` (planificada)
- `routes/web.php`: grupo /admin (existente)
- `resources/js/Pages/Admin/Cards/Index.vue`: lista de cartas para administrar (solo lectura) (planificada)
- `resources/js/Pages/Menu.vue`: acceso «Administrar cartas» (existente)
- `tests/Feature/Admin/AdminAccessTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP01-F03-AC01:** Dado un jugador que no es administrador, cuando abre una ruta de administración, entonces recibe un error 403 y no ve datos de administración.
- **CAP01-F03-AC02:** Dado un administrador, cuando abre el menú principal, entonces ve el acceso «Administrar cartas». Un jugador que no es administrador no lo ve.
- **CAP01-F03-AC03:** Dado cualquier jugador, entonces no existe ninguna pantalla ni petición web que le permita concederse a sí mismo o a otros el rol de administrador. El rol se concede fuera de la web (consola o siembra).

## Contratos de implementación
`is_admin` no está en `$fillable` y no aparece en ningún formulario. Se comparte con Inertia como `auth.user.is_admin`.

## Ajustes y glosario
Administrador.

## Diseño
Layout retro de la unidad 02.

## Relaciones y prerrequisitos
—

## Primer checkpoint
Falla primero `test_CAP01_F03_AC01_no_admin_recibe_403`.

## Definition of Done
- [ ] test_CAP01_F03_AC01_no_admin_recibe_403_en_rutas_admin
- [ ] test_CAP01_F03_AC02_menu_muestra_acceso_solo_a_admin
- [ ] test_CAP01_F03_AC03_is_admin_no_asignable_por_peticion (registro y perfil con is_admin=1 no lo cambian)
- [ ] test_comando_stramers_admin_concede_rol
- [ ] CI en verde

## Tamaño y planificación
Tier **L**. L: autenticación y permisos.

## Fuera de alcance
Crear y editar cartas (v0.1/06 y 07).

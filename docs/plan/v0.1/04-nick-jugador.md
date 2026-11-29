---
{"scheduling": {"version": 1, "id": "v0.1/04", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 4, "tier": "L", "dependencies": [{"task": "v0.1/02", "gate": "start"}], "domains": ["IDN", "PLT"], "paths": ["database/migrations/*_add_nick_to_users_table.php", "app/Actions/Fortify/CreateNewUser.php", "app/Actions/Fortify/UpdateUserProfileInformation.php", "app/Rules/ValidNick.php", "resources/js/Pages/Auth/Register.vue", "resources/js/Pages/Profile/Partials/UpdateProfileInformationForm.vue", "resources/js/Pages/Menu.vue", "database/factories/UserFactory.php", "lang/es/", "tests/Feature/Identity/NickTest.php"], "hotspots": ["app/Models/User.php", "database/migrations/", "database/factories/UserFactory.php", "lang/es/"]}}
---
# Unidad v0.1/04: El jugador elige un nick único al registrarse y puede cambiarlo en su perfil

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.1-04-nick-jugador`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.1/02](02-menu-principal.md) (start).

## Qué construir
Nick obligatorio y único en el registro, y editable en el perfil. El menú pasa a mostrar el nick.

## Alcance y camino
Base de datos, acciones de Fortify, formularios de Jetstream y la factory. Los tests existentes de Jetstream (registro y perfil) se adaptan para enviar el nick.

## Dominios afectados
IDN (Identidad), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `database/migrations/*_add_nick_to_users_table.php`: columna nick única (planificada)
- `app/Actions/Fortify/CreateNewUser.php`: validación del nick (existente)
- `app/Actions/Fortify/UpdateUserProfileInformation.php`: cambio de nick (existente)
- `app/Rules/ValidNick.php`: formato y unicidad sin distinguir mayúsculas (planificada)
- `resources/js/Pages/Auth/Register.vue`: campo nick (existente)
- `resources/js/Pages/Profile/Partials/UpdateProfileInformationForm.vue`: campo nick (existente)
- `resources/js/Pages/Menu.vue`: mostrar el nick (existente)
- `database/factories/UserFactory.php`: nick único en la factory (existente)
- `lang/es/`: mensajes (planificada)
- `tests/Feature/Identity/NickTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP01-F01-AC01:** Dado un visitante, cuando se registra con nombre, nick, email y contraseña válidos, entonces se crea su cuenta y entra en el menú principal.
- **CAP01-F01-AC02:** Dado un nick que ya usa otro jugador (sin distinguir mayúsculas), cuando alguien intenta registrarse con él, entonces el registro se rechaza con el mensaje «Ese nick ya está en uso» y no se crea la cuenta.
- **CAP01-F01-AC03:** Dado un nick con menos de 3 o más de 20 caracteres, o con caracteres distintos de letras, números y guion bajo, cuando se intenta registrar, entonces se rechaza indicando el formato válido.
- **CAP01-F02-AC01:** Dado un jugador, cuando cambia su nick en el perfil por uno libre y válido, entonces se guarda y el menú principal muestra el nick nuevo.

## Contratos de implementación
Formato: `/^[A-Za-z0-9_]{3,20}$/`. La unicidad se comprueba con `lower(nick)`. A los jugadores que ya existan sin nick, la migración les asigna `user<id>` (GAP si hace falta).

## Ajustes y glosario
Nick, Jugador.

## Diseño
Formularios de Jetstream con el estilo retro del layout si ya existe; si no, el de Jetstream.

## Relaciones y prerrequisitos
OQ-010 (sin verificación de email).

## Primer checkpoint
Falla primero `test_CAP01_F01_AC02_nick_duplicado_rechazado`.

## Definition of Done
- [ ] test_CAP01_F01_AC01_registro_con_nick_entra_al_menu
- [ ] test_CAP01_F01_AC02_nick_duplicado_sin_distinguir_mayusculas_rechazado
- [ ] test_CAP01_F01_AC03_formato_de_nick_invalido_rechazado (3 casos: corto, largo, con símbolos)
- [ ] test_CAP01_F02_AC01_cambiar_nick_en_perfil
- [ ] Los tests de Jetstream de registro y perfil siguen en verde
- [ ] CI en verde

## Tamaño y planificación
Tier **L**. L: cambia el registro (autenticación) y la tabla `users`, que usan todos los dominios.

## Fuera de alcance
Buscar jugadores por nick (lo hace v0.1/20).

---
{"scheduling": {"version": 1, "id": "v0.1/21", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 21, "tier": "M", "dependencies": [{"task": "v0.1/20", "gate": "start"}], "domains": ["SOC", "MSG"], "paths": ["database/migrations/*_create_friendships_table.php", "app/Models/Friendship.php", "app/Services/Friends.php", "app/Http/Controllers/FriendController.php", "resources/js/Pages/Friends/Index.vue", "tests/Feature/Social/RespondRequestTest.php"], "hotspots": ["database/migrations/", "routes/web.php"]}}
---
# Unidad v0.1/21: El destinatario acepta o rechaza la solicitud y los amigos aparecen en la lista

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.1-21-responder-solicitud`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.1/20](20-solicitud-de-amistad.md) (start).

## Qué construir
Aceptar (crea la amistad en los dos sentidos y borra la solicitud), rechazar (la borra) y la lista de amigos con las solicitudes pendientes recibidas.

## Alcance y camino
Base de datos, servicio, controlador e interfaz.

## Dominios afectados
SOC (Social), MSG (Mensajería y notificaciones). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `database/migrations/*_create_friendships_table.php`: amistades (una fila por sentido) (planificada)
- `app/Models/Friendship.php`: modelo (planificada)
- `app/Services/Friends.php`: accept/reject en transacción (planificada)
- `app/Http/Controllers/FriendController.php`: accept/reject/index (existente)
- `resources/js/Pages/Friends/Index.vue`: lista y pendientes (existente)
- `tests/Feature/Social/RespondRequestTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP09-F01-AC03:** Dada una solicitud pendiente, cuando el destinatario la acepta, entonces los dos jugadores aparecen en la lista de amigos del otro.
- **CAP09-F01-AC04:** Dada una solicitud pendiente, cuando el destinatario la rechaza, entonces la solicitud desaparece y no se crea la amistad.
- **CAP09-F02-AC01:** Dado un jugador, cuando abre «Amigos» desde el menú principal, entonces ve sus amigos por nick y sus solicitudes pendientes recibidas.

## Contratos de implementación
Solo el destinatario puede aceptar o rechazar (si no, 404). `Friends::areFriends(a, b)` es la consulta que usará MSG en v0.1/24.

## Ajustes y glosario
Amigo, Solicitud de amistad.

## Diseño
Lista retro con botones Aceptar y Rechazar.

## Relaciones y prerrequisitos
—

## Primer checkpoint
Falla primero `test_CAP09_F01_AC03_aceptar_crea_amistad_bidireccional`.

## Definition of Done
- [ ] test_CAP09_F01_AC03_aceptar_crea_amistad_en_ambos_sentidos
- [ ] test_CAP09_F01_AC04_rechazar_borra_y_no_crea_amistad
- [ ] test_CAP09_F02_AC01_lista_amigos_y_pendientes_recibidas
- [ ] test_solo_destinatario_responde_404
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M: transacción sencilla entre dos filas de la misma tabla.

## Fuera de alcance
Eliminar amigos (v0.1/22).

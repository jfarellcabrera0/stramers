---
{"scheduling": {"version": 1, "id": "v0.1/20", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 20, "tier": "L", "dependencies": [{"task": "v0.1/04", "gate": "start"}, {"task": "v0.1/02", "gate": "start"}], "domains": ["SOC", "MSG", "IDN", "PLT"], "paths": ["database/migrations/*_create_friend_requests_table.php", "database/migrations/*_create_notifications_table.php", "app/Models/FriendRequest.php", "app/Notifications/FriendRequestReceived.php", "app/Http/Controllers/FriendController.php", "app/Http/Controllers/NotificationController.php", "resources/js/Components/Notifications/Bell.vue", "resources/js/Pages/Friends/Index.vue", "resources/js/Pages/Menu.vue", "tests/Feature/Social/FriendRequestTest.php"], "hotspots": ["database/migrations/", "routes/web.php", "resources/js/Pages/Menu.vue", "lang/es/"]}}
---
# Unidad v0.1/20: El jugador envía una solicitud de amistad por nick y el destinatario la ve en sus notificaciones

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.1-20-solicitud-de-amistad`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.1/04](04-nick-jugador.md) (start), [v0.1/02](02-menu-principal.md) (start).

## Qué construir
Primera rebanada social: enviar una solicitud por nick, que crea la notificación. El icono del menú muestra las no leídas y abre el panel, que las marca como leídas.

## Alcance y camino
Base de datos, notificación, dos controladores e interfaz. **Crea el contrato de notificaciones** que reutilizan v0.1/21, 23 y 24.

## Dominios afectados
SOC (Social), MSG (Mensajería y notificaciones), IDN (Identidad), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `database/migrations/*_create_friend_requests_table.php`: solicitudes (planificada)
- `database/migrations/*_create_notifications_table.php`: tabla estándar de Laravel (planificada)
- `app/Models/FriendRequest.php`: modelo (planificada)
- `app/Notifications/FriendRequestReceived.php`: notificación de base de datos (planificada)
- `app/Http/Controllers/FriendController.php`: POST /amigos/solicitudes (planificada)
- `app/Http/Controllers/NotificationController.php`: GET /notificaciones (planificada)
- `resources/js/Components/Notifications/Bell.vue`: icono, contador y panel (planificada)
- `resources/js/Pages/Friends/Index.vue`: formulario de solicitud (planificada)
- `resources/js/Pages/Menu.vue`: accesos «Amigos» y campana (existente)
- `tests/Feature/Social/FriendRequestTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP09-F01-AC01:** Dado un jugador, cuando envía una solicitud de amistad a un nick existente, entonces el destinatario recibe una notificación «<nick> quiere ser tu amigo».
- **CAP09-F01-AC02:** Dada una solicitud a uno mismo, a un nick que no existe, a alguien que ya es amigo o con otra solicitud pendiente entre los dos, entonces se rechaza con un mensaje que explica el motivo.
- **CAP10-F01-AC01:** Dado un jugador con notificaciones no leídas, entonces el icono de notificaciones del menú principal muestra cuántas son. Con 0 no muestra ningún número.
- **CAP10-F01-AC02:** Dado un jugador, cuando abre el panel de notificaciones, entonces ve sus notificaciones de la más reciente a la más antigua y todas pasan a leídas.

## Contratos de implementación
Formato de `data` de cada notificación: `{ kind: "friend_request"|"message", actor_nick, text, url }`. `GET /notificaciones` devuelve `{ unread, items: [{ id, kind, text, url, read_at, created_at }] }` ordenado de la más reciente a la más antigua y marca todas como leídas. El contador del menú se comparte como prop (`notifications.unread`).

## Ajustes y glosario
Solicitud de amistad, Amigo, Notificación, Nick.

## Diseño
Campana pixelada con un globo rojo (`--live`).

## Relaciones y prerrequisitos
OT-002. Errores 9 y 10 de V2 (`docs/tech/legado.md`).

## Primer checkpoint
Falla primero `test_CAP09_F01_AC02_no_a_uno_mismo`.

## Definition of Done
- [ ] test_CAP09_F01_AC01_solicitud_notifica_al_destinatario
- [ ] test_CAP09_F01_AC02_rechaza_a_si_mismo_inexistente_ya_amigo_y_pendiente (4 casos)
- [ ] test_CAP10_F01_AC01_contador_no_leidas_y_sin_numero_con_0
- [ ] test_CAP10_F01_AC02_panel_orden_reciente_y_marca_leidas
- [ ] CI en verde

## Tamaño y planificación
Tier **L**. L: contrato de notificaciones compartido por 3 consumidores.

## Fuera de alcance
Aceptar y rechazar (v0.1/21), borrar notificaciones y actualizar sin recargar (v0.1/23).

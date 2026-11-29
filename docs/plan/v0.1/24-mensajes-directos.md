---
{"scheduling": {"version": 1, "id": "v0.1/24", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 24, "tier": "M", "dependencies": [{"task": "v0.1/21", "gate": "start"}], "domains": ["MSG", "SOC", "IDN"], "paths": ["database/migrations/*_create_messages_table.php", "app/Models/Message.php", "app/Notifications/MessageReceived.php", "app/Http/Controllers/MessageController.php", "resources/js/Pages/Messages/Conversation.vue", "resources/js/Pages/Friends/Index.vue", "tests/Feature/Messages/MessagesTest.php"], "hotspots": ["database/migrations/", "routes/web.php"]}}
---
# Unidad v0.1/24: Dos amigos se envían mensajes privados con notificación

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.1-24-mensajes-directos`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.1/21](21-responder-solicitud.md) (start).

## Qué construir
Conversación privada entre amigos, con notificación al destinatario.

## Alcance y camino
Base de datos, notificación, controlador e interfaz. La conversación se refresca al enviar y con el mismo sondeo de 20 s que v0.1/23.

## Dominios afectados
MSG (Mensajería y notificaciones), SOC (Social), IDN (Identidad). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `database/migrations/*_create_messages_table.php`: mensajes (planificada)
- `app/Models/Message.php`: modelo (planificada)
- `app/Notifications/MessageReceived.php`: notificación (planificada)
- `app/Http/Controllers/MessageController.php`: GET/POST /mensajes/{nick} (planificada)
- `resources/js/Pages/Messages/Conversation.vue`: conversación (planificada)
- `resources/js/Pages/Friends/Index.vue`: enlace «Mensaje» (existente)
- `tests/Feature/Messages/MessagesTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP10-F02-AC01:** Dado un amigo, cuando el jugador le envía un mensaje de 1 a 500 caracteres, entonces el mensaje aparece en la conversación de los dos y el destinatario recibe una notificación de mensaje nuevo.
- **CAP10-F02-AC02:** Dado un jugador que no es amigo, cuando alguien intenta enviarle un mensaje, entonces se rechaza con un error 403.
- **CAP10-F02-AC03:** Dada una conversación, entonces sus mensajes se muestran en orden cronológico y solo la ven sus dos participantes.

## Contratos de implementación
`POST /mensajes/{nick} { body }` con 1 a 500 caracteres, recortado de espacios. Devuelve 403 si no son amigos (`Friends::areFriends`). La salida siempre se escapa (en Vue, nunca `v-html`). Límite de 20 mensajes por minuto.

## Ajustes y glosario
Mensaje, Amigo, Notificación. Ojo: no es el chat del directo de la partida.

## Diseño
Burbujas retro; las propias, a la derecha.

## Relaciones y prerrequisitos
Error 9 de V2 (en V2 se podía escribir a cualquiera).

## Primer checkpoint
Falla primero `test_CAP10_F02_AC02_no_amigo_403`.

## Definition of Done
- [ ] test_CAP10_F02_AC01_mensaje_en_ambas_conversaciones_y_notifica
- [ ] test_CAP10_F02_AC02_a_no_amigo_403
- [ ] test_CAP10_F02_AC03_orden_cronologico_y_solo_participantes
- [ ] test_body_vacio_o_mayor_de_500_rechazado
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M: incluye entradas del jugador (necesita revisor B), pero sin concurrencia.

## Fuera de alcance
Mensajes en tiempo real y mensajes a quien no es amigo.

---
{"scheduling": {"version": 1, "id": "v0.1/23", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 23, "tier": "M", "dependencies": [{"task": "v0.1/20", "gate": "start"}], "domains": ["MSG", "PLT"], "paths": ["app/Http/Controllers/NotificationController.php", "resources/js/Components/Notifications/Bell.vue", "tests/Feature/Notifications/ManageNotificationsTest.php"], "hotspots": []}}
---
# Unidad v0.1/23: El jugador borra notificaciones y el contador se actualiza sin recargar

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.1-23-gestionar-notificaciones`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.1/20](20-solicitud-de-amistad.md) (start).

## Qué construir
Borrar una notificación propia y consultar el contador cada 20 s mientras la pestaña está visible.

## Alcance y camino
Controlador e interfaz.

## Dominios afectados
MSG (Mensajería y notificaciones), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `app/Http/Controllers/NotificationController.php`: DELETE /notificaciones/{id} (existente)
- `resources/js/Components/Notifications/Bell.vue`: borrar y sondeo (existente)
- `tests/Feature/Notifications/ManageNotificationsTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP10-F01-AC03:** Dada una notificación, cuando el jugador la borra, entonces desaparece del panel. Nadie puede borrar notificaciones de otro jugador.
- **CAP10-F01-AC04:** Dado un jugador con el menú principal abierto, cuando recibe una notificación nueva, entonces el contador se actualiza sin recargar la página en 30 segundos como máximo.

## Contratos de implementación
Borrar la notificación de otro jugador devuelve 404. El sondeo es `GET /notificaciones?count=1`, que devuelve `{ unread }` y no marca nada como leído. Se pausa con `document.hidden`.

## Ajustes y glosario
Notificación.

## Diseño
Botón «×» por notificación.

## Relaciones y prerrequisitos
OT-002 (consulta periódica en lugar de websockets).

## Primer checkpoint
Falla primero `test_CAP10_F01_AC03_no_borra_ajena`.

## Definition of Done
- [ ] test_CAP10_F01_AC03_borrar_propia_y_no_ajena
- [ ] test_CAP10_F01_AC04_contador_se_actualiza_en_30s_sin_recargar (componente con temporizadores simulados; pendiente de integración: prueba manual en el navegador)
- [ ] test_count_no_marca_leidas
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M: autorización por dueño y sondeo.

## Fuera de alcance
Websockets (`LATER.md`).

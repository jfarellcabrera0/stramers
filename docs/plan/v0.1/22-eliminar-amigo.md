---
{"scheduling": {"version": 1, "id": "v0.1/22", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 22, "tier": "S", "dependencies": [{"task": "v0.1/21", "gate": "start"}], "domains": ["SOC"], "paths": ["app/Services/Friends.php", "app/Http/Controllers/FriendController.php", "resources/js/Pages/Friends/Index.vue", "tests/Feature/Social/RemoveFriendTest.php"], "hotspots": []}}
---
# Unidad v0.1/22: El jugador elimina a un amigo y la amistad desaparece para los dos

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.1-22-eliminar-amigo`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.1/21](21-responder-solicitud.md) (start).

## Qué construir
Eliminar a un amigo, con confirmación.

## Alcance y camino
Servicio, controlador e interfaz.

## Dominios afectados
SOC (Social). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `app/Services/Friends.php`: remove (existente)
- `app/Http/Controllers/FriendController.php`: DELETE /amigos/{nick} (existente)
- `resources/js/Pages/Friends/Index.vue`: botón con confirmación (existente)
- `tests/Feature/Social/RemoveFriendTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP09-F02-AC02:** Dado un amigo, cuando el jugador lo elimina, entonces deja de aparecer en la lista de amigos de los dos.

## Contratos de implementación
Borra las dos filas de amistad en una transacción. Los mensajes ya enviados se conservan; enviar mensajes nuevos queda bloqueado por CAP10-F02-AC02.

## Ajustes y glosario
Amigo.

## Diseño
Diálogo de confirmación retro.

## Relaciones y prerrequisitos
—

## Primer checkpoint
Falla primero `test_CAP09_F02_AC02_eliminar_amigo_ambos_sentidos`.

## Definition of Done
- [ ] test_CAP09_F02_AC02_eliminar_desaparece_en_ambas_listas
- [ ] CI en verde

## Tamaño y planificación
Tier **S**. S.

## Fuera de alcance
Bloquear jugadores.

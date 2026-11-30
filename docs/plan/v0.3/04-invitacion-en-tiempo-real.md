---
{"scheduling": {"version": 1, "id": "v0.3/04", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 4, "tier": "L", "dependencies": [{"task": "v0.3/02", "gate": "integration"}], "domains": ["CMB", "SOC", "PLT"], "paths": ["routes/channels.php", "app/Events/InvitationReceived.php", "database/migrations/*_create_match_invitations_table.php", "app/Http/Controllers/InvitationController.php", "resources/js/echo.js", "resources/js/Components/Invitations/", "tests/Feature/Friends/InvitationTest.php"], "hotspots": ["routes/channels.php", "package.json", "database/migrations/"]}}
---
# Unidad v0.3/04: Tracer de tiempo real: invitar a un amigo le llega al momento por websocket

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.3-04-invitacion-en-tiempo-real`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.3/02](02-servicios-de-fondo-y-salud.md) (integration).

## Qué construir
Primera rebanada de tiempo real: el botón «Invitar» de «Amigos» crea la invitación y el amigo ve el aviso al momento, en cualquier pantalla. Aceptar todavía no crea la partida (v0.3/05).

## Alcance y camino
Canal privado, evento, tabla, controlador y componente. En desarrollo, Reverb local (`php artisan reverb:start`).

## Dominios afectados
CMB (Combate), SOC (Social), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `routes/channels.php`: private-player.{id} (existente)
- `app/Events/InvitationReceived.php`: evento de difusión (planificada)
- `database/migrations/*_create_match_invitations_table.php`: invitaciones (planificada)
- `app/Http/Controllers/InvitationController.php`: POST /amigos/{nick}/invitar (planificada)
- `resources/js/echo.js`: Laravel Echo con Reverb (planificada)
- `resources/js/Components/Invitations/`: aviso de invitación con Aceptar/Rechazar (planificada)
- `tests/Feature/Friends/InvitationTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP18-F01-AC01:** Dado un jugador con mazo seleccionado, cuando invita a un amigo desde «Amigos», entonces el amigo recibe la invitación al momento (sin recargar), con «Aceptar» y «Rechazar».

## Contratos de implementación
Solo el dueño puede suscribirse a `private-player.{id}`. Carga del evento: `{ invitationId, fromNick, expiresAt }`. El cliente Echo se configura con variables `VITE_REVERB_*`.

## Ajustes y glosario
Invitación, Amigo.

## Diseño
Aviso retro fijo en la parte superior, con los botones «Aceptar» y «Rechazar» de 44 px.

## Relaciones y prerrequisitos
ADR-0008.

## Primer checkpoint
Falla primero `test_CAP18_F01_AC01_invitar_emite_evento_al_canal_del_amigo` (`Event::fake`).

## Definition of Done
- [ ] test_CAP18_F01_AC01_invitar_emite_evento_al_canal_del_amigo
- [ ] test_canal_privado_solo_para_su_dueno
- [ ] Prueba manual con dos navegadores y Reverb local, documentada en el PR
- [ ] CI en verde

## Tamaño y planificación
Tier **L**. L: canal de tiempo real nuevo, con autorización de canales.

## Fuera de alcance
Aceptar y crear la partida.

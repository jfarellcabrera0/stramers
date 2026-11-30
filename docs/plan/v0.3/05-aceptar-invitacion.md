---
{"scheduling": {"version": 1, "id": "v0.3/05", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 5, "tier": "L", "dependencies": [{"task": "v0.3/04", "gate": "start"}, {"task": "v0.3/06", "gate": "start"}], "domains": ["CMB", "SOC"], "paths": ["app/Http/Controllers/InvitationController.php", "app/Services/MatchLifecycle.php", "app/Console/Commands/ExpireInvitations.php", "app/Events/MatchStarted.php", "tests/Feature/Friends/AcceptInvitationTest.php"], "hotspots": ["routes/web.php"]}}
---
# Unidad v0.3/05: Aceptar la invitación pone a los dos amigos en la misma partida

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.3-05-aceptar-invitacion`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.3/04](04-invitacion-en-tiempo-real.md) (start), [v0.3/06](06-motor-con-dos-humanos.md) (start).

## Qué construir
Aceptar, rechazar, cancelar y caducar invitaciones, con las reglas de quién puede ser invitado. Al aceptar se crea la partida entre amigos y los dos navegadores entran en ella.

## Alcance y camino
Servidor y navegador.

## Dominios afectados
CMB (Combate), SOC (Social). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `app/Http/Controllers/InvitationController.php`: aceptar, rechazar y cancelar (existente)
- `app/Services/MatchLifecycle.php`: crear la partida entre amigos (existente)
- `app/Console/Commands/ExpireInvitations.php`: caducidad (o programación por cola) (planificada)
- `app/Events/MatchStarted.php`: aviso a los dos (planificada)
- `tests/Feature/Friends/AcceptInvitationTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP18-F01-AC02:** Dada una invitación pendiente, cuando pasan 2 minutos sin respuesta, quien invitó la cancela o el invitado la rechaza, entonces la invitación desaparece para los dos. Un jugador solo puede tener una invitación enviada pendiente.
- **CAP18-F01-AC03:** Dado un jugador que no es amigo, que no tiene mazo seleccionado o que ya está en una partida (contra la IA o contra un amigo), entonces no se le puede invitar y quien lo intenta ve el motivo.
- **CAP18-F01-AC04:** Dada una invitación aceptada, entonces los dos entran en la misma partida, cada uno con su mazo seleccionado, con las mismas reglas que contra la IA: quién empieza se decide al azar y quien empieza segundo recibe un Twitch.

## Contratos de implementación
Aceptar es atómico: comprueba que la invitación sigue pendiente y que ninguno de los dos tiene una partida en curso, y crea la partida. Una invitación ya resuelta devuelve 409.

## Ajustes y glosario
Invitación, Partida entre amigos, Mazo seleccionado.

## Diseño
Pantalla «Esperando a <nick>…» para quien invita, con «Cancelar».

## Relaciones y prerrequisitos
OQ-018 (2 minutos, configurable).

## Primer checkpoint
Falla primero `test_CAP18_F01_AC04_aceptar_crea_partida_con_los_dos_mazos`.

## Definition of Done
- [ ] test_CAP18_F01_AC02_caduca_cancela_rechaza_y_una_pendiente_por_jugador
- [ ] test_CAP18_F01_AC03_no_amigo_sin_mazo_o_en_partida_no_se_puede_invitar
- [ ] test_CAP18_F01_AC04_aceptar_crea_partida_con_los_dos_mazos_y_reglas (Node real)
- [ ] test_aceptar_dos_veces_409
- [ ] CI en verde

## Tamaño y planificación
Tier **L**. L: concurrencia (dos aceptaciones o una partida que empieza a la vez).

## Fuera de alcance
Jugar (v0.3/06 y siguientes).

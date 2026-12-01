---
{"scheduling": {"version": 1, "id": "v0.3.1/01", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 1, "tier": "L", "dependencies": [], "domains": ["CMB", "SOC", "IDN"], "paths": ["database/migrations/*_keep_friend_matches_on_user_delete.php", "app/Actions/Jetstream/DeleteUser.php", "app/Services/FriendMatchHistory.php", "app/Http/Resources/PublicProfile.php", "tests/Feature/Match/DeletedRivalTest.php"], "hotspots": ["database/migrations/", "app/Models/User.php"]}}
---
# Unidad v0.3.1/01: Si un amigo borra su cuenta, sus partidas siguen en tu historial como «Jugador eliminado»

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.3.1-01-rival-eliminado`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.

## Qué construir
Al borrar una cuenta, sus partidas contra la IA se borran como hasta ahora, pero las partidas entre amigos se conservan para el otro jugador, que ve al rival como «Jugador eliminado» (GAP-061).

## Alcance y camino
Base de datos, borrado de cuenta, historial y perfil.

## Dominios afectados
CMB (Combate), SOC (Social), IDN (Identidad). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `database/migrations/*_keep_friend_matches_on_user_delete.php`: user_id y opponent_id pasan a nullOnDelete (planificada)
- `app/Actions/Jetstream/DeleteUser.php`: borrar explícitamente las partidas contra la IA del jugador (existente)
- `app/Services/FriendMatchHistory.php`: rival nulo → «Jugador eliminado» (existente)
- `app/Http/Resources/PublicProfile.php`: V/D contra amigos sigue contando (existente)
- `tests/Feature/Match/DeletedRivalTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP18-F03-AC04:** Dado un jugador que borra su cuenta, entonces las partidas entre amigos en las que participó siguen en el historial del otro jugador, con el rival como «Jugador eliminado», y siguen contando en sus victorias y derrotas contra amigos.

## Contratos de implementación
`user_id` es el canal 0 (quien invitó) y `opponent_id` el canal 1, así que los dos pasan a `nullOnDelete`. El borrado de la cuenta elimina antes, a mano y en la misma transacción, las partidas `mode=ai` del jugador. Una partida entre amigos con los dos lados nulos se borra. Una partida `started` contra un jugador que borra su cuenta termina por abandono antes del borrado.

## Ajustes y glosario
Partida entre amigos, Perfil público.

## Diseño
En el historial y en el perfil, «Jugador eliminado» en gris y sin enlace.

## Relaciones y prerrequisitos
GAP-061 (resuelto: se cambia el defecto).

## Primer checkpoint
Falla primero `test_CAP18_F03_AC04_borrar_cuenta_conserva_la_partida_del_otro`.

## Definition of Done
- [ ] test_CAP18_F03_AC04_borrar_cuenta_conserva_la_partida_del_otro_con_jugador_eliminado (desde los dos lados: anfitrión e invitado)
- [ ] test_borrar_cuenta_borra_sus_partidas_contra_la_ia
- [ ] test_partida_started_termina_por_abandono_al_borrar_la_cuenta
- [ ] La migración funciona en SQLite y en Postgres (job de la CI)
- [ ] CI en verde

## Tamaño y planificación
Tier **L**. L: cambia claves foráneas de una tabla caliente y el borrado de cuentas.

## Fuera de alcance
Anonimizar otros datos (mensajes, amistades), que siguen borrándose en cascada.

---
{"scheduling": {"version": 1, "id": "v0.4/11", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 11, "tier": "M", "dependencies": [], "domains": ["COL", "MAZ", "PLT"], "paths": ["app/Console/Commands/ResetCards.php", "app/Services/CardReset.php", "README.md", "tests/Feature/Collection/CardResetTest.php"], "hotspots": []}}
---
# Unidad v0.4/11: Reiniciar las cartas de un jugador o de todos

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.4-11-reiniciar-cartas`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Origen:** la persona responsable pidió (2026-12-07, en sesión) poder reiniciar las cartas de todos los jugadores o, mejor, de uno solo indicando su nick (GAP-089).

## Qué construir
Un comando de consola `php artisan stramers:reiniciar-cartas` (como `stramers:admin`, CAP01-F03-AC03: lo que pide permisos fuertes se hace fuera de la web) que deja la colección de un jugador como al registrarse: el kit inicial (`StarterKit`) y su mazo «Mazo inicial» seleccionado.

- `stramers:reiniciar-cartas {nick}`: reinicia a ese jugador. El nick se busca exacto.
- `stramers:reiniciar-cartas --todos`: reinicia a todos. Pide confirmar escribiendo `REINICIAR` (o `--force` en una ejecución sin terminal) y muestra antes cuántos jugadores afecta.
- `--dry-run`: no escribe nada; dice a quién afectaría y cuántas cartas y mazos perdería cada uno.
- Hay que dar exactamente una de las dos formas (`{nick}` o `--todos`).

## Alcance y camino
Servidor (consola). Sin interfaz web, sin migraciones, y no se ejecuta solo: no va en migraciones, siembras ni planificador.

## Dominios afectados
COL (Colección), MAZ (Mazos), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `app/Console/Commands/ResetCards.php`: el comando (planificada)
- `app/Services/CardReset.php`: la regla, por jugador y en una transacción (planificada)
- `app/Services/StarterKit.php`: se reutiliza sin cambiarlo salvo que haga falta (existente)
- `tests/Feature/Collection/CardResetTest.php` (planificada)

## Criterios de aceptación
La spec no tiene ACs de reinicio. Criterios locales (GAP-089), sin referencia `CAP`:
- **Un jugador:** dado un jugador con cartas extra y mazos propios, cuando se reinicia por su nick, entonces su colección es exactamente el kit inicial, sus mazos anteriores desaparecen y tiene un único «Mazo inicial» con las cartas del kit y seleccionado.
- **Solo él:** los demás jugadores no cambian.
- **Se conserva lo demás:** monedas, XP y nivel, logros, amistades, mensajes, historial de partidas, estado del tutorial y rol de administrador no cambian.
- **Todos:** con `--todos` y confirmación se reinicia a todos; sin confirmar no se toca nada.
- **Simulacro:** con `--dry-run` no cambia ningún dato y el informe cuenta lo que cambiaría.
- **Nick desconocido o argumentos incorrectos:** error con código de salida distinto de 0 y sin cambios (ni nick ni `--todos`, o los dos a la vez).
- **Atómico e idempotente:** si falla el kit (catálogo sin sembrar) no se cambia nada de ese jugador; repetir el reinicio da el mismo estado.
- **Partidas en curso:** un jugador con una partida activa se reinicia igual y la partida sigue (su mazo se fotografió al empezar); queda anotado en el informe del comando.

## Contratos de implementación
- La regla vive en `app/Services/CardReset.php` (el comando solo lee argumentos, confirma e informa). Una transacción por jugador; orden de bloqueos jugador primero, como el resto de servicios.
- Se escribe `users.selected_deck_id` con `DeckSelector` (no asignable en masa). Los mazos se borran con sus filas de `card_deck`; `matches.deck_id` pasa a null por la clave foránea.
- El comando imprime una línea por jugador (nick, cartas antes → después, mazos borrados) y un resumen final.

## Ajustes y glosario
Términos: colección, mazo, kit inicial (`StarterKit`). Sin sinónimos prohibidos.

## Diseño
—

## Relaciones y prerrequisitos
Despliegue: la sesión no ejecuta el comando contra ningún entorno desplegado ni base compartida (CLAUDE.md, ADR-0007); lo ejecuta la persona responsable, con `--dry-run` antes.

## Primer checkpoint
Falla primero el Feature test de reiniciar a un jugador por su nick.

## Definition of Done
- [ ] Feature tests de los criterios de arriba (nick, solo él, se conserva lo demás, todos con y sin confirmación, simulacro, argumentos incorrectos, atómico e idempotente, partida en curso)
- [ ] Pint y `php artisan test` en verde en SQLite; CI en verde (incluido PostgreSQL)
- [ ] Guía corta de uso en `docs/process/` o en el README de operaciones, con el consejo de `--dry-run` primero
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M: un comando, un servicio y sus pruebas; es un cambio de datos destructivo, así que lo revisan A y B.

## Fuera de alcance
Reiniciar monedas, XP, logros o amistades; reiniciar desde la interfaz web; cartas obtenidas en el futuro (el reinicio no cambia el catálogo).

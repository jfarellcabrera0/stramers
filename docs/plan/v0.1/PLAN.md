# Plan v0.1: recuperar V2 sobre V3 e integrar el combate

Borrador para revisión humana, del 2026-11-29. La definición vive en estos ficheros; el estado, la prioridad y la persona asignada viven en el tracker. Todavía no se ha publicado ninguna unidad en el tracker: se publican cuando un humano lo pida.

## Cómo leer la tabla
- **Tier:** S, M o L, según las señales de `docs/process/work-unit-template.md`.
- **Dependencias:** `(s)` significa `start`: no se empieza hasta que la otra unidad esté en `main`. `(i)` significa `integration`: se puede empezar antes, pero quedan comprobaciones pendientes hasta la fusión.
- **Dominios:** los códigos de `docs/tech/dominios.md`.
- **Cobertura:** cada AC del PRD está en exactamente una unidad. El script que generó estos ficheros lo comprobó.

| Unidad | Resultado | Tier | Dominios | ACs | Depende de |
|---|---|---|---|---|---|
| [v0.1/00](00-ci-base.md) | La CI valida formato, tests y compilación en cada PR | S | PLT | — | — |
| [v0.1/01](01-tracer-catalogo.md) | Tracer: el jugador con sesión ve la lista de las 52 cartas sembradas | M | CAT, PLT | CAP02-F01-AC01, CAP02-F01-AC02, CAP02-F01-AC04 | 00 (i), 25 (s) |
| [v0.1/02](02-menu-principal.md) | Tras iniciar sesión, el jugador llega al menú principal retro con su nick | M | PLT, IDN | CAP07-F01-AC01, CAP07-F01-AC02, CAP07-F01-AC03, CAP01-F01-AC04, CAP01-F02-AC02 | 01 (s) |
| [v0.1/03](03-catalogo-completo.md) | El catálogo muestra las cartas con su aspecto retro, filtros y vista grande en el móvil | M | CAT, PLT | CAP02-F01-AC03, CAP02-F02-AC01, CAP02-F02-AC02, CAP02-F02-AC03, CAP02-F02-AC04, CAP02-F02-AC05 | 01 (s), 02 (s) |
| [v0.1/04](04-nick-jugador.md) | El jugador elige un nick único al registrarse y puede cambiarlo en su perfil | L | IDN, PLT | CAP01-F01-AC01, CAP01-F01-AC02, CAP01-F01-AC03, CAP01-F02-AC01 | 02 (s) |
| [v0.1/05](05-rol-administrador.md) | Solo los administradores ven y abren las pantallas de administración | L | IDN, ADM, PLT | CAP01-F03-AC01, CAP01-F03-AC02, CAP01-F03-AC03 | 02 (s) |
| [v0.1/06](06-admin-crear-carta.md) | Un administrador crea cartas nuevas con imagen redimensionada | M | ADM, CAT | CAP03-F01-AC01, CAP03-F01-AC02, CAP03-F01-AC03, CAP03-F01-AC04 | 05 (s), 03 (s) |
| [v0.1/07](07-admin-editar-carta.md) | Un administrador edita una carta sin romper colecciones ni mazos | M | ADM, CAT, COL, MAZ | CAP03-F02-AC01, CAP03-F02-AC02, CAP03-F02-AC03, CAP03-F02-AC04 | 06 (s), 13 (i) |
| [v0.1/08](08-coleccion-y-kit-inicial.md) | El jugador ve su colección y empieza con un kit inicial con el que puede jugar | L | COL, IDN, CAT, MAZ | CAP04-F01-AC01, CAP04-F01-AC02, CAP04-F01-AC03 | 03 (s), 04 (s) |
| [v0.1/09](09-monedas.md) | El jugador tiene un saldo de monedas auditable que nunca baja de cero | L | COL, IDN, PLT | CAP04-F02-AC01, CAP04-F02-AC02, CAP04-F02-AC03 | 02 (s), 04 (s) |
| [v0.1/10](10-tienda-escaparate.md) | La tienda muestra los tres sobres con su precio y avisa si faltan monedas | S | TND, COL, PLT | CAP05-F01-AC01, CAP05-F01-AC02 | 09 (s) |
| [v0.1/11](11-abrir-sobre.md) | Comprar un sobre cobra, entrega 5 cartas y convierte las repetidas en monedas de forma atómica | L | TND, COL, CAT | CAP05-F02-AC01, CAP05-F02-AC02, CAP05-F02-AC03, CAP05-F02-AC04, CAP05-F02-AC05, CAP05-F02-AC06 | 10 (s), 08 (s) |
| [v0.1/12](12-revelado-sobre.md) | Las cartas del sobre se revelan una a una marcando nuevas y repetidas | S | TND, PLT | CAP05-F02-AC07 | 11 (s) |
| [v0.1/13](13-crear-mazo.md) | El jugador crea un mazo de 20 cartas distintas de su colección | M | MAZ, COL, CAT, PLT | CAP06-F01-AC01, CAP06-F01-AC02, CAP06-F01-AC03 | 08 (s) |
| [v0.1/14](14-gestionar-mazos.md) | El jugador lista, edita y borra sus mazos y no puede tocar los de otros | M | MAZ, IDN | CAP06-F02-AC01, CAP06-F02-AC02, CAP06-F02-AC03, CAP06-F02-AC04 | 13 (s) |
| [v0.1/15](15-mazo-seleccionado.md) | El jugador elige su mazo seleccionado y el menú lo muestra | S | MAZ, IDN, PLT | CAP06-F03-AC01, CAP06-F03-AC02 | 14 (s) |
| [v0.1/16](16-partida-ia-en-app.md) | El combate del prototipo se juega dentro de la app con un motor determinista | L | CMB, PLT | CAP08-F01-AC04, CAP08-F01-AC06, CAP08-F01-AC07 | 03 (s), 02 (s) |
| [v0.1/17](17-partida-con-mazo-propio.md) | «Jugar» arranca la partida con el mazo seleccionado del jugador | M | CMB, MAZ, PLT | CAP08-F01-AC01, CAP08-F01-AC02, CAP08-F01-AC03 | 15 (s), 16 (s) |
| [v0.1/18](18-cartas-de-partida-desde-bd.md) | La partida usa los datos de cartas del catálogo y nunca una copia en el cliente | L | CMB, CAT, ADM | CAP08-F01-AC05 | 16 (s), 07 (i) |
| [v0.1/19](19-historial-partidas.md) | Las partidas terminadas quedan registradas y el menú muestra victorias y derrotas | M | CMB, IDN, PLT | CAP08-F02-AC01, CAP08-F02-AC02 | 17 (s) |
| [v0.1/20](20-solicitud-de-amistad.md) | El jugador envía una solicitud de amistad por nick y el destinatario la ve en sus notificaciones | L | SOC, MSG, IDN, PLT | CAP09-F01-AC01, CAP09-F01-AC02, CAP10-F01-AC01, CAP10-F01-AC02 | 04 (s), 02 (s) |
| [v0.1/21](21-responder-solicitud.md) | El destinatario acepta o rechaza la solicitud y los amigos aparecen en la lista | M | SOC, MSG | CAP09-F01-AC03, CAP09-F01-AC04, CAP09-F02-AC01 | 20 (s) |
| [v0.1/22](22-eliminar-amigo.md) | El jugador elimina a un amigo y la amistad desaparece para los dos | S | SOC | CAP09-F02-AC02 | 21 (s) |
| [v0.1/23](23-gestionar-notificaciones.md) | El jugador borra notificaciones y el contador se actualiza sin recargar | M | MSG, PLT | CAP10-F01-AC03, CAP10-F01-AC04 | 20 (s) |
| [v0.1/24](24-mensajes-directos.md) | Dos amigos se envían mensajes privados con notificación | M | MSG, SOC, IDN | CAP10-F02-AC01, CAP10-F02-AC02, CAP10-F02-AC03 | 21 (s) |
| [v0.1/25](25-migrar-laravel-y-php.md) | La base pasa a la última versión mayor estable de Laravel y a PHP 8.5 sin cambiar comportamiento | L | PLT | — | 00 (s) |

## Orden y paralelismo

```
00 CI ─ 25 migrar Laravel/PHP ─┐
       01 tracer catálogo ─┬─ 02 menú ─┬─ 04 nick ─┬─ 08 colección+kit ─┬─ 13 crear mazo ─ 14 gestionar ─ 15 seleccionado ─┐
                           │           │           │                   └─ 11 abrir sobre ─ 12 revelado                     │
                           │           │           ├─ 09 monedas ─ 10 escaparate ─┘                                        │
                           │           │           └─ 20 solicitud amistad ─┬─ 21 responder ─┬─ 22 eliminar amigo           │
                           │           │                                     │                └─ 24 mensajes                 │
                           │           │                                     └─ 23 gestionar notificaciones                  │
                           │           └─ 05 rol admin ─ 06 crear carta ─ 07 editar carta                                   │
                           └─ 03 catálogo completo ─ 16 partida en la app ─┬─ 17 partida con mazo propio ◄──────────────────┘
                                                                            │      └─ 19 historial
                                                                            └─ 18 cartas desde la BD
```

Tras 02, se pueden llevar en paralelo tres líneas que no comparten tablas:
- **economía:** 04, 08, 09, 10, 11 y 13;
- **administración:** 05, 06 y 07;
- **combate:** 03 y 16.

La línea social (20 a 24) arranca en cuanto 04 esté fusionada.

**Puntos de choque entre líneas paralelas:**
- `resources/js/Pages/Menu.vue`: cada unidad añade solo su entrada a la lista de accesos.
- `routes/web.php`.
- `database/migrations/`: nombres de migración con fecha; nunca se edita una migración ya fusionada.
- `app/Models/User.php`.

## Revisión
- El revisor A revisa siempre.
- El revisor B revisa además las unidades 04, 05, 06, 09, 11, 13, 14, 20, 23 y 24, porque tocan autenticación, monedas, subida de archivos, entradas del jugador o autorización por dueño.

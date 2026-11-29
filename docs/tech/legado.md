# Legado: qué había en V1, V2 y V3

Inventario de las tres versiones del proyecto, hecho el 2026-11-29. Sirve para saber de dónde sale cada capacidad del PRD y qué errores no hay que repetir. **No se copia código de V1 ni de V2:** se reimplementa sobre V3 según el PRD.

## Resumen

| Versión | Repositorio | Stack | Estado |
|---|---|---|---|
| V1 | `jfarellcabrera0/Stramers_Frontend` y `jfarellcabrera0/Stramers_Backend` | Angular 13 + Phaser 3. El backend está vacío (solo README), pero los datos de cartas venían de MongoDB. | Esqueleto: una escena Phaser de ejemplo y un componente vacío. |
| V2 | `Jorextror/Stramers` (50 commits, nov 2022 – abr 2023) | Laravel 9 + Blade + Bootstrap + jQuery, laravel-websockets e intervention/image | La más completa. Se recupera de aquí. |
| V3 | `jfarellcabrera0/stramers` (esta) | Laravel 11 + Jetstream 5 + Inertia + Vue 3 + Tailwind, PHP 8.2 y SQLite (en v0.1/25 pasa a Laravel 13 y PHP 8.3+) | Base limpia: autenticación, perfil y tests de Jetstream. Es la base de v0.1 (ADR-0001). |
| Prototipo | Este repo, `prototipo/` | HTML y JavaScript en un único fichero | Combate jugable contra la IA, 52 cartas, simulación de equilibrio y versión para móvil (v0.10). |

## V1: qué se aprovecha
- **Datos de cartas:** `prototipo/cartas-originales-v1.json`, exportado de MongoDB (52 cartas en JSON por líneas). Sus campos se traducen así:
  - `category` es la rareza: Comun, Raro, Epica y Legend;
  - `type` es Esbirro, Hechizo o Construccion;
  - `coste`, `dmg`, `vida`, `text` e `img` se usan tal cual.

  El prototipo ya convirtió estos datos a los términos del glosario y les aplicó el equilibrio.
- **Nada más.** La escena Phaser es la de ejemplo de phaser.io.

## V2: funcionalidades y dónde estaban

| Funcionalidad | Ficheros de V2 | Capacidad en v0.1 |
|---|---|---|
| Registro e inicio de sesión (laravel/ui), nick único y `superadmin` | `Auth/*Controller`, migraciones `user_nick` y `modificacion_usuario` | CAP01 |
| Menú: elegir mazo, «Battle», amigos, notificaciones, ajustes y cerrar sesión | `views/home.blade.php`, `HomeController` | CAP07 |
| Crear y editar cartas (solo superadmin), con la imagen redimensionada a 274×364 | `CartaController`, `Custom/Carta/Carta.php`, `Models/Card.php`, `views/carta`, `views/updateCarta` | CAP03 |
| Tienda con 3 sobres (normal, supersobre, megasobre) de 5 cartas | `TiendaController`, `Carta::genera_sobre`, `Components/sobres.blade.php` | CAP05 |
| Repetidas convertidas en dinero: comun 300, pocoComun 400, epica 1000 y legendaria 2000 | `User::AddCard` | CAP05-F02-AC03 |
| Colección: una copia por carta | `card_user` | CAP04 |
| Mazos de 20 cartas distintas de la colección | `MazoController`, `Deck::create`, `public/js/crear-mazo.js` | CAP06 |
| Mazo seleccionado | `decks.selected` (sin interfaz completa) | CAP06-F03 |
| Amigos: solicitud por nick con notificación y alta bidireccional | `MensajeController`, `UserNotification`, `user_user` | CAP09 |
| Mensajes entre jugadores con notificación | `messages`, `MessageSent` | CAP10-F02 |
| Notificaciones: listar, contar no leídas y borrar | tabla `notifications`, `getNotifications`, `removeNotification` | CAP10-F01 |
| Partida online | `SocketHandler` vacío, `PrePartidaController` vacío | Fuera de alcance (`LATER.md`) |
| `usos` en cartas y mazos | columnas sin uso | No se recupera |

## Errores de V2 que no hay que repetir
Cada uno queda cubierto por un AC concreto:

1. **`User::AddCard` acepta del cliente el nick del destinatario y la lista de cartas.** Cualquier jugador podía darse cartas a sí mismo o dárselas a otro. Cubierto por CAP05-F02-AC06.
2. **Los sobres no cobraban nada.** Cubierto por CAP05-F02-AC01.
3. **La compra no era atómica** (dos peticiones separadas). Cubierto por CAP05-F02-AC04 y AC05.
4. **`genera_sobre` encadenaba `orWhere` sin agrupar**, de modo que el filtro `obtainable` solo se aplicaba a la primera rareza. Cubierto por CAP05-F02-AC02.
5. **La rareza `' pocoComun'` llevaba un espacio delante y nunca daba dinero.** Cubierto por CAP05-F02-AC03 y por el glosario (rara).
6. **`category` se usaba para la rareza y `type` para la categoría.** El glosario fija `category` y `rarity`.
7. **La edición de cartas no comprobaba que el nombre fuera único.** Cubierto por CAP03-F02-AC02.
8. **`Deck::create` aceptaba el `user_id` del cliente** y no comprobaba que el jugador poseyera las cartas. Cubierto por CAP06-F01-AC03.
9. **`addFriend` creaba la amistad sin aceptación.** Cubierto por CAP09-F01-AC03.
10. **Las tablas pivote no tenían claves foráneas ni índices únicos.** Ver `docs/tech/arquitectura.md`.

## V3: qué hay ya
- **Jetstream con Inertia:** registro, inicio de sesión, recuperación de contraseña, perfil, cambio de contraseña, verificación en dos pasos, sesiones y borrado de cuenta.
- **Tests de esas funciones** en `tests/Feature`, con PHPUnit.
- **Rutas:** `/` (Welcome) y `/dashboard`. No hay nada específico del juego.
- **`.env.example`:** SQLite, `QUEUE_CONNECTION=database` y `BROADCAST_CONNECTION=log`.

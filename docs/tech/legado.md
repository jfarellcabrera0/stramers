# Legado: qué había en V1, V2 y V3

Inventario de las tres versiones del proyecto, hecho el 2026-11-29. Sirve para saber de dónde sale cada capacidad del PRD y qué errores no hay que repetir. **No se copia código de V1 ni de V2:** se reimplementa sobre V3 según el PRD.

## Resumen

| Versión | Repositorio | Stack | Estado |
|---|---|---|---|
| V1 | `jfarellcabrera0/Stramers_Frontend` y `jfarellcabrera0/Stramers_Backend` | Angular 13 + Phaser 3. El backend está vacío (solo README), pero los datos de cartas venían de MongoDB. | Esqueleto: una escena Phaser de ejemplo y un componente vacío. |
| V2 | `Jorextror/Stramers` (50 commits, nov 2022 – abr 2023) | Laravel 9 + Blade + Bootstrap + jQuery, laravel-websockets e intervention/image | La más completa. Se recupera de aquí. |
| V3 | `jfarellcabrera0/stramers` (esta) | Laravel 11 + Jetstream 5 + Inertia + Vue 3 + Tailwind, PHP 8.2 y SQLite (en v0.1/25 pasa a Laravel 13 y PHP 8.3+) | Base limpia: autenticación, perfil y tests de Jetstream. Es la base de v0.1 (ADR-0001). |
| V3 (ramas 2025) | `jfarellcabrera0/stramers`, ramas `joel` y `jordi` (ene – ago 2025, sin fusionar) | Laravel 11 + Jetstream + Inertia + Vue, más Phaser y canales de presencia | Rediseño de V2 a medio hacer, con ideas nuevas (ver más abajo). No se fusiona. |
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

## V3: ramas `joel` y `jordi` (2025)
Inventario añadido el 2026-11-29. Son dos ramas de `main` anteriores a v0.1, con unos 50 commits cada una, de Joel, Jordi, Jorextror y Terminator-True:
- `jordi` comparte casi toda la historia de `joel`, pero añade un `routes/web.php` con muchas rutas de funciones aún sin implementar (mayo de 2025).
- `joel` es la más avanzada (agosto de 2025).

Ninguna de las dos se fusiona: v0.1 ya cubre lo básico con otro diseño, y su código repite varios errores de V2. Sirven como **lista de ideas de producto**.

### Qué tenían y cómo queda respecto a v0.1

| Idea | Dónde estaba | Estado | En v0.1 |
|---|---|---|---|
| Crear, editar y borrar mazos, con filtros y contador | `DeckController`, `Pages/Deck/*` (joel) | Funcional | Cubierto (CAP06) |
| Tienda con sobres configurables en base de datos (`sobres`: coste, rareza y número de cartas) | `Sobre`, `SobreController` | Funcional | Cubierto con otra forma: los sobres viven en la configuración (CAP05, ADR-0004) |
| **Ruleta:** pagas 50 monedas, eliges rareza y te sale una carta que aún no tengas repetida | `ShopController::get_ruleta_card` | Funcional | No |
| **Escaparate rotativo:** 3 cartas sueltas al azar a la venta | `ShopController::randomShopCards` | Funcional | No |
| **Hasta 2 copias por carta** (`card_user.quantity`, `card_deck.quantity`) | migraciones | Esquema | No (`LATER.md`: varias copias) |
| **Logros** con icono y puntos (`achievements`, `user_achievement`) | migraciones y perfil | Solo esquema | No |
| **Fondos de perfil** comprables (`backgrounds`, `background_user`) y avatar | migraciones, `SettingsController` | Solo esquema | No |
| **Nivel y experiencia** (`users.level`, `experience_points`) | migración de `users` | Solo esquema | No |
| **Perfil público** de un jugador (mazos, cartas y logros) | `UserController::show`, `/player/{id}` | Parcial | No |
| **Emparejamiento entre jugadores** con canales de presencia (`match_making`, `game.{id}`) y tablas `games`, `game_user` y `game_logs` | `PrePartidaController`, `Events/*`, `Game/index.js` (Phaser) | Al 50 % | No (`LATER.md`: partidas entre jugadores) |
| **Estado en línea** (conectado, jugando) y panel de administración con esos recuentos | `users.is_online`, `AdminController` | Parcial | No |
| **Baneos** con motivo y caducidad | migración de `users` | Solo esquema | No |
| Historial de compras (`store_transactions`) | migración | Solo esquema | Equivale a los movimientos de monedas (ADR-0004) |
| Ranking, rendirse, historial y estadísticas de partidas, compartir e importar mazos, preferencias, idioma, tema, FAQ, ayuda y reportes | `routes/web.php` de `jordi` | Solo rutas o controladores vacíos | Historial cubierto (CAP08-F02). El resto, no. |
| Bienvenida y menú con animaciones, y el layout `MainLayout` | `Pages/Welcome.vue`, `Pages/Menu.vue` | Funcional | Sustituido por el estilo retro del prototipo |

### Errores que repiten de V2
- **La ruleta descuenta monedas antes de validar la rareza** y sin transacción: si falla la validación o no hay carta, se pierden 50 monedas. Además, el código mezcla `money` y `coins`.
- **El emparejamiento recibe el `nick` del cliente:** cualquiera puede meter en cola a otro jugador.
- **El perfil público expone el modelo `User` completo** (email, estado de baneo…) a cualquier jugador.

Si alguna de estas ideas entra en v0.2, se especifica de nuevo en el PRD y se implementa sobre los servicios de v0.1 (`Wallet`, `PackOpener` y las políticas), no copiando estas ramas.


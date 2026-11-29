# Glosario

Términos canónicos de Stramers:
- La columna **Código** indica el identificador inglés que se usa en modelos, tablas, rutas y variables.
- La interfaz y la documentación usan el término en español.
- Los **sinónimos prohibidos** no aparecen en ninguna parte nueva: ni en la documentación, ni en la interfaz, ni en el código.

| Término | Código | Definición | Sinónimos prohibidos |
|---|---|---|---|
| Jugador | `User` / `player` | Persona con cuenta que juega. | usuario (en la interfaz), cliente |
| Nick | `nick` | Nombre público y único del jugador; se usa para buscar amigos. | alias, apodo, username |
| Administrador | `is_admin` | Jugador con permiso para crear y editar cartas. | superadmin, sa, admin (en la interfaz) |
| Carta | `Card` | Definición de una carta del juego (nombre, coste, estadísticas, texto). | cromo |
| Slug de carta | `slug` | Identificador estable de una carta, en minúsculas y sin espacios (p. ej. `grefg`). Lo usan el motor de combate y la siembra. | código de carta |
| Catálogo | `catalog` | Conjunto de todas las cartas del juego. | base de cartas, cartas totales |
| Categoría | `category` | Tipo de carta: `streamer`, `youtuber`, `meme` o `construccion`. | type, tipo (para esto), esbirro, hechizo |
| Rareza | `rarity` | `comun`, `rara`, `epica` o `legendaria`. | category (para esto), pocoComun, legend, nivel |
| Creador | `creator` | Carta de categoría streamer o youtuber: se queda en la mesa y ataca. | esbirro, minion, unidad (en la interfaz) |
| Meme | `meme` | Carta de efecto instantáneo que se descarta al usarse. | hechizo, spell |
| Construcción | `construccion` | Carta que se queda en la mesa, no ataca y tiene un efecto cada turno. | edificio, lugar (como categoría) |
| Invocación | `is_token` | Carta que solo aparece por el efecto de otra (IlloJuan, Golem NFT, Roedor, Espectador). No se obtiene en sobres ni va en mazos. | token (en la interfaz), summon |
| Obtenible | `obtainable` | Indica si la carta puede salir en sobres. | obtenible (como clave de datos), disponible |
| Colección | `collection` (`card_user`) | Cartas que posee un jugador. Como máximo una copia de cada carta. | inventario, cartas del usuario |
| Kit inicial | `StarterKit` | Cartas (y, según OQ-003, un mazo) que recibe un jugador al registrarse para poder jugar desde el principio. | pack de bienvenida, starter |
| Repetida | `duplicate` | Carta de un sobre que el jugador ya posee o que sale dos veces en el mismo sobre; se convierte en monedas. | duplicado (en la interfaz), sobrante |
| Monedas | `coins` | Moneda de la cuenta del jugador. Sirve para comprar sobres. Nombre pendiente de confirmar en OQ-001. | money, dinero, oro, cripto, ethereum |
| Movimiento de monedas | `CoinTransaction` | Registro de cada cambio de saldo: motivo, cantidad y saldo resultante. | log de dinero |
| Tienda | `shop` | Pantalla donde se compran sobres. | market, store (en la interfaz) |
| Sobre | `Pack` | Producto de la tienda que da 5 cartas. Tipos: Normal, Súper y Mega. | booster, caja, loot box |
| Mazo | `Deck` | 20 cartas distintas de la colección de un jugador, con nombre. | baraja, deck (en la interfaz) |
| Mazo seleccionado | `selected_deck_id` | El único mazo con el que el jugador entra en partida. | mazo activo, mazo principal |
| Menú principal | `menu` | Pantalla tras iniciar sesión, con accesos a todas las funciones. | home, dashboard, lobby |
| Partida | `Match` | Combate entre dos canales, de principio a fin. | duelo, batalla (como término técnico), game |
| Canal | `channel` | Cada bando de una partida: «Tu canal» y «El rival». | héroe, jugador (dentro del combate) |
| IA | `ai` | Rival controlado por el juego. | bot, CPU |
| Bits | `bits` | Recurso que se gasta para jugar cartas: crece 1 por turno hasta 10 y se recarga cada turno. | hype, maná, energía, ethereum, cripto |
| Viewers | `viewers` | Vida de un canal: 20 al empezar; quien llega a 0 pierde. | vida (para un canal), HP, salud |
| Vida | `hp` | Resistencia de un creador o una construcción en la mesa. | viewers (para una carta), defensa |
| Daño | `atk` | Daño que hace un creador al atacar. | ataque (como estadística), dmg (en la interfaz) |
| Mesa | `board` | Zona de cada canal con hasta 5 creadores o construcciones. | tablero, campo |
| Mano | `hand` | Cartas robadas y aún no jugadas. | — |
| Remontada | `comeback` | Bit extra que dona el chat al canal que va 5 o más viewers por detrás. | ayuda, handicap |
| Chat del directo | `stream_chat` | Chat simulado que reacciona a la partida. No es mensajería entre jugadores. | chat (a secas, en código) |
| Motor de combate | `engine` | Módulo puro que aplica las reglas de la partida. | lógica del juego, game manager |
| Semilla | `seed` | Número que fija el azar de una partida para reproducirla. | random id |
| Amigo | `friend` | Jugador con quien hay una amistad aceptada por ambos. | contacto, seguidor |
| Solicitud de amistad | `FriendRequest` | Petición pendiente de amistad, que se acepta o se rechaza. | invitación |
| Mensaje | `Message` | Texto privado entre dos amigos. | chat, DM (en la interfaz), whisper |
| Notificación | `Notification` | Aviso dentro del juego (solicitud de amistad, mensaje nuevo). | alerta (en código), noti |

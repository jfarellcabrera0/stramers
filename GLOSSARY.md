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
| Categoría | `category` | Tipo de carta: `streamer`, `youtuber`, `meme` o `lugar`. | type, tipo (para esto), esbirro, hechizo |
| Rareza | `rarity` | `comun`, `rara`, `epica` o `legendaria`. | category (para esto), pocoComun, legend, nivel |
| Creador | `creator` | Carta de categoría streamer o youtuber: se queda en la mesa y ataca. | esbirro, minion, unidad (en la interfaz) |
| Meme | `meme` | Carta de efecto instantáneo que se descarta al usarse. | hechizo, spell |
| Lugar | `lugar` | Categoría de carta de los sitios (Andorra y los escenarios de v0.5). Con el experimento apagado, Andorra se juega en la mesa, no ataca y tiene un efecto cada turno; con el experimento encendido, los lugares son escenarios. Sustituye a «Construcción» (CAP19-F02-AC01). | construcción, edificio |
| Escenario | `stage` | Zona única y compartida de la partida (v0.5, experimento) donde está el lugar en juego. Su dueño es quien lo jugó; se echa jugando otro. | ubicación, terreno, campo |
| Echar un escenario | `replace stage` | Jugar un escenario cuando ya hay otro: el anterior se descarta. | pisar (en la interfaz), destruir (para esto) |
| Invocación | `is_token` | Carta que solo aparece por el efecto de otra (IlloJuan, Golem NFT, Roedor, Espectador). No se obtiene en sobres ni va en mazos. | token (en la interfaz), summon |
| Obtenible | `obtainable` | Indica si la carta puede salir en sobres. | obtenible (como clave de datos), disponible |
| Colección | `collection` (`card_user`) | Cartas que posee un jugador. Hasta 2 copias de cada carta, 1 si es legendaria (`stramers.max_copies`). | inventario, cartas del usuario |
| Copia | `copy` (`copies`) | Cada ejemplar de una carta en una colección o en un mazo. | duplicado (salvo la que da monedas) |
| Kit inicial | `StarterKit` | Cartas (y, según OQ-003, un mazo) que recibe un jugador al registrarse para poder jugar desde el principio. | pack de bienvenida, starter |
| Repetida | `duplicate` | Carta de un sobre que el jugador ya posee o que sale dos veces en el mismo sobre; se convierte en monedas. | duplicado (en la interfaz), sobrante |
| Monedas | `coins` | Moneda de la cuenta del jugador. Sirve para comprar sobres. Nombre pendiente de confirmar en OQ-001. | money, dinero, oro, cripto, ethereum |
| Movimiento de monedas | `CoinTransaction` | Registro de cada cambio de saldo: motivo, cantidad y saldo resultante. | log de dinero |
| Tienda | `shop` | Pantalla donde se compran sobres. | market, store (en la interfaz) |
| Sobre | `Pack` | Producto de la tienda que da 5 cartas. Tipos: Normal, Súper y Mega. | booster, caja, loot box |
| Sobre sin abrir | `unopened pack` | Sobre regalado que se guarda en el inventario del jugador y se abre cuando quiere, sin coste. Se consigue como regalo o al ganar una partida válida (GAP-095). | sobre guardado, booster |
| Mazo | `Deck` | 20 cartas de la colección de un jugador, con nombre; una carta puede repetirse hasta su máximo de copias. | baraja, deck (en la interfaz) |
| Mazo seleccionado | `selected_deck_id` | El único mazo con el que el jugador entra en partida. | mazo activo, mazo principal |
| Menú principal | `menu` | Nombre en la spec de la pantalla tras iniciar sesión. Desde v0.4, en la interfaz se llama «Inicio» (OQ-031); los ACs antiguos que dicen «menú principal» se refieren a ella. | dashboard, lobby |
| Partida | `Match` | Combate entre dos canales, de principio a fin. | duelo, batalla (como término técnico), game |
| Canal | `channel` | Cada bando de una partida: «Tu canal» y «El rival». | héroe, jugador (dentro del combate) |
| IA | `ai` | Rival controlado por el juego. | bot, CPU |
| Bits | `bits` | Recurso que se gasta para jugar cartas: crece 1 por turno hasta 10 y se recarga cada turno. | hype, maná, energía, ethereum, cripto |
| Viewers | `viewers` | Vida de un canal: 20 al empezar; quien llega a 0 pierde. | vida (para un canal), HP, salud |
| Vida | `hp` | Resistencia de un creador o una construcción en la mesa. | viewers (para una carta), defensa |
| Daño | `atk` | Daño que hace un creador al atacar. | ataque (como estadística), dmg (en la interfaz) |
| Mesa | `board` | Zona de cada canal con hasta 5 creadores o lugares (estos, solo con el experimento de escenarios apagado). | tablero, campo |
| Mano | `hand` | Cartas robadas y aún no jugadas. | — |
| Remontada | `comeback` | Bit extra que dona el chat al canal que va 5 o más viewers por detrás. | ayuda, handicap |
| Chat del directo | `stream_chat` | Chat simulado que reacciona a la partida. No es mensajería entre jugadores. Desde v0.6/64 no se muestra en la partida (GAP-098); la remontada sigue. | chat (a secas, en código) |
| Motor de combate | `engine` | Módulo puro que aplica las reglas de la partida. | lógica del juego, game manager |
| Semilla | `seed` | Número que fija el azar de una partida para reproducirla. | random id |
| Partida válida | `MatchStatus::Finished` | Partida que el servidor ha llevado hasta el final (ADR-0006). Solo estas cuentan en las victorias y derrotas y dan recompensas. | partida verificada, legit |
| Estado visible | `view` | Lo que el servidor deja ver al jugador de una partida: su mano, las dos mesas, los contadores de cada canal y el turno. Nunca la semilla, el orden de los mazos ni la mano de la IA. | estado (a secas, en la API), snapshot |
| Acción | `action` | Intención del jugador (jugar una carta, atacar o pasar el turno), con su número de secuencia, que el servidor aplica si es legal. | jugada (en código), movimiento |
| Dificultad | `difficulty` (`easy`, `normal`, `hard`) | Nivel de juego de la IA: Fácil, Normal o Difícil. Solo cambia sus decisiones. | modo, nivel (para esto) |
| Recompensa | `reward` | Monedas que da una victoria válida, una subida de nivel o un logro. | premio, botín |
| Experiencia | `xp` | Puntos que da cada partida válida y que suben el nivel. | puntos, exp |
| Nivel | `level` | Escalón de progreso del jugador, calculado a partir de su experiencia. | rango, tier |
| Logro | `Achievement` | Reto con condición y recompensa que se desbloquea una sola vez. | trofeo, medalla, insignia |
| Perfil público | `profile` | Página de un jugador visible para otros, sin datos privados. | ficha, página de usuario |
| Informe de equilibrio | `balance report` | Simulación reproducible que mide la tasa de victorias de quien empieza y de cada carta. | benchmark |
| Partida entre amigos | `MatchMode::Friend` | Partida entre dos jugadores que son amigos, por invitación. No da monedas, experiencia ni logros. | PvP (en la interfaz), duelo, JcJ (en la interfaz) |
| Invitación | `MatchInvitation` | Propuesta de partida entre amigos, que se acepta o se rechaza y caduca a los 2 minutos. | reto, desafío |
| Revancha | `rematch` | Invitación nueva al mismo amigo al terminar una partida entre amigos. | — |
| Tiempo de turno | `turnEndsAt` | Máximo de 75 s por turno en una partida entre amigos. Al agotarse, el servidor pasa el turno. | timer, reloj |
| Despliegue privado | `deploy` | El juego funcionando en el servidor de casa (k3s), accesible solo a personas autorizadas. | producción pública |
| Inicio | `menu` | Nombre en la interfaz (v0.4) del menú principal: resumen del jugador y tarjeta «Jugar». Mismo identificador y ruta que el menú principal (`/menu`, `Menu.vue`). | home (en la interfaz), dashboard, lobby |
| Barra inferior | `tab bar` | Barra fija de 5 pestañas (Inicio, Colección, Tienda, Amigos y Perfil); en escritorio, barra lateral en todas las pantallas salvo la partida y el tutorial. | menú hamburguesa, dock |
| Cuenta | `account` | Ajustes privados de la cuenta: email, contraseña, verificación en dos pasos y borrar la cuenta. No confundir con «Mi perfil», que es público. | perfil (para esto), ajustes de usuario |
| Tutorial | `tutorial` | Partida guiada de iniciación con mazos y azar fijos. No cuenta en el historial ni da recompensas, salvo el sobre de la primera vez. | onboarding (en la interfaz), guía |
| Amigo | `friend` | Jugador con quien hay una amistad aceptada por ambos. | contacto, seguidor |
| Solicitud de amistad | `FriendRequest` | Petición pendiente de amistad, que se acepta o se rechaza. | invitación |
| Código de amigo | `friend_code` | Identificador del jugador (`ST-` y 4 caracteres, único) con el que otro le envía una solicitud de amistad sin saber su nick. | friend ID, tag |
| Mensaje | `Message` | Texto privado entre dos amigos. | chat, DM (en la interfaz), whisper |
| Notificación | `Notification` | Aviso dentro del juego (solicitud de amistad, mensaje nuevo). | alerta (en código), noti |
| Misión | `mission` | Objetivo diario o semanal (jugar partidas, ganar, jugar streamers, jugar días distintos) que da monedas y/o un sobre al pulsar RECOGER, una vez por periodo. Las diarias se renuevan a medianoche y la semanal el lunes (Europe/Madrid). | tarea, reto (para esto), quest |
| Cosmético | `Cosmetic` | Reverso de carta, marco de perfil o avatar que se compra con monedas o se desbloquea por nivel. No da ventaja en partida. | skin, aspecto |

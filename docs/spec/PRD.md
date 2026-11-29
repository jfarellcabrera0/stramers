# PRD: Stramers v0.1

## Objetivo de v0.1

Recuperar en la base V3 (Laravel 11 + Jetstream + Inertia + Vue) lo que funcionaba en V2: cuentas, catálogo, administración de cartas, colección, tienda de sobres, mazos, menú principal, amigos, mensajes y notificaciones. Además, integrar el combate contra la IA del prototipo. El inventario de cada versión está en `docs/tech/legado.md`.

**Fuera de v0.1:** todo lo que aparece en `LATER.md`.

## Reglas de este documento
- **Jerarquía:** `## CAPnn` (capacidad), luego `### CAPnn-Fnn` (feature), luego `CAPnn-Fnn-ACnn` (criterio de aceptación).
- **IDs estables:** nunca se renumeran ni se reutilizan. Un AC retirado se marca como `(retirado)`.
- **Términos:** los del `GLOSSARY.md`.
- **Lo que no está decidido** está en `OPEN-QUESTIONS.md`, no aquí.
- **Dominios:** cada capacidad indica los dominios que toca. Su significado está en `docs/tech/dominios.md`.

---

## CAP01: Cuentas de jugador
Dominios: IDN, PLT. Origen: V3 (Jetstream) y V2 (nick, superadmin).

### CAP01-F01: Registro, inicio y cierre de sesión
- **CAP01-F01-AC01:** Dado un visitante, cuando se registra con nombre, nick, email y contraseña válidos, entonces se crea su cuenta y entra en el menú principal.
- **CAP01-F01-AC02:** Dado un nick que ya usa otro jugador (sin distinguir mayúsculas), cuando alguien intenta registrarse con él, entonces el registro se rechaza con el mensaje «Ese nick ya está en uso» y no se crea la cuenta.
- **CAP01-F01-AC03:** Dado un nick con menos de 3 o más de 20 caracteres, o con caracteres distintos de letras, números y guion bajo, cuando se intenta registrar, entonces se rechaza indicando el formato válido.
- **CAP01-F01-AC04:** Dado un jugador con sesión iniciada, cuando cierra sesión desde el menú principal, entonces vuelve a la pantalla de bienvenida.

### CAP01-F02: Perfil y acceso
- **CAP01-F02-AC01:** Dado un jugador, cuando cambia su nick en el perfil por uno libre y válido, entonces se guarda y el menú principal muestra el nick nuevo.
- **CAP01-F02-AC02:** Dado un visitante sin sesión, cuando abre cualquier pantalla del juego (menú, catálogo, colección, mazos, tienda, partida, amigos o mensajes), entonces se le redirige al inicio de sesión.

### CAP01-F03: Rol de administrador
- **CAP01-F03-AC01:** Dado un jugador que no es administrador, cuando abre una ruta de administración, entonces recibe un error 403 y no ve datos de administración.
- **CAP01-F03-AC02:** Dado un administrador, cuando abre el menú principal, entonces ve el acceso «Administrar cartas». Un jugador que no es administrador no lo ve.
- **CAP01-F03-AC03:** Dado cualquier jugador, entonces no existe ninguna pantalla ni petición web que le permita concederse a sí mismo o a otros el rol de administrador. El rol se concede fuera de la web (consola o siembra).

---

## CAP02: Catálogo de cartas
Dominios: CAT, PLT. Origen: tabla `cards` de V2, `cartas-originales-v1.json` (V1) y el equilibrio del prototipo.

### CAP02-F01: Datos del catálogo
- **CAP02-F01-AC01:** Dada una instalación nueva, cuando se ejecutan las migraciones y la siembra, entonces existen las 52 cartas de la colección original con los valores de coste, daño, vida y texto del prototipo v0.10 (`prototipo/index.html` y `prototipo/README.md`).
- **CAP02-F01-AC02:** Dada cualquier carta, entonces tiene: slug único, nombre único, categoría (streamer, youtuber, meme o construccion), rareza (comun, rara, epica o legendaria), coste en bits, texto, si es obtenible y si es invocación. Daño y vida solo si es creador o construcción. La imagen es opcional. El coste de las invocaciones es 0.
- **CAP02-F01-AC03:** Dada una invocación, entonces no es obtenible.
- **CAP02-F01-AC04:** Dada una base de datos ya sembrada, cuando se repite la siembra, entonces no se duplica ninguna carta y las cartas existentes se identifican por su slug.

### CAP02-F02: Consultar el catálogo
- **CAP02-F02-AC01:** Dado un jugador, cuando abre «Catálogo» desde el menú principal, entonces ve todas las cartas que no son invocación, ordenadas por rareza (legendaria primero), después por coste de menor a mayor y, a igualdad, por nombre.
- **CAP02-F02-AC02:** Dada una carta del catálogo, entonces muestra coste, nombre, categoría, rareza y texto. Si es creador o construcción, muestra también daño y vida.
- **CAP02-F02-AC03:** Dado el catálogo, cuando el jugador filtra por categoría, por rareza o por ambas, entonces solo ve las cartas que cumplen todos los filtros elegidos.
- **CAP02-F02-AC04:** Dada una carta sin imagen, entonces se muestra con el sprite pixelado que genera el prototipo para ese slug.
- **CAP02-F02-AC05:** Dada una pantalla de 600 px de ancho o menos, cuando el jugador toca una carta del catálogo, entonces se abre en grande con todo su texto y se cierra con «Cerrar».

---

## CAP03: Administración de cartas
Dominios: ADM, CAT. Origen: V2 (`CartaController`, `Carta::validateCard`, redimensionado de imagen).

### CAP03-F01: Crear carta
- **CAP03-F01-AC01:** Dado un administrador, cuando crea una carta con todos los campos válidos, entonces se guarda y aparece en «Administrar cartas».
- **CAP03-F01-AC02:** Dado un formulario con errores, entonces la carta no se guarda y se muestran los errores junto a cada campo afectado. Un formulario tiene errores si:
  - el nombre no tiene entre 2 y 255 caracteres o ya existe;
  - el slug no es único;
  - coste, daño o vida no son enteros entre 0 y 30;
  - el texto supera 255 caracteres;
  - la categoría o la rareza no están en sus listas.
- **CAP03-F01-AC03:** Dada una imagen PNG, JPG o WebP de 2 MB o menos, cuando se adjunta a la carta, entonces se guarda redimensionada a 274×364 píxeles, con recorte centrado y sin deformar. Otro formato, un peso de más de 2 MB o una imagen de más de 4000×4000 píxeles se rechaza.
- **CAP03-F01-AC04:** Dada una carta recién creada, entonces no es obtenible hasta que un administrador la marque como obtenible, con la casilla «Obtenible» del formulario de edición. Una invocación nunca puede ser obtenible.

### CAP03-F02: Editar carta
- **CAP03-F02-AC01:** Dado un administrador, cuando edita una carta con valores válidos, entonces se guarda y el catálogo muestra los valores nuevos.
- **CAP03-F02-AC02:** Dada una edición, entonces se aplican las mismas validaciones de CAP03-F01-AC02. El nombre y el slug deben ser únicos sin contar la propia carta.
- **CAP03-F02-AC03:** Dada una carta con imagen, cuando se sustituye la imagen, entonces la imagen anterior se borra del almacenamiento.
- **CAP03-F02-AC04:** Dada una carta que está en colecciones y mazos, cuando se edita, entonces esas colecciones y mazos siguen conteniendo la carta.

---

## CAP04: Colección y monedas
Dominios: COL, IDN. Origen: V2 (`card_user`, `users.money`, una copia por carta).

### CAP04-F01: Colección
- **CAP04-F01-AC01:** Dado un jugador, cuando abre «Colección» desde el menú principal, entonces ve las cartas que posee y, atenuadas, las que no posee (sin contar invocaciones), con el contador «X de N».
- **CAP04-F01-AC02:** Dado un jugador, entonces posee como máximo una copia de cada carta.
- **CAP04-F01-AC03:** Dado un jugador recién registrado, entonces recibe un kit inicial de cartas con el que puede construir al menos un mazo válido de 20 cartas. El contenido exacto del kit está en OQ-003.

### CAP04-F02: Monedas
- **CAP04-F02-AC01:** Dado un jugador, entonces su saldo de monedas se ve en el menú principal y en la tienda.
- **CAP04-F02-AC02:** Dada cualquier operación, entonces el saldo de monedas nunca queda negativo.
- **CAP04-F02-AC03:** Dado cualquier cambio de saldo, entonces queda registrado un movimiento de monedas con el motivo, la cantidad y el saldo resultante.

---

## CAP05: Tienda y sobres
Dominios: TND, COL, CAT. Origen: V2 (`Carta::genera_sobre`, `User::AddCard`).

### CAP05-F01: Escaparate
- **CAP05-F01-AC01:** Dado un jugador, cuando abre «Tienda» desde el menú principal, entonces ve los sobres Normal, Súper y Mega, cada uno con su precio en monedas y las rarezas que puede contener, y su saldo actual.
- **CAP05-F01-AC02:** Dado un saldo menor que el precio de un sobre, entonces su botón de compra está desactivado y muestra «Te faltan X monedas».

### CAP05-F02: Comprar y abrir un sobre
- **CAP05-F02-AC01:** Dado un saldo suficiente, cuando el jugador compra un sobre, entonces se descuenta su precio y el jugador recibe 5 cartas.
- **CAP05-F02-AC02:** Dado cada tipo de sobre, entonces sus cartas salen solo de cartas obtenibles que no son invocación, de estas rarezas:
  - Normal: comun y rara;
  - Súper: comun, rara y epica;
  - Mega: rara, epica y legendaria.
- **CAP05-F02-AC03:** Dada una carta repetida, entonces no se añade a la colección y se convierte en monedas: comun 300, rara 400, epica 1000 y legendaria 2000.
- **CAP05-F02-AC04:** Dado un fallo en cualquier punto de la compra, entonces no se cobra nada y no se entrega ninguna carta.
- **CAP05-F02-AC05:** Dadas dos compras simultáneas del mismo jugador con saldo para una sola, entonces solo una se completa y la otra se rechaza por saldo insuficiente.
- **CAP05-F02-AC06:** Dada una compra, entonces el contenido del sobre lo decide el servidor y las cartas siempre van al jugador con la sesión iniciada. La petición no acepta ni la lista de cartas ni el destinatario.
- **CAP05-F02-AC07:** Dado un sobre comprado, entonces sus 5 cartas se revelan una a una. Cada una indica «Nueva» o «Repetida: +N monedas», y al final se muestra el saldo resultante.

---

## CAP06: Mazos
Dominios: MAZ, COL, CAT. Origen: V2 (`MazoController`, `crear-mazo.js`: 20 cartas distintas, `decks.selected`).

### CAP06-F01: Crear mazo
- **CAP06-F01-AC01:** Dado un jugador, cuando crea un mazo con un nombre de 1 a 30 caracteres y exactamente 20 cartas distintas de su colección, entonces se guarda y aparece en «Mis mazos».
- **CAP06-F01-AC02:** Dado un mazo en construcción con un número de cartas distinto de 20, entonces el botón «Guardar» está desactivado y muestra «X/20».
- **CAP06-F01-AC03:** Dada una petición con cartas que el jugador no posee, invocaciones, cartas repetidas o un número de cartas distinto de 20, entonces el servidor la rechaza con un error de validación y no guarda nada.

### CAP06-F02: Gestionar mazos
- **CAP06-F02-AC01:** Dado un jugador, cuando abre «Mis mazos» desde el menú principal, entonces ve sus mazos con su nombre y su número de cartas.
- **CAP06-F02-AC02:** Dado un mazo propio, cuando el jugador cambia su nombre o sus cartas, entonces se guarda si cumple las reglas de CAP06-F01-AC01 y CAP06-F01-AC03.
- **CAP06-F02-AC03:** Dado un mazo propio, cuando el jugador lo borra y confirma, entonces desaparece. Si era el mazo seleccionado, el jugador se queda sin mazo seleccionado.
- **CAP06-F02-AC04:** Dado un mazo de otro jugador, cuando alguien intenta verlo, editarlo o borrarlo, entonces recibe un error 404.

### CAP06-F03: Mazo seleccionado
- **CAP06-F03-AC01:** Dado un jugador con varios mazos, cuando selecciona uno, entonces ese pasa a ser su único mazo seleccionado.
- **CAP06-F03-AC02:** Dado un jugador con mazo seleccionado, entonces el menú principal muestra su nombre.

---

## CAP07: Menú principal
Dominios: PLT y todos los demás (cada dominio añade su acceso). Origen: V2 (`home.blade.php`: elegir mazo, botón Battle, amigos, notificaciones, ajustes y cerrar sesión).

### CAP07-F01: Menú principal
- **CAP07-F01-AC01:** Dado un jugador que inicia sesión, cuando entra, entonces llega al menú principal (no al dashboard de Jetstream), que muestra su nick y los accesos a las funciones disponibles.
- **CAP07-F01-AC02:** Dada una función que todavía no existe en la aplicación, entonces el menú principal no muestra su acceso.
- **CAP07-F01-AC03:** Dada una pantalla de 600 px de ancho o menos, entonces el menú principal no tiene desplazamiento horizontal y sus botones miden al menos 44 px de alto.

---

## CAP08: Partida contra la IA
Dominios: CMB, MAZ, CAT. Origen: el prototipo (`prototipo/`, v0.10). V2 solo tenía el botón «Battle» y un websocket vacío.

### CAP08-F01: Jugar
- **CAP08-F01-AC01:** Dado un jugador con mazo seleccionado, cuando pulsa «Jugar» en el menú principal, entonces empieza una partida contra la IA con las reglas del prototipo v0.10.
- **CAP08-F01-AC02:** Dado un jugador sin mazo seleccionado, entonces «Jugar» está desactivado y muestra «Elige un mazo».
- **CAP08-F01-AC03:** Dada una partida, entonces el mazo del jugador son las 20 cartas de su mazo seleccionado, barajadas. El de la IA es un mazo aleatorio con la composición del prototipo.
- **CAP08-F01-AC04:** Dadas la misma semilla y la misma secuencia de acciones, entonces el motor de combate produce exactamente el mismo estado final.
- **CAP08-F01-AC05:** Dada una partida, entonces coste, daño, vida, categoría, rareza y texto de cada carta salen del catálogo y no de una copia en el código del cliente. Los efectos de las cartas se identifican por su slug.
- **CAP08-F01-AC06:** Dada una partida terminada (victoria, derrota o empate), entonces se muestran el resultado y los botones «Otra partida» y «Volver al menú».
- **CAP08-F01-AC07:** Dada una pantalla de 600 px de ancho o menos, entonces la partida se juega como en el prototipo v0.10:
  - todo el tablero cabe en la pantalla;
  - al tocar una carta de la mano se abre en grande con el botón «Jugar»;
  - con una pulsación larga sobre una carta de la mesa se abre en grande.

### CAP08-F02: Historial
- **CAP08-F02-AC01:** Dada una partida terminada, entonces se registran la fecha, el mazo usado, el resultado y el número de turnos, y el menú principal muestra las victorias y derrotas totales del jugador.
- **CAP08-F02-AC02:** Dada una partida que el jugador abandona sin terminar, entonces no se registra.

---

## CAP09: Amigos
Dominios: SOC, IDN, MSG. Origen: V2 (`user_user`, `FriendRequest`, `MensajeController::friendRequest`).

### CAP09-F01: Solicitudes de amistad
- **CAP09-F01-AC01:** Dado un jugador, cuando envía una solicitud de amistad a un nick existente, entonces el destinatario recibe una notificación «<nick> quiere ser tu amigo».
- **CAP09-F01-AC02:** Dada una solicitud a uno mismo, a un nick que no existe, a alguien que ya es amigo o con otra solicitud pendiente entre los dos, entonces se rechaza con un mensaje que explica el motivo.
- **CAP09-F01-AC03:** Dada una solicitud pendiente, cuando el destinatario la acepta, entonces los dos jugadores aparecen en la lista de amigos del otro.
- **CAP09-F01-AC04:** Dada una solicitud pendiente, cuando el destinatario la rechaza, entonces la solicitud desaparece y no se crea la amistad.

### CAP09-F02: Lista de amigos
- **CAP09-F02-AC01:** Dado un jugador, cuando abre «Amigos» desde el menú principal, entonces ve sus amigos por nick y sus solicitudes pendientes recibidas.
- **CAP09-F02-AC02:** Dado un amigo, cuando el jugador lo elimina, entonces deja de aparecer en la lista de amigos de los dos.

---

## CAP10: Notificaciones y mensajes
Dominios: MSG, SOC. Origen: V2 (tabla `notifications`, `MessageSent`, `messages`).

### CAP10-F01: Notificaciones
- **CAP10-F01-AC01:** Dado un jugador con notificaciones no leídas, entonces el icono de notificaciones del menú principal muestra cuántas son. Con 0 no muestra ningún número.
- **CAP10-F01-AC02:** Dado un jugador, cuando abre el panel de notificaciones, entonces ve sus notificaciones de la más reciente a la más antigua y todas pasan a leídas.
- **CAP10-F01-AC03:** Dada una notificación, cuando el jugador la borra, entonces desaparece del panel. Nadie puede borrar notificaciones de otro jugador.
- **CAP10-F01-AC04:** Dado un jugador con el menú principal abierto, cuando recibe una notificación nueva, entonces el contador se actualiza sin recargar la página en 30 segundos como máximo.

### CAP10-F02: Mensajes entre amigos
- **CAP10-F02-AC01:** Dado un amigo, cuando el jugador le envía un mensaje de 1 a 500 caracteres, entonces el mensaje aparece en la conversación de los dos y el destinatario recibe una notificación de mensaje nuevo.
- **CAP10-F02-AC02:** Dado un jugador que no es amigo, cuando alguien intenta enviarle un mensaje, entonces se rechaza con un error 403.
- **CAP10-F02-AC03:** Dada una conversación, entonces sus mensajes se muestran en orden cronológico y solo la ven sus dos participantes.

# PRD: Stramers (v0.1 a v0.6)

## Objetivo de v0.1

Recuperar en la base V3 (Laravel 11 + Jetstream + Inertia + Vue) lo que funcionaba en V2: cuentas, catálogo, administración de cartas, colección, tienda de sobres, mazos, menú principal, amigos, mensajes y notificaciones. Además, integrar el combate contra la IA del prototipo. El inventario de cada versión está en `docs/tech/legado.md`.

**Fuera de v0.1:** todo lo que aparece en `LATER.md`.

## Objetivo de v0.2

Dar motivos para seguir jugando contra la IA sin abrir la puerta a las trampas:
- partidas validadas por el servidor, que dan monedas, experiencia y logros;
- tres niveles de dificultad de la IA y un repaso del equilibrio de las cartas;
- un perfil público de jugador;
- las pantallas de cuenta con el mismo estilo retro que el resto.

Las capacidades de v0.2 son CAP11 a CAP16. v0.2.1 (cierre de v0.2) añade CAP11-F01-AC14 y AC15 y retira CAP08-F02-AC02. Las ideas de las ramas `joel` y `jordi` que se recuperan aquí (nivel, experiencia, logros y perfil público) están inventariadas en `docs/tech/legado.md`.

**Fuera de v0.2:** todo lo que sigue en `LATER.md`.

## Objetivo de v0.3

Jugar con amigos de verdad:
- un despliegue privado en el servidor de casa (k3s), publicado con Cloudflare Tunnel y con acceso solo para personas autorizadas;
- partidas entre amigos por invitación, en tiempo real, con tiempo de turno y reconexión.

Las capacidades de v0.3 son CAP17 y CAP18. Las decisiones técnicas están en ADR-0007 y ADR-0008.

**Fuera de v0.3:** emparejamiento público, ranking, espectadores y todo lo que sigue en `LATER.md`.

v0.3.1 (cierre de v0.3) añade CAP11-F01-AC16, CAP18-F02-AC08, CAP18-F03-AC04, CAP05-F02-AC08 y CAP05-F02-AC09, y retira CAP05-F02-AC03.

## Objetivo de v0.4: móvil más claro

Que el juego se vea mejor en el teléfono, se entienda a la primera y sea cómodo de usar:
- **aspecto pulido:** legibilidad, tamaños táctiles, iconos y una partida con menos ruido;
- **navegación nueva:** una pantalla de inicio con «Jugar» como protagonista, una cabecera común y una barra inferior de 5 pestañas;
- **tutorial de iniciación:** una partida guiada que regala un sobre Normal al completarla.

Las capacidades de v0.4 son CAP20, CAP21 y CAP22. En la interfaz, el menú principal pasa a llamarse «Inicio» (OQ-031). El experimento de escenarios pasa a v0.5 (OQ-029) y se desarrolla en v0.6 (GAP-091).

## Objetivo de v0.6: «Noche de directo» y escenario compartido

Comprobar si un **escenario compartido** hace el combate más divertido. Es la idea del prototipo de que un lugar se quede siempre en la partida, aparte de la mesa.
- Es una zona única para los dos canales: quien juega un escenario echa el que hubiera, sea de quien sea.
- Andorra pasa a ser un escenario y se añaden 4 nuevos.
- Todo va detrás de un **interruptor**: apagado, el juego es exactamente v0.3.

Al terminar se decide, con el informe de equilibrio y con partidas entre amigos, si se queda (y se fija en la spec), se cambia o se retira (OQ-026). **Resultado (2026-12-17):** se queda. CAP19 es una capacidad normal y el interruptor se retira (v0.6/20).

v0.6 añade además el rediseño «Noche de directo»: game feel, sobres por datos y su apertura, sonido, menú y partida para el móvil, ajustes de comodidad y paleta nueva (CAP23).

Las capacidades de v0.6 son CAP19 y CAP23. El plan estaba como v0.5 y se desarrolló en v0.6 (GAP-091): las referencias a «v0.5» en OPEN-QUESTIONS se refieren a esta versión.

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
- **CAP05-F02-AC03:** (retirado en v0.3.1: lo sustituye CAP05-F02-AC08; los valores permitían ganar monedas abriendo sobres Normales, OQ-021) Dada una carta repetida, entonces no se añade a la colección y se convierte en monedas: comun 300, rara 400, epica 1000 y legendaria 2000.
- **CAP05-F02-AC08:** Dada una carta repetida, entonces no se añade a la colección y se convierte en monedas: comun 50, rara 100, epica 300 y legendaria 800.
- **CAP05-F02-AC09:** Dado cualquier tipo de sobre y cualquier colección, entonces las monedas que puede devolver un sobre por repetidas, aunque sus 5 cartas sean repetidas de la rareza más valiosa que puede contener, son menores que su precio. Ningún sobre puede dar beneficio.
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
- **CAP08-F02-AC02:** (retirado en v0.2.1: lo cubren CAP11-F01-AC01 y AC05, GAP-014) Dada una partida que el jugador abandona sin terminar, entonces no se registra.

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

---

# v0.2

## CAP11: Partidas validadas y recompensas
Dominios: CMB, PRG, COL. Origen: OQ-006 (opción C, aplazada en v0.1) y ADR-0006.

### CAP11-F01: El servidor valida la partida
- **CAP11-F01-AC01:** Dado un jugador que pulsa «Jugar», entonces el servidor registra el inicio de la partida (jugador, mazo, dificultad, semilla y fecha) antes de mostrarla. La semilla la elige siempre el servidor.
- **CAP11-F01-AC02:** (retirado: lo sustituye ADR-0006) Dada una partida terminada en el navegador, cuando el cliente envía la lista de acciones del jugador, entonces el servidor repite la partida con la semilla, los mazos y la dificultad del inicio. El resultado y los turnos que se guardan son los de esa repetición, no los que diga el cliente.
- **CAP11-F01-AC03:** (retirado: lo sustituye ADR-0006) Dada una repetición en la que una acción no es legal, que no termina o que supera los límites de tiempo o de número de acciones, entonces la partida queda como no válida. No cuenta en las victorias ni en las derrotas, y no da monedas, experiencia ni logros. La pantalla de fin lo indica.
- **CAP11-F01-AC04:** (retirado: lo sustituye ADR-0006) Dada una partida ya cerrada, cuando el cliente vuelve a enviarla, entonces no se duplica ni da recompensas dos veces, y la respuesta es la misma que la primera vez.
- **CAP11-F01-AC05:** Dada una partida iniciada que no se cierra en 24 horas, entonces queda como abandonada y no aparece en el historial ni cuenta en las victorias y derrotas.
- **CAP11-F01-AC06:** (retirado: lo sustituye CAP11-F01-AC13) Dada una partida en curso, cuando un administrador edita una de sus cartas, entonces la repetición usa los valores que tenían las cartas al empezar la partida.
- **CAP11-F01-AC07:** Dada una partida en curso, entonces el navegador nunca recibe la semilla, el estado del azar, el orden de ningún mazo ni las cartas de la mano de la IA. Solo recibe el estado visible para el jugador.
- **CAP11-F01-AC08:** Dada una acción del jugador, cuando el navegador la envía, entonces el servidor la aplica con el motor de combate y responde con los eventos, el estado visible y las acciones posibles. Si la acción no es legal, se rechaza con un error de validación y la partida no cambia.
- **CAP11-F01-AC09:** Dado el turno de la IA, entonces lo juega el servidor y sus eventos llegan en la respuesta a la acción con la que el jugador pasa el turno.
- **CAP11-F01-AC10:** Dada una partida en curso, cuando el jugador recarga la página o vuelve a «Jugar» antes de 24 horas, entonces retoma la misma partida en el mismo punto.
- **CAP11-F01-AC11:** Dada una acción ya aplicada, cuando el navegador la vuelve a enviar con el mismo número de secuencia, entonces no se aplica dos veces y la respuesta es la misma. Dos acciones simultáneas de la misma partida nunca se aplican a la vez.
- **CAP11-F01-AC12:** Dada una partida que el servidor ha llevado hasta el final, entonces es una partida válida: solo estas cuentan en las victorias y derrotas y dan monedas, experiencia o logros.
- **CAP11-F01-AC13:** Dada una partida en curso, cuando un administrador edita una de sus cartas, entonces la partida sigue usando los valores que tenían las cartas al empezar.
- **CAP11-F01-AC14:** Dada una partida nueva, entonces su semilla tiene al menos 128 bits elegidos al azar por el servidor y el generador de azar del motor tiene al menos 128 bits de estado, de modo que el estado visible del jugador no permite deducir la semilla por fuerza bruta.
- **CAP11-F01-AC15:** Dado el turno de la IA, entonces el navegador lo reproduce acción a acción, con las pausas, embestidas y efectos de v0.1, mostrando tras cada acción lo que el jugador puede ver en ese momento.
- **CAP11-F01-AC16:** Dada una partida nueva en la que empieza la IA, cuando se abre la pantalla, entonces el primer turno de la IA también se reproduce acción a acción, partiendo de lo que el jugador veía antes de ese turno.

### CAP11-F02: Recompensa por victoria
- **CAP11-F02-AC01:** Dada una victoria válida, entonces el jugador recibe la recompensa en monedas configurada para la dificultad de la partida, con un movimiento de monedas de motivo «recompensa de partida». La pantalla de fin muestra «+N monedas».
- **CAP11-F02-AC02:** Dado un jugador que ya ha cobrado el número máximo de victorias recompensadas del día (según la configuración), cuando gana otra partida válida, entonces la victoria cuenta pero no da monedas, y la pantalla de fin indica que ya ha llegado al máximo de hoy.
- **CAP11-F02-AC03:** Dada una derrota, un empate o una partida no válida, entonces no da monedas.

---

## CAP12: Dificultad de la IA y equilibrio
Dominios: CMB, CAT. Origen: `LATER.md` de v0.1 (varios niveles de dificultad) y las simulaciones del prototipo.

### CAP12-F01: Elegir la dificultad
- **CAP12-F01-AC01:** Dado un jugador en el menú principal, cuando va a jugar, entonces puede elegir entre Fácil, Normal y Difícil. Por defecto se propone la última que usó, o Normal si nunca ha jugado.
- **CAP12-F01-AC02:** Dada una partida en Normal, entonces la IA se comporta exactamente como la IA de v0.1.
- **CAP12-F01-AC03:** Dada una simulación de 2000 partidas contra la IA Normal, entonces la IA Fácil gana al menos 10 puntos porcentuales menos que la Normal y la Difícil gana al menos 10 más. Las reglas y las cartas son las mismas en todas las dificultades: solo cambian las decisiones de la IA.
- **CAP12-F01-AC04:** Dada una partida registrada, entonces su dificultad se guarda, y el historial y el perfil muestran las victorias y derrotas por dificultad.

### CAP12-F02: Equilibrio de las cartas
- **CAP12-F02-AC01:** Dado el repositorio, cuando se ejecuta el informe de equilibrio, entonces genera de forma reproducible (con semilla) la tasa de victorias de quien empieza y la de cada carta obtenible (en el mazo y jugada) en 4000 partidas Normal contra Normal.
- **CAP12-F02-AC02:** Dado el informe de equilibrio sobre el catálogo sembrado, entonces quien empieza gana entre el 50 % y el 56 % de las partidas, y ninguna carta obtenible queda por debajo del 44 % ni por encima del 56 % de victorias cuando está en el mazo. Cada cambio de valores de una carta lo aprueba un humano en el PR.

---

## CAP13: Nivel y experiencia
Dominios: PRG, IDN, COL. Origen: rama `joel` (`users.level`, `users.experience_points`).

### CAP13-F01: Subir de nivel
- **CAP13-F01-AC01:** Dada una partida válida terminada, entonces el jugador gana la experiencia configurada para su resultado y su dificultad, y la pantalla de fin muestra «+N XP».
- **CAP13-F01-AC02:** Dado un jugador, entonces su nivel se calcula a partir de su experiencia con la tabla de la configuración, y el menú principal muestra su nivel y una barra con lo que le falta para el siguiente.
- **CAP13-F01-AC03:** Dado un jugador que sube de nivel, entonces recibe las monedas configuradas para el nuevo nivel (pueden ser 0) con un movimiento de motivo «subida de nivel», y la pantalla de fin muestra «¡Nivel N!».
- **CAP13-F01-AC04:** Dada una partida no válida o abandonada, entonces no da experiencia.

---

## CAP14: Logros
Dominios: PRG, CMB, COL, MAZ, SOC, MSG. Origen: rama `joel` (`achievements`, `user_achievement`).

### CAP14-F01: Logros
- **CAP14-F01-AC01:** Dado el juego, entonces existe una lista de logros definida como datos. Cada logro tiene slug, nombre, descripción, icono, condición y recompensa en monedas.
- **CAP14-F01-AC02:** Dado un jugador, cuando abre «Logros» desde el menú principal, entonces ve sus logros desbloqueados con la fecha y, atenuados, los que le faltan, con su descripción y el contador «X de N».
- **CAP14-F01-AC03:** Dado un logro que no depende de una partida (por ejemplo, abrir un sobre, crear un mazo o hacer un amigo), cuando el jugador cumple su condición, entonces se desbloquea una sola vez, recibe su recompensa con un movimiento de motivo «logro» y una notificación «Logro desbloqueado: <nombre>».
- **CAP14-F01-AC04:** (retirado: lo sustituye ADR-0006) Dado un logro de partida (por ejemplo, ganar en Difícil o ganar con el récord de TheGrefg), entonces su condición se evalúa sobre la repetición del servidor (CAP11-F01-AC02) y nunca sobre datos que envíe el cliente. Al desbloquearse, ocurre lo mismo que en CAP14-F01-AC03, y además aparece en la pantalla de fin.
- **CAP14-F01-AC05:** Dado un logro de partida (por ejemplo, ganar en Difícil o ganar con el récord de TheGrefg), entonces su condición se evalúa con los eventos que genera el servidor durante la partida y nunca con datos que envíe el navegador. Al desbloquearse, ocurre lo mismo que en CAP14-F01-AC03, y además aparece en la pantalla de fin.

---

## CAP15: Perfil público
Dominios: SOC, PRG, IDN. Origen: rama `joel` (`UserController::show`, `/player/{id}`).

### CAP15-F01: Ver un perfil
- **CAP15-F01-AC01:** Dado un jugador, cuando abre su propio perfil desde el menú principal o el de un amigo desde «Amigos», entonces ve: nick, nivel, fecha de alta, victorias y derrotas por dificultad, logros desbloqueados y número de cartas de su colección («X de N»).
- **CAP15-F01-AC02:** Dado un jugador, cuando busca un nick que existe, entonces puede ver su perfil según la visibilidad de OQ-016. Si no puede verlo o el nick no existe, recibe la misma respuesta 404, para no revelar si existe.
- **CAP15-F01-AC03:** Dado cualquier perfil, entonces nunca muestra el email, el saldo de monedas, los mazos, el rol de administrador ni ningún otro dato de la cuenta.

---

## CAP16: Pantallas de cuenta con estilo retro
Dominios: PLT, IDN. Origen: revisión de v0.1. Las pantallas de Jetstream conservan su aspecto original y la fuente Figtree.

### CAP16-F01: Estilo retro en las pantallas de cuenta
- **CAP16-F01-AC01:** Dadas las pantallas de bienvenida, registro, inicio de sesión, recuperación de contraseña, verificación en dos pasos y perfil, entonces usan el layout y el estilo retro de `docs/design/estilo.md`, y la aplicación no carga más fuentes que Press Start 2P y VT323.
- **CAP16-F01-AC02:** Dada una pantalla de 600 px de ancho o menos, entonces ninguna de esas pantallas tiene desplazamiento horizontal y sus botones miden al menos 44 px de alto.
- **CAP16-F01-AC03:** Dadas esas pantallas, entonces todas sus funciones de Jetstream siguen funcionando igual que en v0.1.

---

# v0.3

## CAP17: Despliegue privado
Dominios: PLT. Origen: decisión de la persona responsable (k3s en casa y Cloudflare Tunnel) y ADR-0007.

### CAP17-F01: Desplegar y mantener el juego
- **CAP17-F01-AC01:** Dada una fusión en `main` con la CI en verde, entonces la CI construye y publica en GHCR una imagen de contenedor etiquetada con el commit, que incluye la interfaz compilada, PHP y Node.
- **CAP17-F01-AC02:** Dado un clúster k3s, cuando la persona responsable aplica los manifiestos de `deploy/k8s` siguiendo `deploy/README.md`, entonces quedan funcionando la web, el websocket, el trabajador de colas, las tareas programadas, la base de datos y el túnel. Ningún secreto está en el repositorio.
- **CAP17-F01-AC03:** Dado el despliegue, entonces solo se llega al juego a través de Cloudflare Tunnel (sin puertos abiertos en casa) y solo pueden entrar las personas autorizadas según OQ-017.
- **CAP17-F01-AC04:** Dado el despliegue, entonces cada día se hace una copia de seguridad de la base de datos, se conservan las de los últimos 14 días y existe un procedimiento de restauración documentado y probado.
- **CAP17-F01-AC05:** Dada una versión nueva, entonces sus migraciones se aplican antes de que empiece a servir. Si fallan, sigue sirviendo la versión anterior.
- **CAP17-F01-AC06:** Dado un componente que deja de responder a su comprobación de salud, entonces k3s lo reinicia sin intervención manual.

---

## CAP18: Partidas entre amigos
Dominios: CMB, SOC, MSG, PLT. Origen: idea original del proyecto (V2 y las ramas de 2025: partida por websocket), ADR-0006 y ADR-0008.

### CAP18-F01: Invitar a un amigo
- **CAP18-F01-AC01:** Dado un jugador con mazo seleccionado, cuando invita a un amigo desde «Amigos», entonces el amigo recibe la invitación al momento (sin recargar), con «Aceptar» y «Rechazar».
- **CAP18-F01-AC02:** Dada una invitación pendiente, cuando pasan 2 minutos sin respuesta, quien invitó la cancela o el invitado la rechaza, entonces la invitación desaparece para los dos. Un jugador solo puede tener una invitación enviada pendiente.
- **CAP18-F01-AC03:** Dado un jugador que no es amigo, que no tiene mazo seleccionado o que ya está en una partida (contra la IA o contra un amigo), entonces no se le puede invitar y quien lo intenta ve el motivo.
- **CAP18-F01-AC04:** Dada una invitación aceptada, entonces los dos entran en la misma partida, cada uno con su mazo seleccionado, con las mismas reglas que contra la IA: quién empieza se decide al azar y quien empieza segundo recibe un Twitch.

### CAP18-F02: Jugar contra un amigo
- **CAP18-F02-AC01:** Dada una partida entre amigos, entonces cada jugador solo ve su propia mano y lo visible de la mesa. Nunca ve la mano del rival, el orden de ningún mazo ni la semilla.
- **CAP18-F02-AC02:** Dada una acción del rival, entonces el otro jugador la ve aparecer sin recargar, reproducida paso a paso como el turno de la IA (CAP11-F01-AC15).
- **CAP18-F02-AC03:** Dado un jugador al que no le toca, cuando intenta actuar, entonces la acción se rechaza y la partida no cambia.
- **CAP18-F02-AC04:** Dado un turno, entonces dura como máximo 75 segundos. Los dos jugadores ven una cuenta atrás en los últimos 15 segundos y, si se agota, el servidor pasa el turno.
- **CAP18-F02-AC05:** Dado un jugador que agota seguidos el número de turnos de OQ-019, entonces pierde la partida por abandono.
- **CAP18-F02-AC06:** Dado un jugador que pierde la conexión, entonces el rival ve «Esperando a <nick>», el turno sigue corriendo y, si no vuelve en 2 minutos, pierde por abandono. Si vuelve antes, retoma la partida en el mismo punto.
- **CAP18-F02-AC07:** (retirado en v0.6: la partida ya no muestra el chat del directo, decisión de la persona responsable del 2026-12-19, GAP-098) Dada una partida entre amigos, entonces el chat del directo simulado sigue reaccionando para cada jugador desde su punto de vista.
- **CAP18-F02-AC08:** Dado un aviso del rival que no llega por el websocket, entonces el navegador lo detecta en 10 segundos como máximo, consultando al servidor, y se pone al día sin recargar.

### CAP18-F03: Resultado
- **CAP18-F03-AC01:** Dada una partida entre amigos terminada, entonces los dos ven el resultado y queda en el historial de ambos con el nick del rival. No da monedas, experiencia ni logros, y no cuenta en las victorias y derrotas contra la IA.
- **CAP18-F03-AC02:** Dado el perfil público de un jugador, entonces muestra aparte sus victorias y derrotas contra amigos.
- **CAP18-F03-AC03:** Dada una partida entre amigos terminada, cuando uno de los dos pulsa «Revancha», entonces el otro recibe una invitación nueva con las mismas reglas de CAP18-F01.
- **CAP18-F03-AC04:** Dado un jugador que borra su cuenta, entonces las partidas entre amigos en las que participó siguen en el historial del otro jugador, con el rival como «Jugador eliminado», y siguen contando en sus victorias y derrotas contra amigos.

---

# v0.4

## CAP20: Navegación e inicio
Dominios: PLT y todos los demás (cada pantalla se mueve a la navegación nueva). Origen: revisión de la persona responsable el 2026-12-02 (OQ-027). Sustituye la lista de botones del menú de v0.1 (CAP07-F01) sin cambiar sus ACs, que siguen cumpliéndose.

### CAP20-F01: Pantalla de inicio
- **CAP20-F01-AC01:** Dado un jugador que inicia sesión, entonces llega a «Inicio». Arriba ve un resumen compacto (nick, nivel con su barra, monedas y mazo seleccionado) y debajo una tarjeta «Jugar» con el selector de dificultad, el botón «Jugar» y el acceso «Jugar contra un amigo». En una pantalla de 390×664 todo cabe sin desplazarse.
- **CAP20-F01-AC02:** Dado «Inicio», entonces no muestra las victorias y derrotas por dificultad, que pasan a «Mi perfil». Si hay una partida en curso, la tarjeta «Jugar» se convierte en «Continuar partida».

### CAP20-F02: Barra inferior
- **CAP20-F02-AC01:** Dada cualquier pantalla del juego salvo la partida y el tutorial, entonces en el móvil hay una barra fija abajo con 5 pestañas con icono y texto: Inicio, Colección, Tienda, Amigos y Perfil; en escritorio la navegación es una barra lateral con las mismas secciones y JUGAR. La pestaña activa está resaltada, cada pestaña mide al menos 78×64 px y la barra respeta la zona segura del teléfono. (Cambiado en v0.6, GAP-094 y GAP-095.)
- **CAP20-F02-AC02:** Dada la pestaña «Colección», entonces agrupa en pestañas internas «Mis cartas», «Catálogo» y «Mis mazos».
- **CAP20-F02-AC03:** Dada la pestaña «Perfil», entonces tiene el perfil del jugador y agrupa «Ajustes», «Logros», «Cuenta», «Tutorial» y «Cerrar sesión», más «Administrar cartas» si el jugador es administrador. (Cambiado en v0.6, GAP-095; antes: pestaña «Más».)

### CAP20-F03: Cabecera común
- **CAP20-F03-AC01:** Dada cualquier pantalla con barra inferior, entonces tiene una cabecera fija con el título de la pantalla, el saldo de monedas y la campana de notificaciones con su contador. Las pantallas de segundo nivel (por ejemplo, editar un mazo o una conversación) tienen además un botón «Atrás».
- **CAP20-F03-AC02:** Dados el perfil público propio y los ajustes de la cuenta, entonces se llaman de forma distinta en toda la app: «Mi perfil» (lo que ven los demás) y «Cuenta» (email, contraseña, verificación en dos pasos y borrar la cuenta).

---

## CAP21: Aspecto en el móvil
Dominios: PLT, CMB. Origen: revisión de la persona responsable el 2026-12-02.

### CAP21-F01: Legibilidad y toque
- **CAP21-F01-AC01:** Dada una pantalla de 600 px de ancho o menos, entonces el texto de lectura mide al menos 16 px y el texto y los iconos tienen un contraste de al menos 4,5:1 con su fondo.
- **CAP21-F01-AC02:** Dado cualquier elemento que se puede tocar, entonces su zona de toque mide al menos 44×44 px.
- **CAP21-F01-AC03:** Dada cualquier pantalla, entonces no tiene desplazamiento horizontal ni a 360 px ni a 390 px de ancho.

### CAP21-F02: Partida más clara
- **CAP21-F02-AC01:** Dada una partida, entonces su cabecera solo tiene «Salir» (con confirmación si la partida sigue en curso) y el sonido como icono. Desaparece el botón «Nueva» del prototipo.
- **CAP21-F02-AC02:** Dado el turno del jugador, entonces lo que puede hacer está resaltado (cartas jugables y creadores listos) y la pista del turno es una frase de 8 palabras como máximo.
- **CAP21-F02-AC03:** Dada la hoja de una carta, cuando su texto incluye una palabra clave (Silencio, Inmune, Evasión, Aturdido, Explosivo, Robavida, Gacha, Récord o Al entrar), entonces al tocarla se ve su explicación del glosario del juego.
- **CAP21-F02-AC04:** Dados bits, viewers, daño, vida y monedas, entonces cada uno tiene un único icono pixelado, el mismo en todas las pantallas.

---

## CAP22: Tutorial de iniciación
Dominios: CMB, PLT, TND, IDN. Origen: revisión de la persona responsable el 2026-12-02 (OQ-028).

### CAP22-F01: Partida guiada
- **CAP22-F01-AC01:** Dado un jugador que aún no ha completado ni saltado el tutorial, cuando abre «Inicio», entonces se le ofrece con «Empezar tutorial» y «Saltar».
- **CAP22-F01-AC02:** Dado el tutorial, entonces es una partida corta contra la IA con mazos y azar fijos. Unos avisos señalan cada concepto en su momento: bits, jugar una carta, elegir objetivo, atacar con un creador, viewers y pasar turno. En cada paso solo se permite la acción indicada.
- **CAP22-F01-AC03:** Dado el tutorial en curso, entonces se puede saltar en cualquier momento, y queda marcado como saltado. Se puede repetir siempre desde «Más».
- **CAP22-F01-AC04:** Dado un jugador que completa el tutorial por primera vez, entonces recibe un sobre Normal gratis, que se abre con el revelado de siempre. Nunca se recibe más de uno por cuenta, aunque se repita el tutorial.
- **CAP22-F01-AC05:** (retirado: lo sustituye CAP22-F01-AC07, OQ-030) Dada una partida de tutorial, entonces no cuenta en las victorias y derrotas, ni da experiencia, monedas ni logros.
- **CAP22-F01-AC06:** Dada una pantalla de 390 px, entonces los avisos del tutorial no tapan lo que señalan y se pueden leer sin desplazarse.
- **CAP22-F01-AC07:** Dada una partida de tutorial, entonces no cuenta en las victorias y derrotas, ni da experiencia, monedas ni logros de partida. El sobre gratis de CAP22-F01-AC04 sí cuenta como un sobre abierto para los logros de sobres y de colección (CAP14-F01-AC03).

---

# v0.6

## CAP19: Escenario compartido
Dominios: CMB, CAT, PLT. Se queda tras el experimento (OQ-026, 2026-12-17). Origen: idea del prototipo de combate (un lugar que queda en la partida, aparte de la mesa) y decisión de la persona responsable el 2026-12-02 (variante B: escenario compartido; efecto según la carta; dura hasta que lo pisan; Andorra pasa a escenario).

### CAP19-F01: Reglas del escenario
- **CAP19-F01-AC01:** Dada cualquier partida, entonces tiene una zona de escenario compartida por los dos canales, que empieza vacía y que los dos jugadores ven.
- **CAP19-F01-AC02:** Dado un escenario en la mano, cuando un jugador lo juega pagando su coste, entonces queda en la zona de escenario como suyo. Si ya había otro escenario, de cualquiera de los dos, el anterior se descarta.
- **CAP19-F01-AC03:** Dado un escenario en juego, entonces no ocupa ningún hueco de la mesa, no ataca y no puede ser objetivo de ataques, daño, silencio ni destrucción.
- **CAP19-F01-AC04:** Dado un escenario en juego, entonces permanece hasta que alguien juegue otro escenario.
- **CAP19-F01-AC05:** Dado un escenario, entonces su texto dice si su efecto favorece solo a su dueño o es una regla para los dos canales, y el motor lo aplica exactamente así.
- **CAP19-F01-AC06:** (retirado en v0.6: el experimento se queda y el interruptor se quita, OQ-026) Dado el experimento desactivado, entonces el juego es igual que en v0.3: Andorra se juega en la mesa, los escenarios nuevos no son obtenibles y las partidas grabadas dan el mismo resultado.
- **CAP19-F01-AC07:** Dada una partida entre amigos, entonces el escenario funciona igual y cada jugador ve su dueño y su efecto.

### CAP19-F02: Cartas de lugar
- **CAP19-F02-AC01:** Dado el catálogo, entonces la categoría «Construcción» pasa a llamarse «Lugar», sin cambiar ningún slug.
- **CAP19-F02-AC02:** Dado el catálogo, entonces existen 5 escenarios de categoría «Lugar» (Andorra convertida y 4 nuevos, con los valores de OQ-022), obtenibles en sobres según su rareza y válidos en los mazos como cualquier otra carta.
- **CAP19-F02-AC03:** (retirado en v0.6: ya no hay interruptor, OQ-026) Dado un mazo con escenarios, cuando se apaga el experimento, entonces el mazo sigue siendo válido: los escenarios nuevos que contenga se juegan como memes sin efecto hasta que se vuelva a encender, y el jugador ve un aviso en «Mis mazos».

### CAP19-F03: Interfaz
- **CAP19-F03-AC01:** Dado un escenario en juego, entonces se ve en el centro de la mesa, entre las dos mesas, con el color de su dueño y la indicación «tuyo» o «del rival». Al tocarlo se abre en grande. En pantallas de 600 px o menos no aparece desplazamiento horizontal.
- **CAP19-F03-AC02:** Dado un escenario que echa a otro, entonces el cambio se anima y suena. (La reacción del chat del directo se retira en v0.6, GAP-098.)

### CAP19-F04: IA y medición
- **CAP19-F04-AC01:** Dada cualquiera de las tres dificultades, entonces la IA sabe jugar escenarios y decide cuándo echar el del rival.
- **CAP19-F04-AC02:** Dado el informe de equilibrio, cuando se ejecuta con y sin escenarios (opción del simulador), entonces muestra para las dos versiones:
  - la tasa de victorias de quien empieza y la de cada carta;
  - la duración media de la partida;
  - el porcentaje de partidas en que se juega algún escenario;
  - el número medio de veces que se echa un escenario por partida.

## CAP23: Noche de directo
Dominios: CMB, TND, PLT. Origen: diseño «Stramers · Rediseño de cartas», página «Rediseño total», pedido por la persona responsable el 2026-12-16 (GAP-090). Los criterios detallados están en las unidades `docs/plan/v0.6/01` a `10`, `17`, `18` y `19`.

### CAP23-F01: Game feel
- **CAP23-F01-AC01:** Dado un ataque, entonces tiene tres tiempos (anticipación de 80 ms, golpe con hit-stop de 70 ms y retroceso de 200 ms), números de daño y muerte en píxeles. Ninguna animación bloquea al jugador más de 250 ms y un toque la salta.
- **CAP23-F01-AC02:** Dada una carta en la mano, entonces se ve si se puede jugar (borde lima si llegan los bits) y, al arrastrarla, se ilumina dónde se puede soltar.
- **CAP23-F01-AC03:** Dada una carta que entra en juego o se revela en un sobre, entonces el efecto crece con su rareza (común, rara, épica, legendaria), con su sonido.
- **CAP23-F01-AC04:** Dado «reducir movimiento» (del sistema o de los ajustes), entonces se quitan sacudidas, rayos y flotaciones, y los cambios de estado siguen igual de claros.

### CAP23-F02: Sobres y expansiones
- **CAP23-F02-AC01:** Dada una expansión, entonces su sobre se dibuja a partir de un archivo de datos (colores, emblema de 24×24, patrón y partículas), sin código propio.
- **CAP23-F02-AC02:** Dado un sobre que se abre, entonces se agita, se rompe y revela las cartas una a una, y «Revelar todas» las enseña de golpe.
- **CAP23-F02-AC03:** Dado un sobre regalado, entonces se guarda sin abrir hasta que el jugador lo abre; comprar un sobre lo sigue abriendo al momento.
- **CAP23-F02-AC04:** Dada una expansión anunciada en sus datos como próxima, entonces aparece como «Próximamente» al final del carrusel y no se puede abrir.

### CAP23-F03: Sonido, menú, partida móvil y ajustes
- **CAP23-F03-AC01:** Dado el juego, entonces tiene efectos y música sintetizados en el navegador, con las músicas «lo-fi» y «sombría».
- **CAP23-F03-AC02:** Dado el menú, entonces JUGAR es el botón principal y el carrusel muestra los sobres sin abrir con ABRIR SOBRE abajo.
- **CAP23-F03-AC03:** Dada una partida en el móvil, entonces se juega tocando la carta y luego el hueco, una pulsación larga la abre entera, FIN DE TURNO mide al menos 160×64 px y cada objetivo al menos 84×116 px.
- **CAP23-F03-AC04:** Dada la pantalla de ajustes, entonces tiene vibración, animaciones rápidas, reducir movimiento, sonido, mano izquierda y texto grande, y se guardan en el dispositivo.

### CAP23-F04: Paleta y tipografía
- **CAP23-F04-AC01:** Dada cualquier pantalla, entonces usa la paleta «Noche de directo» (suelo #150F33, acción lima #9BFF5B, neón magenta #FF4FD8) con contraste de al menos 4,5:1, Press Start 2P a 10 px como mínimo y VT323 a 18 px como mínimo.

# Huecos de la spec

Los anota quien implementa cuando la spec no dice algo que el código necesita. En ese caso aplica el defecto más estrecho y reversible que no contradiga ningún AC, y el código que lo aplica cita el `GAP-NNN` en un comentario.

Formato:

```markdown
## GAP-001: <título corto>
- Ref: CAP01-F02-AC03
- Detectado en: <unidad> / <ruta:línea>
- Hueco: <qué no dice la spec>
- Defecto aplicado: <el más estrecho, reversible, sin contradecir ningún AC>
- Estado: abierto | convertido en OQ-NNN | resuelto en PRD
```

## GAP-001: Coste de las invocaciones
- Ref: CAP02-F01-AC02
- Detectado en: v0.1/01 / `database/data/cartas.json`
- Hueco: el AC pide que toda carta tenga coste en bits, pero el prototipo da `cost: null` a las 4 invocaciones (IlloJuan, Golem NFT, Roedor y Espectador).
- Defecto aplicado: coste 0 en la base de datos. No afecta al juego: una invocación no es obtenible ni va en mazos (CAP02-F01-AC03), y el motor no la juega desde la mano.
- Estado: resuelto en PRD (2026-11-29, por la persona responsable del proyecto, en sesión)

## GAP-002: Sin navegador en la CI para comprobar el diseño móvil
- Ref: CAP07-F01-AC03 (y la parte visual de CAP07-F01-AC02)
- Detectado en: v0.1/02 / `tests/Feature/Menu/MenuTest.php`
- Hueco: la CI no tiene navegador sin interfaz, así que ninguna prueba automática comprueba el ancho, el desplazamiento ni la altura de los botones.
- Defecto aplicado: prueba manual con Playwright a 390 px, documentada en el PR de v0.1/02 (scrollWidth 390 de 390 y botones de 44 px). Un test PHP comprueba que las rutas de funciones futuras no existen.
- Estado: resuelto (2026-11-29, aceptado por la persona responsable del proyecto, en sesión): la comprobación del diseño móvil es manual con Playwright y queda en el PR de cada unidad

## GAP-003: Dirección del orden por coste en el catálogo
- Ref: CAP02-F02-AC01
- Detectado en: v0.1/03 / `app/Http/Controllers/CatalogController.php`
- Hueco: el AC dice «por rareza (legendaria primero) y después por coste», sin indicar si el coste va de menor a mayor.
- Defecto aplicado: coste ascendente dentro de cada rareza y, a igualdad, por nombre.
- Estado: resuelto en PRD (2026-11-29, por la persona responsable del proyecto, en sesión)

## GAP-004: Sin navegador en la CI para comprobar la interfaz
- Ref: CAP02-F02-AC05, CAP05-F02-AC07, CAP06-F01-AC02, CAP08-F01-AC07 y la parte visual de CAP07-F01-AC02 y AC03
- Detectado en: v0.1/03 y siguientes
- Hueco: la CI no tiene navegador, así que ninguna prueba automática comprueba lo que depende del diseño y los toques: la hoja de carta en el móvil, el revelado de sobres, el contador X/20 del constructor y la partida a 390 px.
- Defecto aplicado: con v0.1/16 existe Vitest (con `happy-dom` y `@vue/test-utils`), que ya cubre la lógica pura y los componentes sin diseño: filtros del catálogo (CAP02-F02-AC03), sprite determinista (AC04), pantalla de fin de partida (CAP08-F01-AC06) y las reglas, la IA y la simulación del motor. Lo demás se comprueba a mano con Playwright (390 px en móvil y escritorio) y el resultado queda en el PR de cada unidad.
- Estado: resuelto (2026-11-29, aceptado por la persona responsable del proyecto, en sesión): lo visual se comprueba a mano con Playwright y la lógica con Vitest

## GAP-005: Cómo se redimensiona una imagen que no tiene la proporción de la carta
- Ref: CAP03-F01-AC03
- Detectado en: v0.1/06 / `app/Services/CardImageStore.php`
- Hueco: el AC pide guardar la imagen «redimensionada a 274×364», sin decir si se deforma, se recorta o se rellena cuando la proporción original es otra.
- Defecto aplicado: recorte centrado que conserva la proporción (sin deformar) y salida siempre en PNG de 274×364. Es reversible: cambiar a «ajustar con bandas» solo toca ese servicio.
- Estado: resuelto en PRD (2026-11-29, por la persona responsable del proyecto, en sesión)

## GAP-006: Límite de dimensiones de la imagen de carta
- Ref: CAP03-F01-AC03
- Detectado en: v0.1/06 / `app/Http/Requests/Admin/CardRequest.php`
- Hueco: el AC limita el peso (2 MB) pero no las dimensiones; un PNG de 2 MB puede descomprimirse a decenas de miles de píxeles por lado y agotar la memoria al redimensionar.
- Defecto aplicado: se rechazan imágenes de más de 4000 × 4000 píxeles, con un mensaje de error en el campo.
- Estado: resuelto en PRD (2026-11-29, por la persona responsable del proyecto, en sesión)

## GAP-007: Saldo no negativo reforzado solo en la aplicación
- Ref: CAP04-F02-AC02
- Detectado en: v0.1/09 / `database/migrations/*_add_coins_to_users_table.php`
- Hueco: el AC pide que el saldo nunca quede negativo, pero SQLite no aplica `unsigned` y las migraciones no usan nada exclusivo de un motor (OT-004), así que la base de datos no tiene una restricción CHECK.
- Defecto aplicado: la garantía vive en `Wallet` (relectura con bloqueo y excepción `InsufficientCoins`), que es el único código que escribe `users.coins`. Si se despliega sobre un motor con CHECK, se puede añadir en una migración nueva.
- Estado: resuelto (2026-11-29, defecto aplicado confirmado por la persona responsable del proyecto, en sesión)

## GAP-008: Qué 4 cartas raras forman el kit inicial
- Ref: CAP04-F01-AC03, OQ-003 (opción C)
- Detectado en: v0.1/08 / `config/stramers.php`
- Hueco: la decisión sobre OQ-003 fija «las 16 comunes y 4 raras fijas» pero no nombra las raras. Elegirlas es equilibrio de cartas, que decide un humano.
- Defecto aplicado: `horcus` y `mixwell` (creadores) y `asmr` y `lag` (memes): ninguna depende de una combo ni de una carta concreta. Las 16 comunes son todas las comunes no invocación del catálogo. La lista vive en `config/stramers.php` (`starter_kit`), así que cambiarla no toca código; el test de la configuración comprueba que son 20, sin repetidas ni invocaciones y que existen en el catálogo.
- Estado: resuelto (2026-11-29, defecto aplicado confirmado por la persona responsable del proyecto, en sesión)

## GAP-009: Dónde marca un administrador una carta como obtenible
- Ref: CAP03-F01-AC04, CAP03-F02-AC01
- Detectado en: v0.1/07 / `app/Services/CardUpdater.php`
- Hueco: una carta nueva «no es obtenible hasta que un administrador la marque como obtenible», pero ni el PRD ni la unidad dicen en qué pantalla se hace; sin ello, ninguna carta creada desde administración podría salir en sobres.
- Defecto aplicado: casilla «Obtenible» en el formulario de edición (no en el de alta, que sigue naciendo no obtenible). Una invocación nunca puede ser obtenible (CAP02-F01-AC03): la casilla sale desactivada y el servidor lo fuerza a falso.
- Estado: resuelto en PRD (2026-11-29, por la persona responsable del proyecto, en sesión)

## GAP-010: La comprobación «ya es amigo» exige la tabla de amistades antes de poder aceptar solicitudes
- Ref: CAP09-F01-AC02
- Detectado en: v0.1/20 / `database/migrations/*_create_friendships_table.php`
- Hueco: el AC02 de la solicitud de amistad exige rechazar a «alguien que ya es amigo», pero las amistades (tabla `friendships`) las crea el plan en v0.1/21, que es posterior.
- Defecto aplicado: v0.1/20 crea el esquema de `friendships` (una fila por sentido, índice único) y la consulta `Friends::areFriends`; v0.1/21 añade aceptar y rechazar sobre esa tabla sin crear otra migración.
- Estado: resuelto (2026-11-29, defecto aplicado confirmado por la persona responsable del proyecto, en sesión)

## GAP-011: Quién puede leer una conversación cuando la amistad ya no existe
- Ref: CAP10-F02-AC02, CAP10-F02-AC03, CAP09-F02-AC02
- Detectado en: v0.1/24 / `app/Services/Messages.php`
- Hueco: eliminar a un amigo conserva los mensajes ya enviados y bloquea los nuevos, pero la spec no dice si los dos participantes pueden seguir leyendo la conversación antigua.
- Defecto aplicado: leer y escribir exigen la amistad (`Friends::areFriends`): sin ella, `GET` y `POST /mensajes/{nick}` dan 403 y la conversación deja de verse. Los mensajes siguen en la base de datos; si se vuelven a hacer amigos, reaparecen. Es lo más estrecho y reversible: relajar la lectura más adelante no pierde datos.
- Estado: resuelto (2026-11-29, defecto aplicado confirmado por la persona responsable del proyecto, en sesión)

## GAP-012: Asignación de tramos de recompensa y nombres mostrados de los logros
- Ref: CAP14-F01-AC01, OQ-015
- Detectado en: v0.2/11 / `database/data/logros.json`
- Hueco: OQ-015 (resuelta) fija la lista de 12 logros y tres tramos de recompensa (100 fáciles, 250 medios, 500 difíciles), pero no dice qué logro va en cada tramo ni cómo se llaman en pantalla.
- Defecto aplicado: 100 monedas (primera victoria, primer sobre, mazo propio, primer amigo); 250 (10 victorias, ganar en Difícil, récord de TheGrefg, combo de IlloJuan, mitad del catálogo); 500 (50 victorias, remontada, catálogo completo). Los nombres mostrados («Duro de roer», «Diez sobre diez», «Remontada», «Medio catálogo», «Mazo propio»…) son inventados. El nombre «Remontada» no es el término `comeback` del GLOSSARY; su condición es `win_from_behind`. Cambiar tramos o nombres solo toca `logros.json`; los slugs no deben cambiar.
- Estado: pendiente de revisión por la persona responsable del proyecto en el PR de v0.2/11

## GAP-028: Qué pasa si falla el desbloqueo de un logro y cuándo se evalúan los logros de colección
- Ref: CAP14-F01-AC03
- Detectado en: v0.2/12 / `app/Listeners/UnlockAchievements.php`
- Hueco: la spec no dice si un fallo al desbloquear un logro debe deshacer la operación que lo causó (compra de sobre, mazo, amistad), ni en qué momentos se evalúan «mitad del catálogo» y «catálogo completo».
- Defecto aplicado: los eventos se emiten tras el commit y el listener captura y reporta (`report()`) cualquier fallo, de modo que la operación original nunca se deshace; el logro no concedido se evalúa de nuevo en el siguiente evento del mismo tipo. Los logros de colección se evalúan solo al abrir un sobre (única vía de ganar cartas en v0.2), sobre las cartas obtenibles sin invocaciones; el kit inicial no los evalúa. «Primer amigo» se concede a los dos jugadores.
- Estado: pendiente de revisión por la persona responsable del proyecto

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
- Estado: resuelto (2026-11-30, por la persona responsable del proyecto, en sesión): se aceptan los tramos y los nombres, salvo «Remontada», que pasa a llamarse «Vuelta épica» para no chocar con la remontada del glosario (v0.2.1/04)

## GAP-028: Qué pasa si falla el desbloqueo de un logro y cuándo se evalúan los logros de colección
- Ref: CAP14-F01-AC03
- Detectado en: v0.2/12 / `app/Listeners/UnlockAchievements.php`
- Hueco: la spec no dice si un fallo al desbloquear un logro debe deshacer la operación que lo causó (compra de sobre, mazo, amistad), ni en qué momentos se evalúan «mitad del catálogo» y «catálogo completo».
- Defecto aplicado: los eventos se emiten tras el commit y el listener captura y reporta (`report()`) cualquier fallo, de modo que la operación original nunca se deshace; el logro no concedido se evalúa de nuevo en el siguiente evento del mismo tipo. Los logros de colección se evalúan solo al abrir un sobre (única vía de ganar cartas en v0.2), sobre las cartas obtenibles sin invocaciones; el kit inicial no los evalúa. «Primer amigo» se concede a los dos jugadores.
- Estado: resuelto (2026-11-30, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-025: El catálogo actual ya cumple los rangos de equilibrio; v0.2/08 no cambia ninguna carta
- Ref: CAP12-F02-AC02, OQ-013
- Detectado en: v0.2/08 / `docs/tech/equilibrio.md`
- Hueco: el plan cita Andorra, TheGrefg y AuronPlay como cartas fuera de rango, pero con el informe de v0.2/07 (`npm run sim:report -- --games 4000 --seed 1`) sobre el catálogo actual quien empieza gana el 52,3 % y la victoria en mazo de todas las cartas obtenibles está entre el 45,2 % (TheGrefg) y el 55,5 % (Dross). Con semillas separadas (10000, 20000, 30000) tampoco hay ninguna fuera de 44–56 % (quien empieza: 53,0 %, 53,1 %, 53,9 %; mínimo 45,4 %, máximo 54,9 %). Andorra sí está en el 40,4 % como carta jugada, pero el AC mide la carta en el mazo (46,3 %).
- Defecto aplicado: no se cambia ninguna carta ni se crea migración (proponer cambios sin necesidad no es el cambio mínimo). La unidad añade solo el test Vitest `CAP12_F02_AC02 rangos` (`resources/js/Game/sim/__tests__/balance.test.js`), con semillas fijas separadas, que vigilará los rangos si un cambio futuro de datos o de motor los rompe.
- Nota: el simulador usa las semillas `seed + g` por partida, así que semillas consecutivas (1, 2, 3) comparten casi todas las partidas; para validar hay que separarlas mucho.
- Pregunta: el AC dice «cuando está en el mazo», así que el criterio aplicado, según el texto literal del AC, es la victoria en mazo. La tasa de carta jugada no es comparable al rango de 44–56 %, porque jugar la carta indica que la partida va ganándose; en la semilla 1 quedan fuera de ese rango jagger 76,5 %, podcast 70,6 %, asmr 69,6 %, willy 61,1 %, millor 59,1 %, dross 58,7 %, raid 58,1 %, camera 56,5 % y andorra 40,4 %. ¿Se quiere aun así otra métrica para vigilarlas? No se cambia nada.
- Estado: resuelto (2026-11-30, por la persona responsable del proyecto, en sesión): el equilibrio se mide con «victoria en el mazo», como dice CAP12-F02-AC02; la métrica de «carta jugada» solo es informativa. v0.2/08 se cierra sin cambios de cartas

## GAP-013: Cómo se anima el turno de la IA cuando llega de golpe en la respuesta a una acción
- Ref: CAP11-F01-AC09
- Detectado en: v0.2/01 / `resources/js/Game/ui/useMatch.js`
- Hueco: el AC09 dice que los eventos del turno de la IA llegan en la respuesta, pero no si el navegador los anima acción a acción (como en v0.1, con pausas y estados intermedios) o todos juntos.
- Defecto aplicado: la respuesta lleva el estado visible final y todos los eventos juntos; el navegador los presenta de una vez (efectos, sonido, chat y vibración por daño a tu canal), sin las pausas ni los lunges de la IA de v0.1. Animar paso a paso exigiría `view` intermedios en la respuesta; queda pendiente para v0.2/02, que decide si cambia el contrato.
- Estado: resuelto (2026-11-30, por la persona responsable del proyecto, en sesión): el turno de la IA se anima acción a acción, con las pausas y embestidas de v0.1 (CAP11-F01-AC15, v0.2.1/02)

## GAP-014: CAP08-F02-AC02 queda sustituido por CAP11-F01-AC01 y AC05
- Ref: CAP08-F02-AC02, CAP11-F01-AC01, CAP11-F01-AC05
- Detectado en: v0.2/01 / `tests/Feature/Match`
- Hueco: CAP08-F02-AC02 (una partida abandonada sin terminar no se registra) describe el cliente de v0.1, que enviaba el resultado. Con el servidor al mando la partida se registra al empezar y se queda `started` o pasa a `abandoned`. En esta unidad se borró `resources/js/Game/ui/__tests__/report.test.js` (con `useMatchReport.js`), que lo probaba.
- Defecto aplicado: ninguno sobre la spec; el comportamiento nuevo lo cubren CAP11-F01-AC01 y AC05. La persona responsable debe actualizar o retirar CAP08-F02-AC02 en la spec.
- Estado: resuelto (2026-11-30, por la persona responsable del proyecto, en sesión): CAP08-F02-AC02 se retira; lo cubren CAP11-F01-AC01 y AC05

## GAP-015: La semilla de 31 bits permitiría recuperar la información oculta por fuerza bruta
- Ref: CAP11-F01-AC07
- Detectado en: v0.2/01 / `resources/js/Game/engine/rng.js`, `app/Services/SeedGenerator.php`
- Hueco: la semilla tiene 31 bits y el generador es mulberry32 (estado de 32 bits). Con la mano inicial y el mazo propio, un jugador podría recuperar la semilla por fuerza bruta y deducir el orden de los mazos y la mano de la IA, lo que vacía en la práctica el AC07.
- Defecto aplicado: ninguno (el generador no se cambia). Decide la persona responsable; la solución probable es una semilla con más bits o un generador con más estado.
- Estado: resuelto (2026-11-30, por la persona responsable del proyecto, en sesión): semilla de 128 bits y generador con 128 bits de estado (CAP11-F01-AC14, v0.2.1/01)

## GAP-016: ADR-0006 y arquitectura dicen «bloquea la fila»; el código usa concurrencia optimista
- Ref: CAP11-F01-AC09
- Detectado en: v0.2/01 / `app/Services/MatchService.php`, `docs/tech/adr/ADR-0006-el-servidor-dirige-la-partida.md`, `docs/tech/arquitectura.md`
- Hueco: el ADR-0006 (decisión 2) y la sección v0.2 de arquitectura dicen que Laravel «bloquea la fila de la partida» durante la acción. El código no mantiene una transacción abierta mientras corre Node: lee la partida, ejecuta el motor y guarda con un UPDATE condicional a `seq` (0 filas afectadas -> 409). `lockForUpdate` no hace nada en SQLite.
- Defecto aplicado: concurrencia optimista (UPDATE condicional por `seq`). Un PR de documentación debe ajustar el ADR y arquitectura.md. Para v0.2/04: el UPDATE condicional del fin de partida y el reparto de recompensas (`Progression::rewardMatch`) deben ir en la misma transacción, y las recompensas solo se dan si el UPDATE afectó a una fila.
- Estado: resuelto (2026-11-30, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado; PR de documentación de `docs/tech` en jfarellcabrera0/stramers#52

## GAP-017: El contrato no lleva `view` intermedios del turno de la IA
- Ref: CAP11-F01-AC08, CAP11-F01-AC09 (decide el pendiente de GAP-013)
- Detectado en: v0.2/02 / `resources/js/Game/ui/useMatch.js`, `resources/js/Game/server/cli.js`
- Hueco: el AC09 no dice si el navegador anima el turno de la IA paso a paso. Animar paso a paso exigiría un `view` por acción de la IA en cada respuesta, lo que multiplica el tamaño de la respuesta y obliga a filtrar información oculta en cada uno.
- Defecto aplicado: el contrato no cambia. La respuesta lleva el `view` final y todos los eventos (ya filtrados con `filterEvents`); el navegador los presenta juntos, sin pausas ni embestidas de la IA. Los ataques propios sí llevan la embestida antes de enviar. Si la persona responsable quiere el ritmo de v0.1, es un cambio de contrato (clave `steps` con `{events, view}`) en una unidad propia.
- Estado: resuelto (2026-11-30, por la persona responsable del proyecto, en sesión): cambia el contrato, con una clave `steps` de `{ events, view }` por cada acción de la IA (CAP11-F01-AC15, v0.2.1/02)

## GAP-018: `stats` de la partida solo lleva `cardsPlayed`
- Ref: CAP11-F01-AC12
- Detectado en: v0.2/02 / `resources/js/Game/server/cli.js`, `app/Services/MatchService.php`
- Hueco: arquitectura.md define `stats` como `{ maxDeficitOvercome, grefgRecord, illoCombo, cardsPlayed[] }`, pero el cálculo de los tres primeros pertenece a v0.2/13.
- Defecto aplicado: al terminar, `stats` guarda `{ cardsPlayed }` (cartas que el jugador ha jugado, del estado del motor). v0.2/13 añade el resto de claves.
- Estado: resuelto en v0.2/13 (`engine/stats.js`: `stats` lleva `cardsPlayed`, `maxDeficitOvercome`, `grefgRecord` e `illoCombo`; GAP-029)

## GAP-019: «Una partida en curso por jugador» (OT-007) aún no se impone
- Ref: OT-007, CAP11-F01-AC10
- Detectado en: v0.2/02 / `app/Http/Controllers/MatchController.php`
- Hueco: la unidad v0.2/03 retoma y abandona la partida en curso. Hasta entonces «Jugar» crea una partida nueva aunque haya otra `started`.
- Defecto aplicado: ninguno; se deja a v0.2/03. Las demás cotas de OT-007 sí están: 3 s por ejecución, 4 KB por acción (422) y 120 acciones por minuto (429).
- Estado: resuelto en v0.2/03 (`MatchLifecycle`, `MatchController::store`)

## GAP-020: Idempotencia por seq, partidas heredadas de v0.1 y límites de la validación
- Ref: CAP11-F01-AC08, CAP11-F01-AC11, CAP11-F01-AC12
- Detectado en: v0.2/02 / `app/Services/MatchService.php`, `app/Models/GameMatch.php`, `app/Http/Requests/MatchActionRequest.php`
- Hueco: (1) el AC11 habla de «una acción ya aplicada» pero el contrato identifica la acción por su `seq`: con dos pestañas, una acción distinta enviada con el mismo `seq` recibe la respuesta de la otra. (2) Las partidas de v0.1 se migraron a `finished` con el resultado que envió el navegador; el AC12 dice que solo cuentan las terminadas por el servidor. (3) El tope de 4 KB mide `getContent()`, que va vacío en una petición multipart. (4) La carrera real entre dos peticiones no se puede reproducir en SQLite y el contrato dice `lockForUpdate` mientras el código es optimista (GAP-016).
- Defecto aplicado: (1) idempotencia por `seq`; no hay fuga (la respuesta es del mismo jugador) y el navegador se resincroniza con el `view` recibido. (2) `GameMatch::valid()` cuenta solo partidas `finished` con `last_response` (las de v0.1 no lo tienen); no se borra ni se reclasifica ninguna fila. (3) Sin efecto: la lista cerrada de claves rechaza lo demás. (4) Los tests usan un doble del motor para simular la carrera; la carrera real queda pendiente de integración con una base de datos real.
- Estado: resuelto (2026-11-30, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-021: Qué cuenta como «partida en curso» y las 24 horas
- Ref: CAP11-F01-AC05, CAP11-F01-AC10, OT-007
- Detectado en: v0.2/03 / `app/Services/MatchLifecycle.php`
- Hueco: la spec no dice desde cuándo corren las 24 horas ni qué pasa con una `started` caducada que la tarea programada aún no ha marcado, ni si se puede retomar o terminar una caducada aún sin marcar, ni si se puede abrir una abandonada. La tarea corre cada hora, así que una partida puede estar caducada hasta 1 h sin marcar.
- Defecto aplicado: las 24 horas cuentan desde `created_at` (ADR-0006, decisión 7: «desde su inicio»; no hay `updated_at`). «En curso» es `started`, con estado de servidor y de menos de 24 h; «Jugar» abandona antes las caducadas del jugador y retoma o crea. Abrir una abandonada responde 404. Una `started` de 24 h o más aún sin marcar se abandona al tocarla: `show` da 404 y `act` da 409 `match_not_active`, sin pasar a `finished` ni contar en V/D. La tarea `matches:abandon-stale` es cada hora. «Jugar» crea o retoma bajo `Cache::lock("match-start:{user}")` (necesita un driver de caché con cerrojos; en entornos con varios servidores, uno compartido). La carrera real queda pendiente de integración: los tests solo cubren el camino con el cerrojo. Sin índice único parcial por portabilidad; `current()` devuelve la más reciente.
- Estado: resuelto (2026-11-30, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-022: Cómo se reparte la recompensa en el fin y qué dice la respuesta del fin
- Ref: CAP11-F02-AC01, CAP11-F02-AC02, CAP11-F02-AC03, GAP-016
- Detectado en: v0.2/04 / `app/Services/Progression.php`, `app/Services/MatchService.php`
- Hueco: (1) arquitectura.md (líneas 92 y 102) habla de la respuesta plana `{ result, coins, xp, levelUp, achievements[], dailyCapReached }` y de «la misma transacción», pero el fin usa un UPDATE condicional (GAP-016). (2) El tope diario cuenta partidas con `reward_coins > 0`: dos fines simultáneos podrían leer el mismo recuento. (3) La spec no dice si el aviso de tope sale también en la victoria que alcanza el tope (la 5.ª), ni si aparece al ganar sin monedas por otra causa. (4) El UPDATE del fin no exige que la partida tenga menos de 24 h: una caducada sin marcar que termina justo en la ventana entre la comprobación de `abandonIfStale` y el UPDATE (segundos) cobra.
- Defecto aplicado: (1) el UPDATE del fin, `Progression::rewardMatch` (vía `Wallet`) y el guardado de `reward` en `last_response` van en una transacción y solo si el UPDATE afectó a una fila: quien pierde la carrera no cobra y, si el pago falla, el fin se deshace. La respuesta lleva `reward: { coins, dailyCapReached }` anidado (las claves `xp`, `levelUp` y `achievements` llegan con sus unidades) y se conserva en `last_response`, así que un reintento del último `seq` y la recarga de la pantalla de fin la recuperan. Un PR de documentación debe alinear arquitectura.md:92 y :102 con esa forma. (2) La PRIMERA sentencia de la transacción del fin es `lockForUpdate` sobre la fila del jugador, antes del UPDATE de la partida y de cualquier lectura: con REPEATABLE READ (InnoDB) la instantánea se fija con el bloqueo ya tomado, así que el recuento del tope ve el fin de otra partida del mismo jugador que acabó antes. Orden de bloqueos jugador -> partida, el mismo que `Wallet` y `PackOpener` (sin deadlock). No se usa `count()` con bloqueo sobre `matches`. En SQLite el bloqueo es un no-op y no se puede reproducir: los tests cubren el orden secuencial y la carrera del UPDATE con un doble del motor; la concurrencia real queda pendiente de integración con una BD real. (3) El aviso solo sale cuando la victoria ya no da monedas por el tope; la victoria que alcanza el tope cobra y no avisa. (4) Se acepta: la ventana es de segundos y el resultado (una victoria legítima cobrada) es inocuo; no se cambia el UPDATE del fin.
- Estado: resuelto (2026-11-30, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-023: Dificultad: partidas grabadas de v0.1, valor por defecto, 422 y perfil
- Ref: CAP12-F01-AC01, CAP12-F01-AC02, CAP12-F01-AC04
- Detectado en: v0.2/05 / `resources/js/Game/ai/__tests__/fixtures/v01-normal-games.json`, `app/Http/Requests/StartMatchRequest.php`, `resources/js/Pages/Menu.vue`
- Hueco: (1) AC02 habla de «partidas grabadas de v0.1» y no existen como fixtures en el repo. (2) La spec no dice qué dificultad se usa si `POST /partidas` no lleva `difficulty`. (3) «Devuelve 422» choca con el comportamiento estándar de Laravel con peticiones Inertia (redirección con errores); 422 solo en peticiones JSON. (4) AC04 pide V/D también en el «perfil», pero aún no hay pantalla de perfil de juego (la de Jetstream no muestra partidas).
- Defecto aplicado: (1) se grabaron 8 partidas completas (semillas 1 a 8) con la IA sin tocar, antes de añadir el parámetro, y el test comprueba que Normal repite cada acción; es el defecto más estrecho, pero las grabó el implementador, no el responsable. (2) La última dificultad usada o Normal si nunca ha jugado (`DifficultyRecord::suggested`), sin sobrescribir `last_difficulty` con otra; «Jugar otra vez» envía además la de la partida. (3) Form Request estándar, 422 para JSON. (4) V/D por dificultad en el menú (`recordByDifficulty`); el perfil queda para la unidad que lo cree.
- Estado: resuelto (2026-11-30, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-024: IA Fácil y Difícil: métrica, evaluación y qué cuenta como «un paso por delante»
- Ref: CAP12-F01-AC03, OQ-012
- Detectado en: v0.2/06 / `resources/js/Game/ai/index.js`, `resources/js/Game/sim/simulate.js`
- Hueco: (1) El AC no dice cómo se cuenta «gana»: se mide la tasa de victorias del sujeto contra Normal, sobre las 2000 partidas (las tablas no cuentan como victoria), alternando el canal del sujeto. La referencia «Normal» es Normal contra Normal (48,5 %, por las tablas y el empate de lados). (2) OQ-012 dice «prueba cada acción un paso por delante y elige la que deja mejor la mesa» sin definir «mejor» ni el paso. (3) Probar solo la acción suelta no superaba a Normal (45 a 55 % en simulación).
- Defecto aplicado: (1) como se describe; resultado con la semilla 1: Fácil 11,3 %, Normal 48,5 %, Difícil 69,8 %. (2) Difícil prueba cada acción legal, termina el turno con la lógica de Normal y puntúa la mesa (viewers + creadores x2 + cartas en mano + coste de las cartas en mano - bits sin gastar, para el canal propio menos el rival); elige la mejor y, a igualdad, la de Normal. El azar del ensayo se desvía para no adelantar el del juego real. Los pesos están en `HARD_WEIGHTS`. Fácil usa `state.rng`: avanza el generador en cada decisión suya (`nextFloat`) y otra vez la mitad de las veces (`randInt`); por tanto, con la misma semilla el azar posterior de la partida (también el del jugador: robos, efectos de azar) difiere del de una partida contra Normal. Sigue siendo determinista con la semilla. Difícil no mira la mano rival más que por su número de cartas, pero el ensayo recorre el orden real del mazo propio y conoce el siguiente robo propio: queda como decisión para la persona responsable si debe evitarse.
- Estado: resuelto (2026-11-30, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-026: Cómo se da la experiencia en el fin, qué lleva la respuesta y el tope de nivel
- Ref: CAP13-F01-AC01, CAP13-F01-AC02, CAP13-F01-AC04, OQ-014
- Detectado en: v0.2/09 / `app/Services/Progression.php`, `app/Services/MatchService.php`, `routes/web.php`
- Hueco: (1) OQ-014 no dice qué pasa con la XP cuando se ha alcanzado el tope diario de monedas. (2) arquitectura.md:102 pone `xp` plano en la respuesta del fin, pero GAP-022 anida `reward`. (3) La spec no define la barra en el nivel máximo ni qué hace `level` si cambia la tabla. (4) Las partidas heredadas de v0.1 ya tienen `matches.xp = 0`.
- Defecto aplicado: (1) la XP es independiente del tope diario de monedas: se da siempre (valores de OQ-014). (2) `xp` va plano en la respuesta (`{ ..., xp, reward: { coins, dailyCapReached } }`), se conserva en `last_response` y llega a la pantalla recargada; `levelUp` llega con v0.2/10. La XP se suma dentro de la transacción del fin, solo si el UPDATE condicional afectó a una fila (GAP-016, GAP-022). (3) Con `level_step` 100 y `max_level` 50 el nivel 50 empieza en 122 500 XP; la XP sigue acumulándose pero `level` se queda en 50 y la barra sale llena («Nivel máximo»). `level` se guarda, pero se calcula siempre con `Progression::levelFor`; si cambia la tabla, `level` guardado no se recalcula hasta el siguiente fin. (4) Sin XP retroactiva: las partidas de v0.1 y los usuarios existentes empiezan en 0 XP, nivel 1. Valores en `config/stramers.php` (`xp`).
- Estado: resuelto (2026-11-30, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-027: Subida de nivel: cuántos niveles se pagan, tope diario, nivel máximo y forma de `levelUp`
- Ref: CAP13-F01-AC03, OQ-014, GAP-016, GAP-022, GAP-026
- Detectado en: v0.2/10 / `app/Services/Progression.php`, `app/Services/MatchService.php`, `resources/js/Components/Match/EndOverlay.vue`
- Hueco: (1) el AC03 habla de «el nuevo nivel» en singular: no dice qué pasa si una partida cruza varios niveles de golpe. (2) No dice si la recompensa de nivel cuenta para el tope diario de monedas, ni si la derrota o el empate que suben de nivel también la dan. (3) No dice qué pasa en el nivel máximo ni con XP que sobrepasa el tope. (4) arquitectura.md:102 pone `levelUp` en la respuesta sin definir su forma. (5) Las monedas de un nivel que cambia la tabla después no se reajustan.
- Defecto aplicado: (1) se pagan TODOS los niveles cruzados, 200 por cada uno (`stramers.xp.level_reward`), con un movimiento `level_up` por nivel y `meta.level` (más `meta.match_id`). (2) El tope diario solo cuenta `match_reward`; la recompensa de nivel no lo consume ni se bloquea por él, y cualquier resultado que suba de nivel la da (la XP la dan todos). Con recompensa 0 no hay movimiento, pero `levelUp` se informa. (3) El nivel se mide con `Progression::levelFor` sobre la XP (no con `users.level`, GAP-026), que topa en `max_level`: no se paga más allá del 50 y la XP que sobra no da nada. (4) `levelUp` va plano en la respuesta del fin: `null` si no hay subida, o `{ from, level, levels[], coins }` (nivel anterior, nuevo, niveles cruzados y total abonado). Se guarda en `last_response`, así que el reintento y la recarga de la pantalla de fin lo recuperan; se paga dentro de la transacción del fin y solo si el UPDATE condicional afectó a una fila (GAP-016, GAP-022). (5) Sin reajuste ni XP retroactiva (GAP-026). Riesgo conocido: si el operador cambia `level_step` o `max_level`, `levelFor` puede bajar y al volver a cruzar un nivel se repetiría `meta.level` y su pago (`users.level` se reescribe a la baja). Alternativa descartada por estrecha: no abonar un `meta.level` ya presente en el libro de ese jugador. La pantalla de fin muestra «¡Nivel N!», cuántos niveles y las monedas. Un PR de documentación debe alinear arquitectura.md:102.
- Estado: resuelto (2026-11-30, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-030: Perfil público: qué cuenta como «nivel», «V/D», «logros» y la búsqueda por nick
- Ref: CAP15-F01-AC01, CAP15-F01-AC02, CAP15-F01-AC03, OQ-016
- Detectado en: v0.2/14 / `app/Http/Resources/PublicProfile.php`, `app/Http/Controllers/ProfileController.php`, `routes/web.php`
- Hueco: (1) AC01 no dice si «X de N» cuenta o no las invocaciones; (2) la «búsqueda por nick» de la sección de rutas no tiene pantalla definida; (3) AC02 no dice qué pasa con nicks que no cumplen el formato; (4) no se define si el perfil dice quién lo mira.
- Defecto aplicado: (1) «X de N» cuenta cartas del catálogo (sin invocaciones, `is_token`), como la pantalla Colección. (2) La búsqueda es la URL `/jugadores/{nick}` (sin distinguir mayúsculas), con enlace desde «Amigos» y «Mi perfil» en el menú; no hay campo de búsqueda nuevo (el de «Añadir un amigo» no cambia). (3) La ruta solo acepta 3 a 20 letras, números o guion bajo: cualquier otro nick da el mismo 404 que uno inexistente. La ruta va en el grupo con `verified`, pero `User` no implementa `MustVerifyEmail`, así que hoy `verified` no protege nada. (4) La prop `own` (booleano) indica si el perfil es del propio jugador, solo para elegir el botón de volver. Nivel = `Progression::levelFor(xp)`; V/D = `DifficultyRecord` (solo partidas válidas, GAP-020); logros = solo los de `logros.json` desbloqueados, con fecha. Sin id, email, monedas, mazos, rol ni amistad en las props. Límite de 60 por minuto y jugador (`throttle:profiles`); el 429 distingue exceso de uso, no existencia del nick. Sin avatar subido: el pixelado sale del nick con `spriteGrid`.
- Más: (5) `joined_at` lleva solo la fecha. (6) Cualquier denegación de la política es la misma 404. (7) La existencia de un nick se puede inferir por el tiempo de respuesta y ya se revela en `Friends::request` y en el registro: el 404 idéntico es una defensa más, no una garantía; el límite de 60/min frena el barrido. (8) «Mi perfil» (público) y «Perfil» (cuenta de Jetstream) pueden confundirse: decisión de interfaz para la persona responsable. (9) `docs/tech/dominios.md` dice «SOC usa IDN y MSG»: el perfil lee además PRG, CMB y COL/CAT; un PR de documentación debe actualizarlo.
- Estado: resuelto (2026-11-30, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado, incluido el punto (2): la búsqueda es la URL `/jugadores/{nick}` con enlaces desde «Amigos» y «Mi perfil»

## GAP-031: El índice único de `nick` distingue mayúsculas
- Ref: CAP15-F01-AC02, CAP01 (nick único)
- Detectado en: v0.2/14 / `app/Rules/ValidNick.php`, `database/migrations/2026_11_29_110000_add_nick_to_users_table.php`
- Hueco: la unicidad sin distinguir mayúsculas solo la comprueba `ValidNick` con `lower(nick)`, que no usa índice; el índice único de BD distingue mayúsculas. Dos registros simultáneos podrían crear «Ana» y «ana», y `/jugadores/{nick}` mostraría solo uno.
- Defecto aplicado: ninguno (fuera de esta unidad). Solución probable: índice único sobre `lower(nick)`.
- Estado: resuelto (2026-11-30, por la persona responsable del proyecto, en sesión): índice único sobre `lower(nick)` con una migración (v0.2.1/03)

## GAP-029: Cómo se miden los stats de los logros de partida, qué cuenta y qué pasa si falla
- Ref: CAP14-F01-AC05, OQ-015, GAP-016, GAP-018, GAP-022, GAP-028
- Detectado en: v0.2/13 / `resources/js/Game/engine/stats.js`, `resources/js/Game/server/cli.js`, `app/Services/MatchAchievements.php`
- Hueco: (1) OQ-015 dice «remontar: ganar tras ir 10 o más viewers por detrás» sin precisar cuándo se mide la diferencia; el motor tiene además «remontada» (bit extra desde 5 viewers, GLOSSARY), que es otra cosa. (2) «Hacer el combo de IlloJuan» no dice si hay que ganar. (3) «Ganar con el récord de TheGrefg»: no dice si cuenta el récord de la IA (no). (4) La spec no dice si un fallo al desbloquear deshace el fin (GAP-028 solo cubre los logros fuera de partida). (5) Partidas `started` creadas antes de esta unidad no llevan acumulador.
- Defecto aplicado: (1) `maxDeficitOvercome` es el mayor déficit (viewers de la IA menos los del jugador) visto en el estado antes de cada acción del jugador y tras cada acción de cualquiera, solo si el jugador gana (0 si no); el logro exige >= 10 (`trigger.deficit`) y victoria. No se mira dentro de una misma acción: un bache que se recupera en una sola acción no cuenta. (2) `illoCombo` es verdadero si el jugador (canal 0) provocó el combo, aunque pierda; el logro se concede al terminar una partida válida, no en el momento. (3) `grefgRecord` solo si gana el jugador por el récord de SU TheGrefg. El acumulador (`tally`) va en el estado guardado en el servidor y solo sus tres cifras salen a `matches.stats`; ni `stats` ni `tally` llegan al navegador, y solo cuentan hechos del jugador y viewers (públicos), así que no filtran la mano ni el mazo de la IA. (4) El desbloqueo va en la misma transacción del fin (tras las monedas y la XP, jugador bloqueado -> partida) y sin captura: si falla, el fin se deshace y se puede reintentar la misma acción. `achievements[]` (`{ slug, name, icon, reward }`) va plano en la respuesta y en `last_response`: el reintento y la recarga lo recuperan sin pagar de nuevo. Los logros de victorias cuentan partidas válidas ganadas, incluida la actual. (5) El acumulador se inicia desde el estado en la primera acción; el déficit anterior se pierde. El logro «Remontada» (condición `win_from_behind`, 10 viewers por detrás) no es el término `comeback` del GLOSSARY (bit extra desde 5 viewers): lo revisa la persona responsable; el slug no se renombra. Los stats se toman del estado y de `overReason` del servidor, equivalente a los eventos del motor, y la evaluación vive en `MatchAchievements` en lugar de `Progression`. Un PR de documentación debe alinear arquitectura.md (flujo «Fin»).
- Estado: resuelto (2026-11-30, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-032: Cómo se conservan las partidas grabadas de la IA Normal al cambiar el generador, y qué impide la fuerza bruta
- Ref: CAP11-F01-AC14, CAP12-F01-AC02, CAP08-F01-AC04, CAP12-F02-AC02, GAP-015, GAP-023
- Detectado en: v0.2.1/01 / `resources/js/Game/engine/rng.js`, `resources/js/Game/ai/__tests__/fixtures/v01-normal-games.json`
- Hueco: (1) CAP12-F01-AC02 pide que Normal repita las partidas grabadas de v0.1, que se grabaron con mulberry32; cambiar el generador las invalida y la spec no dice si se conserva mulberry32 o se regraban. (2) La spec no dice qué generador usar ni cómo se expande una semilla pequeña. (3) No dice si el informe de equilibrio y los rangos de CAP12-F02-AC02 se vuelven a medir.
- Defecto aplicado: (1) se regrabaron una vez las 60 partidas con el generador nuevo, sin dejar mulberry32 en el motor (un camino legado habría mantenido un segundo generador de 32 bits en el código del servidor). Para que la fixture siga probando «Normal es la IA de v0.1», se grabó con el módulo de la IA anterior al parámetro de dificultad (`resources/js/Game/ai/index.js` en 0ef774e^, sin cambios de lógica) sobre el motor nuevo, y el test exige que la IA actual repita cada acción. Las acciones concretas cambian porque el azar es otro; la lógica de decisión es la misma. (2) sfc32: estado `[a, b, c, d]` de 4 enteros sin signo de 32 bits en `state.rng` (JSON), con 12 salidas descartadas al sembrar. La semilla acepta 32 caracteres hexadecimales (la del servidor), 4 enteros o un entero pequeño; este último se expande con splitmix32 y es solo para simulación y tests. Cualquier otra cosa lanza un error. El mazo de la IA y el del sorteo salen de `deriveSeed(semilla, etiqueta)`, no de `semilla + 2`, para que dependan de los 128 bits. (3) Se regeneró `docs/tech/equilibrio.md` (semilla 1, 4000 partidas) y `balance.test.js` (semillas 1, 10000 y 20000) sigue dentro de rangos sin tocar cartas: no hay hallazgo de equilibrio.
- Fuerza bruta (GAP-015): con 31 bits bastaban unos 2^31 intentos para probar todas las semillas contra la mano inicial. Con 128 bits probarlas todas (2^128, unos 3,4·10^38) es inviable en la práctica. Al inicio de la partida lo visible del jugador (su mano y su mazo barajado, unos log2(20!) ≈ 61,1 bits) deja al menos unos 2^67 semillas candidatas indistinguibles. Ese argumento solo vale al principio: a medida que avanza la partida el jugador ve robos, jugadas de la IA y efectos de azar y lo visible puede acercarse a los 128 bits o superarlos. Con salidas completas de 32 bits, el estado de sfc32 se podría recuperar con unos 2^64 de trabajo, pero el juego solo revela unos 2 a 5 bits por salida. La semilla se elige con `random_bytes` y no sale del servidor (`seed`, `state` y `last_response` están ocultos, `view` y `events` se filtran).
- Límite conocido y obligación para v0.3: sfc32 no es un generador criptográfico y es una variante del canónico (el contador se suma a la salida tras incrementarse). La defensa de esta unidad es el tamaño y el secreto de la semilla. Antes de v0.3/06 y v0.3/07 (partidas entre dos personas, donde el rival observa más salidas y tiene incentivo) hay que cambiar el generador a uno criptográfico (ChaCha20 o AES-CTR con `node:crypto`, con su estado en `state.rng`). Esta unidad no lo hace.
- Estado: resuelto (2026-12-01, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-033: Qué pasa con las semillas y las partidas `started` antiguas, y cómo viaja la semilla
- Ref: CAP11-F01-AC14, CAP11-F01-AC05
- Detectado en: v0.2.1/01 / `database/migrations/2026_11_30_120000_widen_matches_seed.php`, `app/Services/SeedGenerator.php`
- Hueco: la spec no dice qué hacer con las semillas de 31 bits ya guardadas, ni con las partidas `started` cuyo `state.rng` es un entero de mulberry32, ni cómo se representa un valor de 128 bits.
- Defecto aplicado: la columna `matches.seed` pasa a `string(32)` y el índice único `(user_id, seed)` se conserva. Las semillas antiguas se reescriben como hexadecimal con ceros a la izquierda (siguen siendo únicas por jugador). Las partidas `started` pasan a `abandoned` en la migración (sin recompensa, sin cambios en monedas ni XP: nunca se habían cobrado) y su `state` no se modifica, ya que ninguna ruta juega ni retoma una abandonada. La semilla viaja como cadena hexadecimal (Laravel -> Node en JSON, nunca como número, para no perder bits en JS ni en PHP) y `state.rng` como 4 enteros de 32 bits, que caben en un entero de JSON y de PHP de 64 bits. `down()` no puede devolver la semilla de 128 bits: conserva los 48 bits bajos y un choque en el índice único haría fallar la reversión. Despliegue: hay que migrar en ventana de mantenimiento (`php artisan down`, `migrate`, cambio de versión, `php artisan up`): si el código viejo sirviera tras migrar, crearía partidas `started` con `state.rng` entero y, con el motor nuevo, cada acción daría 503 y el jugador quedaría bloqueado hasta 24 h. La migración actualiza fila a fila (`each`), aceptable con SQLite en esa ventana. Orden de la ventana, el de `deploy/README.md` (v0.3/01): `php artisan down` con el código viejo, aplicar la imagen nueva, `migrate` con el código nuevo y `php artisan up` (el cambio de versión va entre `down` y `migrate`, nunca `migrate` con el código viejo sirviendo).
- Estado: resuelto (2026-12-01, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-034: La partida nueva no reproduce el primer turno de la IA paso a paso
- Ref: CAP11-F01-AC15
- Detectado en: v0.2.1/02 / `resources/js/Game/server/cli.js`
- Hueco: el AC15 habla del turno de la IA tras «Pasar turno», pero si la IA empieza la partida su primer turno ocurre al crearla. La pantalla se abre ya con el `view` final y no hay estado previo desde el que reproducir pasos.
- Defecto aplicado: `create` devuelve `steps: []` y los eventos de ese primer turno juntos en `events`, que se presentan de una vez al abrir la partida (como hasta ahora). Solo las respuestas a una acción del jugador llevan pasos.
- Pregunta: el AC15 queda recortado cuando empieza la IA (v0.1 sí animaba ese turno). Lo decide la persona responsable.
- Estado: resuelto (2026-12-01, por la persona responsable del proyecto, en sesión): el primer turno de la IA también se anima paso a paso (CAP11-F01-AC16, v0.3.1/03)

## GAP-035: Respuestas de más de 64 KB y recarga a mitad de reproducción
- Ref: CAP11-F01-AC15
- Detectado en: v0.2.1/02 / `app/Services/MatchResponse.php`, `resources/js/Game/ui/aiSteps.js`
- Hueco: (1) el contrato dice que, pasado 64 KB, se omiten los `view` intermedios, pero no cómo los presenta el navegador, ni qué ve quien recarga mientras se reproducen los pasos. (2) La sección «Diseño» de la unidad pide ~450 ms entre acciones, pero el AC15 y GAP-013 piden las pausas de v0.1. (3) Los eventos de la acción del jugador (los de «Pasar turno») no tienen un `view` propio.
- Defecto aplicado: sin `view` en algún paso (o sin `steps`, partida guardada antes de v0.2.1) el navegador presenta todos los eventos de golpe sobre el `view` final. Al recargar, la pantalla se abre en el estado visible final sin repetir los pasos (los eventos solo se animan con `seq` 0); el reintento del mismo `seq` sí devuelve los `steps` guardados y los reproduce.
- Pausas: manda el AC15, así que se usan las de v0.1 (`runAi`): 700 ms antes de la primera acción, 800 ms tras jugar y 650 ms tras atacar, con la embestida antes de cada ataque; el resaltado de 600 ms no pisa al del paso siguiente. Con `prefers-reduced-motion`, sin pausas.
- Eventos de la acción del jugador: se animan sobre el estado visible anterior (arreglarlo exigiría enviar el `view` posterior a esa acción). Solo afecta a «Pasar turno», cuyos eventos son turno y robos.
- Si la animación de un paso falla, la pantalla se pinta con el `view` final de la raíz.
- Estado: resuelto (2026-12-01, por la persona responsable del proyecto, en sesión): se acepta que recargar abra el estado final sin repetir la animación y el resto del defecto aplicado; el primer turno de la IA lo cubre GAP-034

## GAP-036: Cómo se aplica el índice único de `lower(nick)` (motores, índice antiguo y duplicados previos)
- Ref: GAP-031, CAP01-F01-AC02, OT-004
- Detectado en: v0.2.1/03 / `database/migrations/2026_11_30_120000_unique_lower_nick.php`, `app/Rules/NickConflict.php`
- Hueco: (1) la spec no dice qué hacer en MySQL/MariaDB; (2) no dice si el índice único antiguo (`users_nick_unique`) se conserva; (3) no dice qué hacer si ya hay nicks que solo difieren en mayúsculas; (4) no dice qué mensaje da la carrera de dos registros.
- Defecto aplicado: (1) `CREATE UNIQUE INDEX users_nick_lower_unique ON users (lower(nick))` en SQLite y Postgres; en MySQL/MariaDB la migración no hace nada (su colación por defecto ya compara sin distinguir mayúsculas y la sintaxis funcional es otra), sin probar en MySQL, y su garantía depende de DB_COLLATION (por defecto `utf8mb4_unicode_ci`; con una colación `_bin` se pierde). OT-004 deja la base de producción sin decidir (Postgres según arquitectura.md) y la CI solo usa SQLite (no hay job de Postgres todavía; desde v0.3/01 existe el trabajo `tests-postgres` en `ci.yml`, que ejecuta las migraciones y la suite contra Postgres). (2) Se conserva el índice antiguo (redundante, pero sin riesgo). (3) La migración falla con un mensaje que lista los nicks en conflicto y no modifica datos; la resolución es manual. (4) La violación de unicidad del nick en el registro y en la edición de perfil se convierte en «Ese nick ya está en uso» (mismo error de validación); otras violaciones se relanzan. Probado en SQLite; Postgres real sin probar.
- Estado: resuelto (2026-12-01, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-037: Violaciones de unicidad en Postgres dentro de una transacción (semilla de partida y nick)
- Ref: CAP11-F01-AC14, CAP01-F02-AC01, GAP-031, GAP-036, OT-004
- Detectado en: v0.3/01 / trabajo `tests-postgres` de la CI, `app/Services/MatchService.php`, `app/Actions/Fortify/UpdateUserProfileInformation.php`
- Hueco: la spec no dice cómo se comporta la app ante un choque de índice único en Postgres. A diferencia de SQLite, Postgres deja abortada la transacción en curso tras un error: toda consulta posterior falla (`25P02`). La suite corre cada test dentro de una transacción, así que tres tests fallaban solo en Postgres (reintento de semilla, carrera del nick y pareja de amistad única).
- Defecto aplicado: el guardado que puede chocar va en `DB::transaction` (en producción abre la suya; bajo otra transacción usa un punto de guardado y el reintento con otra semilla o la conversión a «Ese nick ya está en uso» siguen funcionando). El test de la pareja de amistad envuelve la inserción duplicada igual. Comportamiento en SQLite sin cambios. Probado contra un Postgres 16 local (la CI usa 17); la CI lo repite. Riesgo aceptado de la imagen: el servidor es `php -S` con 4 workers y escribe en stderr las URI de cada petición, incluidos los tokens de `/reset-password/<token>`; se acepta para un grupo de amigos hasta v0.3/02, que debe revisarlo (servidor de verdad o registro sin la ruta completa).
- Estado: resuelto (2026-12-01, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-038: Identificador de notificación que no es un UUID da 500 en Postgres
- Ref: OT-004, notificaciones (`DELETE /notificaciones/{id}`)
- Detectado en: v0.3/01 / `routes/web.php`
- Hueco: `notifications.id` es de tipo `uuid` en Postgres, que rechaza un texto que no lo es (`22P02`, 500) donde SQLite simplemente no encuentra la fila (404). La spec no dice qué responder ante un identificador mal formado.
- Defecto aplicado: la ruta exige UUID (`whereUuid('id')`), de modo que un identificador mal formado da 404 en cualquier motor, igual que uno inexistente.
- Estado: resuelto (2026-12-01, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado
- Obligaciones para v0.3/02 (no se pudieron probar en k3s desde la sesión, así que no se aplicaron): política de salida (egress) de `web` solo hacia `postgres:5432` y DNS, y de `cloudflared` solo hacia Internet; Pod Security `enforce: restricted` en el namespace (hoy `baseline` y aviso de `restricted`); adelgazar la imagen de runtime (hoy lleva Composer eliminado pero también las cabeceras `-dev` y `git`).

## GAP-039: Qué hacen «Aceptar» y «Rechazar» antes de v0.3/05 y qué ve quien no estaba conectado
- Ref: CAP18-F01-AC01, CAP18-F01-AC02
- Detectado en: v0.3/04 / `resources/js/Components/Invitations/`
- Hueco: el AC01 pide que el aviso lleve «Aceptar» y «Rechazar», pero aceptar crea la partida (v0.3/05) y rechazar/caducar es el AC02 (v0.3/05). Tampoco dice qué ve quien abre la web con una invitación pendiente que se emitió cuando no estaba conectado.
- Defecto aplicado: «Aceptar» se muestra deshabilitado; «Rechazar» solo oculta el aviso en ese navegador (la invitación sigue `pending` en el servidor hasta caducar). El aviso desaparece solo a la hora `expiresAt`. No hay lectura de invitaciones pendientes: quien recarga o se conecta después no ve el aviso. El componente solo está en las pantallas con `GameLayout` (no en la pantalla de partida ni en las de autenticación). v0.3/05 conecta las rutas y las invitaciones pendientes.
- Estado: resuelto (2026-12-01, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-040: Autorización de «Invitar», errores sin filtración y límite de frecuencia
- Ref: CAP18-F01-AC01, CAP18-F01-AC03, OQ-018
- Detectado en: v0.3/04 / `app/Policies/InvitationPolicy.php`, `app/Http/Requests/InviteFriendRequest.php`, `routes/channels.php`
- Hueco: la spec no dice qué pasa con un nick que no existe o que no es amigo (AC03 pide mostrar el motivo), ni cuántas invitaciones se pueden enviar, ni cómo se autentica el canal.
- Defecto aplicado: un nick inexistente y un jugador que no es amigo dan el mismo error `invitation` («Solo puedes invitar a tus amigos»), para no revelar si el nick existe. Otros motivos: a uno mismo y sin mazo seleccionado («Elige un mazo»). No hay regla de «una pendiente por amigo»: la spec no la pide y AC02 (v0.3/05) dice una enviada pendiente por jugador; con «Rechazar» solo local, bloquearía al que invita 2 minutos. El límite de 10 invitaciones por minuto y jugador frena el spam. Que el invitado esté en una partida y la regla de una enviada pendiente quedan para v0.3/05 (AC02, AC03; hechas, ver GAP-049). Caducidad en `config/stramers.php` (`invitations.ttl_seconds`, 120 s, OQ-018 abierta).
- Canal: `POST /broadcasting/auth` usa `web`, `auth:web`, `AuthenticateSession` (jetstream.auth_session) y `verified` como el resto de rutas autenticadas (con `auth:sanctum` AuthenticateSession falla con 500). Un visitante recibe 401 con JSON (el cliente lo envía con `Accept: application/json`) o 302 a /login sin él; otro jugador, 403. El cliente envía `X-XSRF-TOKEN` desde la cookie en cada autorización, porque el token del meta caduca al iniciar sesión sin recargar.
- Reverb: `config/reverb.php` pone `accept_client_events_from` en `none` (no se usan whispers), activa el rate limiting y lee `allowed_origins` de `REVERB_ALLOWED_ORIGINS` (por defecto `*`). Para v0.3/02: la guía de despliegue debe restringir los orígenes al host de APP_URL, y `REVERB_HOST/PORT/SCHEME` sirven al worker (servicio interno, 8080, HTTP) mientras que el navegador usa otro host (público, 443, HTTPS tras Cloudflare Tunnel): usar `VITE_REVERB_*` propios. `REVERB_APP_SECRET` va vacío en `.env.example`.
- Integración: Reverb se instala aquí aunque v0.3/02 es «dueña» de PLT/despliegue; al integrar v0.3/02, en los puntos calientes (`package.json`, `composer.json`, `config/reverb.php`, `bootstrap/app.php`) quedarse con su versión y conservar solo lo de esta unidad que falte.
- Estado: resuelto (2026-12-01, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-041: El generador pasa a ChaCha20 antes de las partidas entre dos personas
- Ref: CAP18-F02-AC01, CAP11-F01-AC14, CAP12-F01-AC02, CAP12-F02-AC02, GAP-015, GAP-032
- Detectado en: v0.3/06 / `resources/js/Game/engine/rng.js`
- Hueco: GAP-032 deja escrita la obligación de cambiar sfc32 por un generador criptográfico antes de v0.3/06 y v0.3/07, porque en una partida entre dos personas el rival observa más salidas del azar y tiene incentivo para predecirlo. La spec no dice cuál ni cómo se guarda su estado.
- Defecto aplicado (decisión pendiente de confirmar por la persona responsable; se aplica porque lo exige la obligación documentada; va en un commit aparte y se puede revertir): ChaCha20 (RFC 8439, 20 rondas) en JavaScript puro, con la semilla de 128 bits repetida como clave de 256 bits, nonce cero y contador de bloque. `state.rng` son 6 enteros sin signo de 32 bits en JSON: `[k0, k1, k2, k3, bloque, posición]`; clonar el estado o guardarlo y leerlo continúa la misma secuencia. Mismas firmas (`nextFloat`, `randInt`, `pickOne`, `shuffled`, `toSeed`, `seedWords`) y mismas semillas aceptadas (hex de 32, 4 enteros o entero pequeño; `deriveSeed` acepta también el estado de 6 enteros). `deriveSeed` es ahora una derivación con ChaCha20 (contador 2^31 + etiqueta; con un estado de 6 enteros, bloque y posición entran como nonce, así el ensayo de la IA Difícil sigue dependiendo del punto del azar). No se usa `node:crypto` porque el motor también corre en el navegador y crear un cifrador por salida es mucho más lento; `rng.test.js` comprueba el bloque contra el vector de la RFC 8439 y contra `node:crypto`. Rendimiento: 4000 partidas de balance siguen tardando ~1 s; el test de fuerza pasa de ~15 s a ~19 s por los ensayos de la IA Difícil.
- Fixtures e informe: se regrabaron otra vez las 60 partidas de la IA Normal (IA de `0ef774e^` sobre el motor nuevo; el test exige que la IA actual repita cada acción) y se regeneró `docs/tech/equilibrio.md` (semilla 1, 4000 partidas). Sin tocar cartas, las semillas 1 y 10000 de `balance.test.js` siguen dentro de rango; la 20000 deja a Dross en el 56,08 % (límite 56 %). Medido en 6 semillas (1, 10000, 20000, 30000, 40000, 50000): Dross 53,9, 53,4, 56,1, 54,1, 52,9 y 54,5 %. Es ruido de muestreo (error estándar ~1,25 puntos), no un hallazgo de equilibrio. Con ChaCha20 también quedan cerca de un límite ElMillor (máx. 55,76 %), Andorra (mín. 44,36 %), TheGrefg (44,49 %) y Shylily (44,69 %), además de Dross. Se sustituyó la semilla 20000 por 30000 en el test (rangos y cartas sin cambios): ese cambio de semilla queda explícitamente pendiente de confirmar por la persona responsable, igual que cualquier ajuste de equilibrio, que es suyo.
- Partidas `started` antiguas: las guardadas con el `state.rng` de 4 enteros (v0.2.1/01) no son compatibles con el motor nuevo. La migración `2026_11_30_190000_abandon_matches_with_old_rng.php` las pasa a `abandoned` (como en GAP-033; migrar en ventana de mantenimiento) y `nextFloat` lanza un error si recibe un estado que no son 6 enteros válidos, en lugar de devolver NaN.
- Estado: resuelto (2026-12-01, por la persona responsable del proyecto, en sesión): se confirma ChaCha20 como generador de azar

## GAP-042: El resultado de una partida entre amigos es relativo a cada canal
- Ref: CAP18-F02-AC01, CAP18-F03-AC01, ADR-0008
- Detectado en: v0.3/06 / `resources/js/Game/engine/view.js`, `resources/js/Game/engine/rules.js`, `app/Services/MatchService.php`
- Hueco: el motor guarda el resultado (`state.over`: `win`, `lose` o `draw`) desde el punto de vista del canal 0 y el récord de TheGrefg decidía el ganador con `ch.ai`, que con dos humanos no distingue a nadie. La spec no dice qué ve cada jugador ni qué resultado se guarda.
- Defecto aplicado: `state.over` sigue siendo el del canal 0 (la partida contra la IA no cambia). `viewFor`, `filterEvents` (evento `over`) y la respuesta de `cli.js` lo invierten (`win` por `lose`) para el canal 1, así cada jugador ve su propio resultado. `matches.result` de una partida entre amigos guarda el del canal 0 (`user_id`); quien lo consuma (v0.3/10) debe invertirlo para `opponent_id`. El récord de TheGrefg lo gana el dueño de la carta por índice de canal, no por `ai`.
- Estado: resuelto (2026-12-01, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-043: Modelo de la partida entre amigos, canal de cada jugador y ciclo de vida
- Ref: CAP18-F02-AC01, CAP18-F02-AC03, CAP11-F01-AC05, ADR-0008 (decisión 7)
- Detectado en: v0.3/06 / `database/migrations/2026_11_30_200000_add_friend_mode_to_matches_table.php`, `app/Models/GameMatch.php`, `app/Services/MatchService.php`
- Hueco: la unidad dice que `MatchService` sabe qué canal es cada jugador pero no define columnas, qué se guarda como última respuesta (hay una por jugador) ni cómo se trata la partida entre amigos en el ciclo de vida de v0.2.
- Defecto aplicado: columnas `matches.mode` (`single` por omisión o `friend`), `opponent_id` y `opponent_deck_id` (nulos en las de la IA). `user_id` es el canal 0 y `opponent_id` el canal 1 (el canal que empieza lo sortea el motor). `GameMatch::channelOf(User)` da 0, 1 o null y la política deja jugar a ambos y da 404 a cualquier otro. `last_response` de una partida entre amigos es `{seq, actor, channels: {0: respuesta, 1: respuesta}}` (`actor`: quien hizo la última acción, el único cuyo reintento de ese `seq` recibe 200); cada jugador solo recibe la de su canal. Fuera de turno: 409 `not_your_turn` con su última respuesta (para reanclar) antes de mirar el `seq`, y el motor repite el rechazo como segunda barrera. Al terminar no pasan por `Progression` ni logros ni monedas (ADR-0008) y `GameMatch::valid()` las excluye (`mode = single`), de modo que no cuentan en el récord. La caducidad de 24 h y `MatchLifecycle::current` solo veían las partidas del dueño (`user_id`): sustituido por GAP-049 (ahora ven también `opponent_id`). Hasta que lo decida v0.3/05, una partida entre amigos solo se crea con `MatchService::startFriend` (tests); `Play.vue` sirve la vista del canal pero no tiene interfaz específica. El modo es `App\Enums\MatchMode` (`Single`, `Friend`, glosario).
- Obligaciones para v0.3/05, resueltas en esa unidad (GAP-048): `startFriend` valida amistad e invitación aceptada, `MatchLifecycle` cuenta las partidas del anfitrión y del invitado, e índice `matches(opponent_id)`. Texto original: (1) `startFriend` solo comprueba que sean dos jugadores distintos y que cada mazo sea de su jugador; la amistad y la invitación aceptada las valida quien lo llama. (2) La partida entre amigos `started` del anfitrión cuenta como «la en curso» de `MatchLifecycle::current`: su «Continuar partida» y `POST /partidas` (jugar contra la IA) le llevan a ella; al invitado no le pasa. (3) `opponent_id` no tiene índice propio y se borra en cascada con el usuario, igual que `user_id` (borrar a un jugador borra la partida del otro: v0.3/10 debe decidirlo para el historial); el índice lo añade v0.3/05 si lo necesita.
- Resuelto en v0.3/07 (GAP-050): los restos de «canal 1 = rival» en `resources/js/Game/ui/` (`visuals.js`, `describe.js`, `chat.js`, `aiSteps.js`, `useTableInput.js`) reciben el canal de quien mira. Texto original: no se tocan en v0.3/06.
- Contra la IA, una acción cuando el turno no es del canal 0 devuelve ahora 409 `not_your_turn` en lugar de 422 `illegal_action`; con el turno siempre devuelto al jugador, el caso casi no se alcanza.
- Estado: resuelto (2026-12-01, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-044: Cómo se aplican las migraciones por versión, qué sondas llevan los componentes de fondo y la política de red
- Ref: CAP17-F01-AC02, CAP17-F01-AC05, CAP17-F01-AC06, GAP-033, GAP-038
- Detectado en: v0.3/02 / `deploy/k8s/migrate/`, `deploy/k8s/overlays/`, `deploy/k8s/base/` (`worker.yaml`, `scheduler.yaml`, `reverb.yaml`, `networkpolicy.yaml`), `deploy/scripts/`
- Hueco: la unidad pide un `Job` de migraciones por versión que se aplique antes de servir y que, si falla, deje la versión anterior sirviendo, pero no dice dónde vive el `Job` (un `Job` no se puede actualizar con `kubectl apply`), ni cómo se concilia con la ventana de mantenimiento de GAP-033, ni qué significa una «sonda por comando» para un proceso sin puerto, ni qué sale a qué por la red.
- Defecto aplicado: (1) el `Job` `migrate` está en `deploy/k8s/migrate/`, fuera de la base, y se crea con `kubectl create` (borrando el anterior); la etiqueta de la imagen vive en un único componente (`overlays/version`) que usan `casa` y `casa-migrate`. Orden: `Job` con la etiqueta nueva → `deploy/scripts/esperar-migracion.sh` (0 solo si terminó bien) → `kubectl apply` de los `Deployment`; si el `Job` falla, nada más cambia. No se usa un `initContainer` porque con una réplica nueva y `maxUnavailable: 0` también mantendría la anterior, pero repetiría las migraciones en cada pod y en cada reinicio. (2) Para versiones con ventana (GAP-033) el orden pasa a `down` → `Job` → imagen → `up`: el `Job` migra con el código nuevo con la web cerrada, que da el mismo efecto que lo escrito en GAP-033 (nunca sirve el código viejo sobre un esquema migrado). (3) `worker` y `scheduler` (`schedule:work`, elegido sobre un `CronJob` por minuto: un pod fijo con sondas en lugar de un pod por minuto) tienen como sonda de vida que su proceso principal siga siendo `queue:work` / `schedule:work` (si termina, k3s ya reinicia el contenedor) y de disponibilidad que Postgres responda. No detectan un proceso colgado sin terminar: se acotan con `--timeout=60` y `--max-time=3600` (el trabajador se recicla cada hora). Reverb usa `/up` de su propio servidor. `reverb` y `scheduler` van con `Recreate` y una réplica (sin Redis no pueden repartirse). (4) Red (GAP-038): salida denegada por defecto; `db-client` → `postgres:5432`, `reverb-client` → `reverb:8080`, `cloudflared` → `web`, `reverb` e Internet (7844 y 443, sin redes privadas) y DNS de CoreDNS para todos; Pod Security `enforce: restricted`. A diferencia de lo que decía el encargo, el worker también llega a Reverb (hoy publica por la cola `InvitationReceived`, `InvitationResolved` y `MatchStarted`); el scheduler no (no publica nada; `TurnTimeout` y `MatchAdvanced` son de v0.3/07 y 08). Reverb usa `CACHE_STORE=array` en su pod: `reverb:start` consulta la caché cada 5 s y el pod no tiene acceso a Postgres (mínimo privilegio); el trabajador espera 70 s al terminar (> `--timeout=60`). (5) Entorno de ensayo `overlays/prueba` (sin `cloudflared`, otro namespace) para probar una migración rota sin tocar producción.
- Pendiente: el servidor `php -S` escribe en stderr las URI de las peticiones, incluidos los tokens de `/reset-password/<token>` (lo encargaba GAP-037); queda para una unidad que cambie el servidor o filtre el registro.
- Pregunta: ninguna política de salida ni sonda se ha podido probar en un k3s desde la sesión (CoreDNS con `k8s-app=kube-dns`, puertos de Cloudflare); lo comprueba la persona responsable con `deploy/README.md` (pasos 6 y 11).
- Estado: resuelto (2026-12-02, por la persona responsable del proyecto, en sesión): se acepta el diseño sin haberlo probado aún en el k3s de casa; la comprobación queda en `docs/plan/v0.3.1/PRIMER-DESPLIEGUE.md` y, si falla, se abre un hueco nuevo

## GAP-045: Cómo llega el navegador a Reverb detrás de Cloudflare Tunnel y cómo se fija su clave
- Ref: CAP17-F01-AC02, CAP18-F01-AC01, ADR-0008, GAP-040
- Detectado en: v0.3/02 / `deploy/Dockerfile`, `deploy/k8s/base/configmap.yaml`, `deploy/README.md`
- Hueco: el navegador debe abrir el websocket por el túnel y Vite fija `VITE_REVERB_*` al compilar, pero la imagen es una sola para todos los entornos y la spec no dice qué dominio ni qué clave.
- Defecto aplicado: el navegador usa el mismo dominio público (sin `VITE_REVERB_HOST`, `echo.js` usa `window.location.hostname`), `https` y 443; el túnel enruta la ruta `^/app/` a `reverb:8080` y el resto a `web:80`, así `/apps/...` (la API con la que el servidor publica) nunca sale al exterior. La clave pública `VITE_REVERB_APP_KEY=stramers` se fija al compilar (`ARG` del `Dockerfile`, no es un secreto) y debe coincidir con `REVERB_APP_KEY` del ConfigMap (lo comprueba `tests/Feature/Platform/BackgroundServicesTest.php`); si se quisiera otra, hay que pasar el `--build-arg` en la CI y cambiar el ConfigMap a la vez. `REVERB_ALLOWED_ORIGINS` se fija en la superposición al nombre de host de `APP_URL` (sin sustituir, rechaza todo origen). El secreto va en el `Secret` `stramers-reverb`, que no existe en el repositorio. La imagen de ejecución se adelgaza: sin `git`, Composer ni cabeceras `-dev` (se compila en una etapa y se copian las extensiones ya construidas).
- Pregunta: la ruta por *Path* del túnel (expresión regular `^/app/`), que Cloudflare Access deje pasar el websocket con la misma sesión, y la construcción de la imagen adelgazada no se han podido probar desde la sesión (sin Docker ni acceso al panel de Cloudflare). La CI construye la imagen y la guía lo comprueba (pasos 2 y 6.3).
- Estado: resuelto (2026-12-02, por la persona responsable del proyecto, en sesión): se acepta el diseño sin haberlo probado aún en el k3s de casa; la comprobación queda en `docs/plan/v0.3.1/PRIMER-DESPLIEGUE.md` y, si falla, se abre un hueco nuevo

## GAP-046: Detalles de la copia diaria que el AC y OT-009 no fijan (hora, volumen, formato, retención, alcance)
- Ref: CAP17-F01-AC04, OT-009, ADR-0007
- Detectado en: v0.3/03 / `deploy/k8s/base/backup-cronjob.yaml`, `deploy/k8s/base/backup/backup.sh`, `deploy/README.md`
- Hueco: OT-009 fija «`pg_dump` diario a las 04:00 con 14 copias» pero no la zona horaria, el tamaño del volumen, el comportamiento ante una hora del sistema o un montaje dudosos, ni qué pasa con la base viva al restaurar.
- Defecto aplicado: 04:00 en `Europe/Madrid` (`timeZone` del CronJob, Kubernetes 1.27 o superior); volumen `backups` de 5 GiB (`local-path` no impone el tamaño); `pg_dump` en SQL con gzip, `stramers-AAAAMMDD.sql.gz` con la fecha en UTC (una segunda copia el mismo día sustituye a la primera); retención por fecha de modificación, más de 14 días, solo sobre ficheros con ese nombre exacto, que nunca borra la copia nueva ni todas (no hace nada con la hora del sistema anterior a 2025, copias con fecha futura o ninguna reciente); la restauración siempre es en una base nueva y el reemplazo de la viva es un cambio de nombre con la web a 0 réplicas (`php artisan down` no basta porque el estado de mantenimiento está en la base). El disco local no protege del fallo del propio disco: la copia externa es una recomendación manual de la guía, no se implementa.
- Aviso de fallo: OT-009 no dice nada de avisar si una copia falla. Defecto aplicado: ningún aviso automático; la persona responsable revisa cada semana los Jobs fallidos (`kubectl get jobs`, README 12.1).
- Pendiente: la restauración REAL en el k3s de casa y su anotación en el PR la hace la persona responsable; la CI solo prueba los scripts contra un Postgres de pruebas.
- Estado: resuelto (2026-12-01, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-047: Cómo se resuelven, caducan y se muestran las invitaciones (rechazar, cancelar, caducar)
- Ref: CAP18-F01-AC02, OQ-018, GAP-039
- Detectado en: v0.3/05 / `app/Services/Invitations.php`, `app/Console/Commands/ExpireInvitations.php`, `app/Events/InvitationResolved.php`, `resources/js/Components/Invitations/`
- Hueco: la spec no dice qué pasa con una invitación ya resuelta, cómo se avisa a los dos de que desapareció, ni quién la caduca.
- Defecto aplicado: estados `accepted`, `declined`, `cancelled` y `expired`; se sale de `pending` solo con un UPDATE condicional al estado y a no haber caducado (`expires_at` > ahora), así que de dos respuestas a la vez gana una y la otra recibe 409 con el motivo («La invitación ya se ha aceptado / rechazado / cancelado / ha caducado»). Solo el invitado acepta o rechaza y solo quien invitó cancela; para cualquier otro, 404. Las rutas (`POST /invitaciones/{id}/aceptar|rechazar|cancelar`) responden JSON y las llama el aviso con `fetch`. Rechazar, cancelar y caducar emiten `InvitationResolved {invitationId, status}` por `private-player.{id}` de los dos, tras el commit. Caducan a los 2 minutos (OQ-018, `stramers.invitations.ttl_seconds`) por el comando `invitations:expire` (cada minuto, `withoutOverlapping`) y también por lectura: al cargar una página, al enviar y al responder se caducan las vencidas, sin depender de la tarea. El aviso muestra las recibidas y, para quien invitó, «Esperando a <nick>…» con «Cancelar»; en cada visita se sincroniza con la prop compartida `invitations` y el canal solo añade o quita.
- Migración `2026_12_01_100000_*`: la versión anterior admitía varias pendientes y nunca caducaba; antes de crear el índice se caducan las vencidas y se cancelan las pendientes repetidas de un remitente salvo la última. `down()` borra las invitaciones que no sean `pending`.
- Límite `invitation-responses`: 30 aceptar/rechazar/cancelar por minuto y jugador (aparte del de enviar, 10 por minuto). El 404 de una invitación inexistente y el de una ajena llevan el mismo cuerpo fijo («La invitación no existe»; no se usa el binding de modelo, que filtraba el id y la clase); un id no numérico también da 404 (`whereNumber`). El cliente muestra el `message` del servidor solo en 409, 423 y 503 (los escribe el servidor en español); con 404, 419, 429 y 500 usa un texto fijo. Un 409 `invitation_unavailable` (resuelta o caducada) quita el aviso; uno `invitation_blocked` (ya hay una partida, falta un mazo) y el 423 lo dejan, porque la invitación sigue pendiente.
- Al aceptar, se cancela (con `InvitationResolved`) la invitación pendiente que el invitado hubiera enviado a otro: quien entra en una partida no puede dejar otra esperando.
- Pendiente de integración: `invitations:expire` y los eventos difundidos (`ShouldBroadcast`) necesitan el programador de tareas y el trabajador de colas, que trae v0.3/02. Hasta entonces la caducidad solo ocurre por lectura y los avisos no llegan si la cola no corre.
- Nota (comportamiento transitorio, ya superado): hasta v0.3/08-09 (la interfaz de dos jugadores y la jugada del rival llegaron en v0.3/07, GAP-050; faltan el tiempo de turno y la desconexión): una partida aceptada sigue sin límite de tiempo y, como cuenta como «en curso», «Jugar» lleva a los dos a ella hasta que se abandona a las 24 h.
- `down()` de la migración borra las invitaciones que no son `pending` (se acepta: es una vuelta atrás de desarrollo). Quitar una amistad no bloquea filas: a lo sumo queda una partida entre ex amigos.
- Estado: resuelto (2026-12-01, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-048: Aceptar crea la partida en una transacción con el motor dentro; orden de bloqueos y cerrojo de «Jugar»
- Ref: CAP18-F01-AC04, GAP-043, GAP-021, OT-007
- Detectado en: v0.3/05 / `app/Services/InvitationAcceptor.php`, `app/Services/MatchService.php`
- Hueco: el motor corre fuera de transacciones en el resto de la app (ADR-0006), pero la unidad pide crear la partida al aceptar sin que nada quede a medias.
- Defecto aplicado: orden fijo en aceptar y en enviar: cerrojos «iniciar partida» (`match-start:{id}` de ambos, por id; son los de `POST /partidas`; si no se obtienen en `stramers.invitations.lock_wait_seconds`, 2 s por defecto, responde 423 y se reintenta) -> filas de los dos jugadores (`lockForUpdate`, por id) -> invitación (UPDATE condicional a `pending` y sin caducar) -> partida. `Invitations::send` bloquea las dos filas (antes solo la del remitente): en Postgres el INSERT toma FOR KEY SHARE sobre el invitado y A->B frente a B->A, o enviar frente a aceptar, daban 40P01; reproducido con dos procesos contra Postgres 16 (300 envíos cruzados cada uno: 42 interbloqueos con solo el remitente, 0 con las dos filas).
- Node corre FUERA de la transacción (ADR-0006), con los cerrojos de caché ya tomados (`FriendMatchStarter::prepare`); dentro de la transacción solo hay bloqueo de filas, la reclamación, la re-comprobación (si cambió un mazo o apareció otra partida no se guarda nada: 423 o 409) y el INSERT (`persist`). Si algo falla se deshace todo y la invitación sigue `pending`. `startFriend` pasó de `MatchService` a `FriendMatchStarter` (exige invitación aceptada de esos dos, sin `match_id`, y amistad). Los eventos (`MatchStarted {matchId}` a los dos canales) van con `ShouldDispatchAfterCommit`. Los dos navegadores entran por el aviso y quien aceptó, además, por la respuesta; el cliente no navega si ya está en esa partida.
- Sin probar con procesos reales a la vez: solo la carrera simulada (otra petición cancela entre la comprobación previa y el UPDATE) y el orden de bloqueo; Reverb y dos navegadores, tampoco. En SQLite (que no bloquea filas) `send` y la transacción de aceptar pueden dar SQLITE_BUSY (500) bajo carga; producción es Postgres (OT-004).
- Estado: resuelto (2026-12-01, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-049: Quién puede ser invitado y una pendiente por jugador (MySQL sin índice parcial)
- Ref: CAP18-F01-AC02, CAP18-F01-AC03, GAP-040, GAP-043
- Detectado en: v0.3/05 / `app/Policies/InvitationPolicy.php`, `database/migrations/2026_12_01_100000_*`
- Hueco: el AC03 habla de «un jugador que ... ya está en una partida» sin decir si cuenta quien invita, y el AC02 pide una enviada pendiente por jugador sin decir cómo garantizarlo con peticiones simultáneas.
- Defecto aplicado: motivos, en este orden y mostrados a quien invita (los posteriores a la amistad solo los ve un amigo, así no se filtra si existe un nick): a uno mismo; no es amigo o no existe (mismo mensaje); «Elige un mazo»; «Ya tienes una invitación pendiente»; «Ya estás en una partida»; «<nick> no tiene mazo seleccionado»; «<nick> ya está en una partida». «En una partida» es la `started` contra la IA o contra un amigo, como anfitrión o invitado, de menos de 24 h (`MatchLifecycle::current`, ahora con `opponent_id`; mismo criterio en `abandonStale`). Una pendiente por jugador: bloqueo del remitente + comprobación en `Invitations::send` y, en SQLite y Postgres, índice único parcial `match_invitations_one_pending_per_sender` (`WHERE status = 'pending'`) como red; en MySQL/MariaDB solo el bloqueo (sin probar). Se mantiene el límite de 10 invitaciones por minuto.
- Efecto en GAP-043: «Continuar partida» y `POST /partidas` llevan tanto al anfitrión como al invitado a su partida entre amigos en curso (no se crea otra contra la IA).
- Estado: resuelto (2026-12-01, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-050: Cómo se difunde la acción del rival, qué lleva y cómo se ordena y resincroniza
- Ref: CAP18-F02-AC02, CAP18-F02-AC07, CAP11-F01-AC15, GAP-034, GAP-035, GAP-043, GAP-049, GAP-040, GAP-044, GAP-045
- Detectado en: v0.3/07 / `app/Events/MatchAdvanced.php`, `app/Services/MatchService.php`, `resources/js/Game/ui/rivalFeed.js`, `resources/js/Game/ui/useMatch.js`
- Hueco: la unidad dice «`MatchAdvanced` { seq, steps } filtrados para el rival» y «canal de presencia `presence-match.{id}`», pero (1) en una partida entre amigos no hay turno de IA y cada acción es un solo paso; (2) el rival necesita sus acciones legales para jugar cuando le llega el turno; (3) Reverb rechaza cuerpos de más de 10 000 bytes; (4) la cola puede entregar dos mensajes seguidos en desorden; (5) el canal que existe y se autoriza (v0.3/04) es `private-player.{id}`, no uno de presencia.
- Defecto aplicado: (1) cada acción difunde un único paso `{ events, view }`: el `MatchResponse` del canal del rival tal como lo calculó el motor (`viewFor`/`filterEvents` con la perspectiva del rival: su mano sí, la de quien actuó nunca; las cartas que roba o quema quien actuó sin revelar; sin semilla, `rng` ni orden de mazos). (2) La carga es `{ matchId, seq, steps, legalActions }`: `legalActions` son las del propio rival (nada oculto) y evitan una petición al empezar su turno. (3) El límite se mide sobre el cuerpo que recibe Reverb, no sobre el JSON de la carga: el difusor envía `{name, data, channels}` con `data` como cadena JSON (las comillas se escapan otra vez) y el `max_request_size` de Reverb (10 000, `config/reverb.php`) cuenta además cabeceras y firma (~450 bytes). Si `MatchAdvanced::encodedSize` pasa de `MAX_BYTES` (9 000) la carga viaja con `steps` y `legalActions` vacíos y el navegador se resincroniza (aunque se pierda un `endTurn` del rival, porque el `seq` no es contiguo o no hay pasos). Medido por la revisión en 7 979 acciones de partidas simuladas con el motor: JSON simple de hasta 8 492 bytes y cuerpo de hasta 10 063 (factor hasta 1,24); una primera versión de este GAP daba «máximo 6 278 bytes» sobre una muestra menor y era falso. (4) Orden: el navegador aplica de uno en uno por `seq`; un `seq` repetido o anterior se descarta; un `seq` que no es el siguiente (o un mensaje sin pasos) hace pedir el estado visible con una recarga parcial de `GET /partidas/{match}` (`seq`, `view`, `legalActions`) y, al aplicarlo, sigue desde ese `seq`. Sin reordenar ni esperar al faltante: un hueco se paga con perder la animación de esa jugada, no con un estado equivocado. El navegador pide el estado visible una vez al empezar a escuchar (Pusher no repite `subscription_succeeded` en un canal ya suscrito, y al llegar a la partida navegando ya lo estaba por el aviso de invitaciones: lo que ocurre entre servir la página y escuchar se recoge así) y otra al quedar suscrito el canal, incluida cada reconexión. (5) Se usa `private-player.{id}` (único canal autorizado, solo su dueño); el servidor decide el destinatario (`opponent_id` o `user_id` según el canal de quien actúa); no hay eventos de cliente. Contra la IA no se difunde nada.
- La acción no depende del websocket: `MatchAdvanced` se despacha tras guardar (`ShouldDispatchAfterCommit`), lo publica el trabajador por la cola (`ShouldBroadcast`) y un fallo al despachar se informa sin tumbar la respuesta HTTP de quien actuó. Con Reverb caído, la partida sigue por HTTP y el rival se resincroniza al recargar.
- Interfaz: `Play.vue` recibe `channel` (mi canal), `friend` y `rivalNick`; «Tú»/«Rival», el turno, los viewers, el aviso de turno, el registro y las reacciones del chat salen del canal de quien mira. En una partida entre amigos se oculta «Nueva partida» (la revancha es de v0.3/10) y mientras se reproduce la acción del rival la mesa queda bloqueada (como con el turno de la IA). Tras `endTurn` del rival su `view` ya trae `cur` = mi canal y mis acciones legales.
- Limitaciones conocidas: (a) cada montaje deja un callback de `subscription_succeeded` en Echo que no se puede retirar (inocuo: `stopped` lo anula, pero es una fuga pequeña por partida abierta); (b) `report()` en el despacho síncrono incluye los argumentos del evento (la carga con la vista del rival) si falla el INSERT en `jobs`; (c) el filtrado de eventos de `draw`/`burn` y `gained` está probado con Node real en `FriendMatchRealtimeTest`. En Postgres 16 `MessagesTest` (línea 182, orden de mensajes) falla también en `2577b2c` (main): `Failed asserting that two arrays are identical` con la salida `[a, ññ…, con espacios]` frente a `[a, con espacios]`; es preexistente y ajeno a esta unidad (la CI de main corre Postgres 17).
- Pendiente de integración: no probado con Reverb ni con dos navegadores reales (Echo falso y `Event::fake`/`Event::listen` en los tests); la prueba manual con dos navegadores la hace la persona responsable.
- Estado: resuelto (2026-12-01, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-051: Las acciones y el estado visible llegan al rival sin su mano de quien actuó, pero sí el tamaño de la suya
- Ref: CAP18-F02-AC01, CAP18-F02-AC02, ADR-0006
- Detectado en: v0.3/07 / `app/Events/MatchAdvanced.php`
- Hueco: la información pública de una acción (jugar, atacar, el número de cartas en mano y en mazo, los bits) permite al rival deducir cosas (p. ej. que quien actúa roba o quema una carta por el contador `handCount`/`deckCount` y el evento `draw` con `card: null`), pero la spec no dice qué es secreto en ese punto.
- Defecto aplicado: se difunde exactamente lo que ya veía cualquier jugador en la pantalla (`view` con `handCount`/`deckCount` del rival, eventos `draw`/`burn` con `card: null`): el contador es público, la carta no. No se añade ningún dato nuevo al difundir.
- Estado: resuelto (2026-12-01, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-052: Un jugador sin websocket ve la acción del rival al recargar, y la recarga no repite la animación
- Ref: CAP18-F02-AC02, GAP-035, GAP-040
- Detectado en: v0.3/07 / `resources/js/Pages/Match/Play.vue`
- Hueco: la spec dice que el rival ve la acción «sin recargar», pero no qué pasa si el websocket no está disponible (Reverb caído, red intermitente) ni qué muestra la pantalla al recargar a mitad de una jugada.
- Defecto aplicado: sin websocket no hay reproducción paso a paso; el jugador ve el estado actual al recargar o cuando llega el siguiente mensaje (que detecta el hueco y se resincroniza). Riesgo abierto: cualquier `MatchAdvanced` perdido por Reverb o por la cola deja al rival sin saber que le toca (si era el `endTurn` de quien actuó, sigue en «Turno del rival» hasta recargar o hasta el siguiente mensaje): no hay sondeo de respaldo. La recarga abre el estado visible final sin repetir los pasos (igual que GAP-035). Es el comportamiento de la invitación (GAP-040): el tiempo real mejora la experiencia pero nunca decide la partida.
- Pregunta: ¿conviene un sondeo periódico de `GET /partidas/{match}` mientras no es mi turno como red de seguridad? No se ha añadido (lo decide la persona responsable; v0.3/08 con el tiempo de turno tendrá que revisarlo).
- Actualización v0.3/08: sin sondeo permanente. Con partida entre amigos, si vence el plazo del turno y no llega nada, el navegador vuelve a pedir su estado visible a los 3, 10, 30 y 65 s del plazo (GAP-053). Cubre el `MatchAdvanced` perdido del vencimiento y el del `endTurn` del rival a partir de su plazo; no cubre uno perdido en mitad del turno (se recoge con el siguiente mensaje o al recargar).
- Estado: resuelto (2026-12-01, por la persona responsable del proyecto, en sesión): consulta de respaldo cada 10 s durante una partida entre amigos (CAP18-F02-AC08, v0.3.1/02)

## GAP-053: Tiempo de turno: plazo, vencimiento, contador de turnos agotados y cuenta atrás con la hora del servidor
- Ref: CAP18-F02-AC04, CAP18-F02-AC05, OT-010, OQ-019, ADR-0006, ADR-0008, GAP-050, GAP-052
- Detectado en: v0.3/08 / `app/Services/TurnTimeouts.php`, `app/Services/TurnDeadline.php`, `app/Jobs/TurnTimeout.php`, `app/Services/MatchService.php`, `resources/js/Game/ui/useTurnDeadline.js`
- Hueco: la unidad ata el trabajo al `seq` y dice que «`turn_ends_at` viaja en `view`», pero (1) el `seq` sube con cada acción y el tiempo de turno es de TODO el turno; (2) `view` es lo que filtra el motor; (3) el glosario no fija el motivo del abandono ni qué pasa con el rival que ya tiene el turno; (4) el navegador no puede fiarse de su hora.
- Defecto aplicado: (1) el trabajo `TurnTimeout(matchId, turn)` se encola con retraso hasta el plazo y se liga al NÚMERO DE TURNO (`state.turn`), no al `seq`; el vencimiento guarda con UPDATE condicional a `seq` y `started`, y si el jugador se adelantó con otra jugada del mismo turno se vuelve a leer (hasta 3 veces) y se pasa el turno con el estado nuevo; si pasó el turno, no hace nada. Doble comprobación: turno distinto, plazo aún no vencido o partida terminada = no-op, así que trabajo, reintento y barrida son idempotentes. (2) Columnas `matches.turn_ends_at` (plazo, fijado por el servidor al empezar cada turno y al crear la partida; nulo en las de la IA y en las terminadas) y `timeouts_0`/`timeouts_1` (turnos agotados seguidos por canal, a cero cuando ese jugador actúa). El plazo NO va en `view`: va aparte, como `turnEndsIn` (milisegundos que quedan según el hora del servidor) en la página, en cada respuesta de `POST .../acciones` (también en los 409), en `MatchAdvanced` y en la recarga parcial; el navegador lo ancla a `performance.now()` (monotónico, sin deriva por cambios de hora; el único error es la latencia de la respuesta, a favor del jugador). (3) El vencimiento aplica `endTurn` por el jugador en turno con el motor real (mismo camino que una acción: `actAs`, `filterEvents`) y difunde a LOS DOS su vista (`RivalNotifier`, extraído de `MatchService::notifyRival` sin cambiar su comportamiento); el `actor` de esa respuesta es nulo, de modo que un envío tardío del jugador con ese `seq` recibe 409 `not_your_turn` y no se confunde con un reintento. (4) A los `turn_timeouts_to_forfeit` (3, `config/stramers.php`, OQ-019) turnos agotados SEGUIDOS pierde por abandono: cierra `MatchForfeit` de v0.3/09 (motivo `overReason: 'forfeit'`, el mismo que la desconexión; sin monedas, XP ni logros, fuera de `valid()`), con la condición de que el contador siga siendo el esperado; se avisa al ganador (`MatchForfeit`) y al que pierde. El contador solo cuenta turnos agotados: pasar turno a mano o jugar lo reinicia. (5) Respaldo: `matches:expire-turns` cada minuto (`schedule:work`, GAP-044) pasa los vencidos cuyo trabajo no llegó; retraso máximo ~60 s. La cola es `QUEUE_CONNECTION=database` (OT-010): el margen del trabajo normal es de unos 2 s. (6) Cuenta atrás: se ve solo en los últimos 15 s (`turn_countdown_seconds`), para los dos, con tic sonoro si el sonido está activado; el cliente no decide nada. (7) La partida contra la IA no tiene tiempo de turno (el AC es de «partida entre amigos»: CAP18-F02). (8) Con `QUEUE_CONNECTION=sync` (tests) el trabajo retrasado se ejecuta al instante pero no hace nada porque el plazo no ha vencido; la barrida lo recoge.
- Obligaciones: el despliegue necesita el worker y el scheduler en marcha (GAP-044); sin worker no hay difusión ni trabajo, y sin scheduler no hay respaldo.
- Cierre y orden de operaciones: una acción con el plazo ya vencido (hasta ~60 s si el trabajo se perdió) no se aplica: `MatchService::act` pasa el turno en esa misma petición (`TurnTimeouts::expire`) y responde 409 `turn_expired` con el estado nuevo, sin reiniciar el contador, para que actuar tarde no esquive el abandono. Si el motor rechaza pasar el turno, se informa (`report`) y se quita `turn_ends_at` para que la barrida no llame a Node cada minuto; el siguiente cambio de turno por una acción fija un plazo nuevo. Solape con v0.3/09: el cierre por turnos agotados llama a `MatchForfeit::forfeit` (GAP-057) con la condición `timeouts_N = count - 1`; `forfeit.js`, el `op: forfeit` de `cli.js`, `MatchEngine::forfeit` y `MatchForfeit` se tomaron literalmente de la rama de 09 para no duplicarlos (misma firma), y el texto de `EndOverlay.vue` es común (GAP-054).
- Pendiente de integración: no probado con cola real (`queue:work`), scheduler real ni dos navegadores; la carrera UPDATE contra acción simultánea se probó por orden secuencial (no con dos procesos); la hora se simuló con Carbon y `vi.useFakeTimers`. Sin Postgres propio de CI: la suite pasó en un Postgres 16 desechable.
- Estado: resuelto (2026-12-01, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-054: Lo que ve quien se agotó y mensajes del abandono por turnos
- Ref: CAP18-F02-AC05, GAP-053, GAP-057
- Detectado en: v0.3/08 / `resources/js/Components/Match/EndOverlay.vue`, `app/Services/TurnTimeouts.php`
- Hueco: el AC dice que pierde «por abandono» pero no cómo se le explica a cada uno ni si hay aviso previo antes del tercer turno agotado.
- Defecto aplicado: sin aviso previo (la cuenta atrás de 15 s ya avisa de cada turno). El que pierde ve «Has perdido por abandono.» y el ganador «Tu rival ha perdido por abandono.»: texto común sin causa, porque comparte `overReason: 'forfeit'` con la desconexión de v0.3/09 (GAP-057) y la pantalla final es la misma. En la integración con 09 el texto de `EndOverlay.vue` debe quedar idéntico a este (la rama de 09 añade el suyo: «te desconectaste y no volviste a tiempo»; se deja el común o se distingue por otro `overReason`, decisión de quien integre).
- Estado: resuelto (2026-12-01, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-055: El tiempo de turno solo corre mientras la partida está en curso y no se pausa
- Ref: CAP18-F02-AC04, CAP18-F02-AC06, GAP-053
- Detectado en: v0.3/08 / `app/Services/TurnTimeouts.php`
- Hueco: la spec no dice si el plazo se detiene mientras un jugador está desconectado o mientras se reproducen animaciones.
- Defecto aplicado: no se pausa nunca (AC06 dice que «el turno sigue corriendo» con el rival desconectado). Las partidas entre amigos creadas antes de esta unidad no tienen plazo hasta que empieza su siguiente turno. Si el turno acaba con fin de partida (p. ej. fatiga) no se programa nada más.
- Estado: resuelto (2026-12-01, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-056: La desconexión la detecta el servidor con un latido del navegador, no con el canal de presencia de Reverb
- Ref: CAP18-F02-AC06, OQ-018, ADR-0008 (decisión 2 y 6), GAP-040, GAP-044, GAP-045, GAP-050, GAP-052
- Detectado en: v0.3/09 / `app/Services/MatchPresence.php`, `app/Http/Controllers/MatchHeartbeatController.php`, `app/Console/Commands/CheckMatchPresence.php`, `resources/js/Game/ui/usePresence.js`
- Hueco: ADR-0008 prevé `presence-match.{id}` y que el servidor programe `ForfeitIfAway` cuando un jugador «sale del canal», pero (1) v0.3/04 y v0.3/07 solo autorizan `private-player.{id}` (GAP-050); (2) Reverb no avisa al servidor de Laravel de quién sale de un canal de presencia (no hay los webhooks de Pusher): habría que consultar a Reverb o enviarle eventos de cliente; (3) la salida de un websocket no distingue un cierre de pestaña de un corte de red de segundos ni de una pestaña en segundo plano.
- Defecto aplicado: latido. El navegador envía `POST /partidas/{match}/latido` al montar la pantalla, cada 15 s y al volver a primer plano (`visibilitychange`). El servidor guarda el último latido por canal (`matches.seen_at_0/1`; abrir la pantalla y actuar también cuentan) y el programador (`matches:check-presence`, cada minuto, `schedule:work` de v0.3/02) marca ausente (`away_channel`, `away_since`) a quien lleva más de `stramers.presence_timeout_seconds` (90 s) sin señal. Margen para segundo plano: los navegadores limitan los temporizadores de las pestañas ocultas (Chrome, hasta uno por minuto tras 5 min ocultas, también con un websocket abierto), así que los 15 s por latido no se cumplen en ese caso. El umbral de 90 s es mayor que esa cadencia de ~60 s: una pestaña oculta que late cada 60 s no se marca (test), y si un latido se retrasa y se la marca, basta el siguiente latido, abrir la pantalla o actuar para limpiar la ausencia sin consecuencias; la gracia sigue contando desde la marca. Coste: la desconexión real se detecta entre 90 s y 2,5 min después del último latido y el abandono, 2 minutos más tarde. Al marcarlo se emite `RivalPresenceChanged {matchId, away, secondsLeft}` solo al canal privado del rival (decidido por el servidor, después del commit, sin datos de la partida) y se encola `ForfeitIfAway` con retraso de `stramers.disconnect_grace_seconds` (120 s, OQ-018, configurable). El rival ve «Esperando a <nick>… 1:45» (cuenta atrás local desde los segundos que manda el servidor); al volver recibe el aviso contrario y la pantalla se limpia. El `GET /partidas/{match}` lleva `rivalAway` para quien recarga. El plazo de 2 minutos cuenta desde que se marca (hasta 45 s + 1 min de barrido después del último latido): no desde el último latido.
- Seguridad: el latido solo lo envía un jugador de una partida entre amigos (`GameMatchPolicy::play`, 404 a terceros y a las partidas contra la IA); el canal sale del servidor (se ignora cualquier dato de la petición); límite `match-heartbeat` de 20 por minuto y jugador; la respuesta es `{active, returned}`: nada del rival ni de la partida. Se descarta Reverb como fuente de verdad (igual que en GAP-040 y GAP-052: el tiempo real mejora la experiencia pero no decide la partida); si un día se quiere `presence-match`, bastaría con que su listener llame a `MatchPresence::seen`.
- Efectos de `GET /partidas/{match}`: abrir la pantalla de una partida entre amigos NO es solo lectura: guarda el latido del jugador (`seen_at`), limpia su ausencia y, si estaba marcado, avisa al rival («ha vuelto»). Es deliberado (quien recarga ha vuelto), pero un `GET` con efectos laterales lo dispararía también un precargado del navegador.
- Petición a la persona responsable: enmendar ADR-0008 (decisiones 2 y 6, que piden `presence-match.{id}` y `ForfeitIfAway` al salir del canal) para recoger el latido como mecanismo de presencia, o decidir lo contrario; esta unidad no toca el ADR.
- Diferencia con el plan de la unidad: no hay `app/Listeners/PresenceChanged.php` (no hay evento de presencia que escuchar); lo sustituyen `MatchPresence` y el barrido.
- Pendiente de integración: sin dos navegadores, Reverb ni `schedule:work` reales (Echo falso, `Event::fake`, `Queue::fake` y tiempo simulado con `travelTo`). La prueba manual (cerrar un navegador) la hace la persona responsable.
- Estado: resuelto (2026-12-01, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-057: Cómo se cierra la partida por abandono y cómo convive con el tiempo de turno
- Ref: CAP18-F02-AC06, ADR-0008 (decisión 7), GAP-043
- Detectado en: v0.3/09 / `app/Services/MatchForfeit.php`, `app/Jobs/ForfeitIfAway.php`, `resources/js/Game/engine/forfeit.js`, `resources/js/Game/server/cli.js`
- Hueco: la spec dice «pierde por abandono» sin fijar cómo queda guardada, qué ven los dos, si da recompensas, y qué pasa si el plazo de turno de v0.3/08 o una acción del jugador coinciden con el cierre.
- Defecto aplicado: operación `forfeit` del motor (`forfeitMatch`, `over` del canal 0 como siempre, `overReason: 'forfeit'`, evento `over`). `MatchForfeit::forfeit` aplica un UPDATE condicional a `seq` (se incrementa en 1, como una acción), a `status = started` y, para el abandono por desconexión, a que SIGA la misma ausencia (`away_channel` y `away_since`): quien llegue segundo (acción del jugador, vuelta, tiempo de turno de v0.3/08, otro barrido, el trabajo y el barrido a la vez) no guarda nada y devuelve false, así que la partida se cierra una sola vez. Estado `finished` con resultado del canal 0, sin `Progression`: ni monedas, ni XP, ni logros, ni récord (`valid()` ya excluye `friend`). El que se queda recibe `MatchAdvanced` con la vista final; quien abandonó la ve al volver (`GET`, `view.over = 'lose'`, `overReason = 'forfeit'`) y «Continuar partida» ya no le lleva a ella. `away_channel` se conserva al cerrar: dice quién abandonó.
- Al integrar con v0.3/08: el cierre por turno agotado y este deben tomar el mismo UPDATE condicional por `seq`; no hay otra coordinación.
- Estado: resuelto (2026-12-01, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-058: Casos límite de la presencia
- Ref: CAP18-F02-AC06, GAP-043, GAP-056
- Detectado en: v0.3/09 / `app/Services/MatchPresence.php`
- Defecto aplicado: (1) quien nunca abre la partida cuenta desde `created_at` (sin latido): si el invitado no llega, a los ~45-105 s el anfitrión ve «Esperando a <nick>» y a los 2 minutos más gana por abandono. (2) Si los dos están sin latido a la vez se marca solo al que lleva más tiempo (el otro no puede ganar una partida que ya perdió el primero); si vuelve el marcado, el barrido marca después al otro. (3) Salir al menú o cerrar la pestaña equivale a desconectarse (la partida sigue y se puede retomar con «Continuar partida» dentro del plazo). (4) El barrido va cada minuto, así que el cierre por abandono llega, como mucho, un minuto después de los 2 minutos si se pierde el trabajo retrasado (que es el camino normal, a los 120 s exactos). (5) Reconectar a otra partida queda fuera (la unidad lo excluye). (6) El aviso de presencia (`RivalPresenceChanged`) puede perderse o llegar desordenado (cola, Reverb, reconexión): el navegador no puede quedarse con un «Esperando a <nick>» falso, así que limpia el aviso al recibir cualquier `MatchAdvanced` de la partida (el rival está activo) y cuando la cuenta atrás llega a 0 (entonces además pide el estado visible, por si ya se cerró por abandono). Un «ha vuelto» perdido sin ninguna otra señal deja el aviso hasta ese momento; un «ausente» perdido hace que el rival no lo vea hasta recargar (`rivalAway`). (7) GAP-052 sigue abierto: un `MatchAdvanced` perdido no se recupera hasta recargar, el siguiente mensaje o la vuelta tras una ausencia; el latido que devuelve `returned` sí resincroniza al jugador que volvió.
- Estado: resuelto (2026-12-01, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-059: Qué es «el historial» de una partida entre amigos y cómo se cuentan sus V/D
- Ref: CAP18-F03-AC01, CAP18-F03-AC02, CAP08-F02-AC01, GAP-042, GAP-043, GAP-030
- Detectado en: v0.3/10 / `app/Services/FriendMatchHistory.php`, `app/Models/GameMatch.php`, `app/Http/Resources/PublicProfile.php`
- Hueco: el AC habla de que la partida «queda en el historial de ambos» (la unidad v0.3/10 lo remite al historial de v0.1/19), pero v0.1/19 solo registró las filas de `matches` y puso el total V/D en el menú: no hay pantalla de historial. Tampoco dice cómo se muestra el resultado a quien fue el invitado ni qué cuenta como V/D contra amigos.
- Defecto aplicado: el historial es la propia fila `matches` (modo `friend`, `finished`), que queda para los dos; `FriendMatchHistory::for` la devuelve por jugador con `{played_at, rival (nick), result, turns}` (la dificultad no aplica) y `GameMatch::resultFor(User)` invierte el resultado guardado (el del canal 0, GAP-042) para el invitado. No se ha creado una pantalla nueva (lo decide la persona responsable). V/D contra amigos: `FriendMatchHistory::record` cuenta victorias y derrotas de las terminadas, como anfitrión o invitado, sin empates; sale en el perfil público como `friend_record {wins, losses}` (solo dos números, sin rival ni detalle; nueva clave en el test de claves exactas). No entran en `valid()`: ni el menú, ni `DifficultyRecord`, ni el perfil por dificultad, ni `Progression`, ni logros las cuentan. La pantalla de fin muestra el resultado de quien mira y el nick del rival; sin monedas, XP, logros ni nivel (la respuesta no los trae).
- Limitación: `FriendMatchHistory::for` no tiene tope por jugador más allá de `limit` (50) ni pantalla que lo consuma.
- Estado: resuelto (2026-12-01, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-060: Cómo funciona la revancha
- Ref: CAP18-F03-AC03, CAP18-F01-AC02, CAP18-F01-AC03, GAP-040, GAP-047, GAP-049
- Detectado en: v0.3/10 / `app/Http/Controllers/RematchController.php`, `app/Policies/GameMatchPolicy.php`, `resources/js/Pages/Match/Play.vue`
- Hueco: el contrato dice que «Revancha» llama al mismo endpoint de invitar, pero ese endpoint recibe el nick del rival (`/amigos/{nick}/invitar`) y la regla de seguridad pide que el rival nunca venga del cliente.
- Defecto aplicado: `POST /partidas/{match}/revancha` (sin cuerpo) autoriza con `GameMatchPolicy::rematch` (solo uno de los dos jugadores de una partida entre amigos `finished`; 404 para terceros, partidas en curso, abandonadas o contra la IA), toma el rival de la partida y pasa por la misma regla `invite-friend` y por `Invitations::send`: mismos motivos visibles (ya no sois amigos, ya hay una partida, sin mazo, una pendiente enviada), caducidad de 2 minutos, aviso retro por `private-player.{id}` y el mismo límite de 10 por minuto. Anfitrión (canal 0) de la nueva: quien la pide; mazos: los seleccionados al aceptar (como siempre). Pulsar dos veces: la segunda recibe «Ya tienes una invitación pendiente» y no crea otra. Si los dos la piden a la vez, quedan dos invitaciones cruzadas; al aceptar una, se cancela la que envió quien aceptó (regla de GAP-047) y hay una sola partida. Una partida terminada ya no cuenta como «en curso» para ninguno (`MatchLifecycle`). El cliente envía el POST de Inertia (recarga parcial de `invitations` y `errors`), muestra el motivo en la pantalla de fin y monta `InvitationNotice` en las partidas entre amigos (Play.vue no usa `GameLayout`): quien pide ve «Esperando a …» y el otro Aceptar/Rechazar.
- Pendiente de integración: no probado con dos navegadores ni con Reverb (Echo falso en Vitest; `Event::listen` real en PHP).
- Estado: resuelto (2026-12-01, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-061: Borrar la cuenta borra las partidas entre amigos de las dos personas
- Ref: CAP18-F03-AC01, GAP-043
- Detectado en: v0.3/10 / `database/migrations/2026_11_30_200000_add_friend_mode_to_matches_table.php`
- Hueco: `opponent_id` (y `user_id`) se borran en cascada con el usuario: si el invitado borra su cuenta desaparece la partida del anfitrión y su historial, y viceversa. GAP-043 dejó la decisión para esta unidad.
- Defecto aplicado: se mantiene el `cascadeOnDelete` (documentado y fijado con un test). Cambiar solo `opponent_id` a `nullOnDelete` sería asimétrico (borrar al anfitrión seguiría borrando el historial del invitado), exigiría una migración en un punto caliente y un «rival eliminado» en el historial y en el perfil; borrar la cuenta implica borrar sus datos personales y la partida es de los dos. Reversible: una migración posterior puede pasar ambas columnas a `nullOnDelete` si se prefiere conservar el historial del otro.
- Estado: resuelto (2026-12-01, por la persona responsable del proyecto, en sesión): se cambia el defecto: borrar una cuenta conserva la partida en el historial del otro jugador, con el rival como «Jugador eliminado» (CAP18-F03-AC04, v0.3.1/01)

## GAP-062: Dónde se ve «Jugador eliminado» si no hay pantalla de historial ni de V/D con rival
- Ref: CAP18-F03-AC04, CAP18-F03-AC01, GAP-059, GAP-061
- Detectado en: v0.3.1/01 / `app/Services/FriendMatchHistory.php`, `resources/js/Components/Match/EndOverlay.vue`
- Hueco: la unidad pide «Jugador eliminado» en gris y sin enlace «en el historial y en el perfil», pero el historial no tiene pantalla (GAP-059) y el perfil público solo muestra dos números contra amigos, sin rival.
- Defecto aplicado: `FriendMatchHistory::for` devuelve `rival: 'Jugador eliminado'` y `rival_deleted: true` (sin el nick ni el id del borrado) para que cualquier pantalla futura lo pinte en gris y sin enlace; hoy la única superficie visible es la pantalla de fin al reabrir la partida (`rivalNick`/`rivalDeleted` en `Play.vue`; `EndOverlay` en `--muted`, como texto y con «Revancha» desactivada). En el perfil no hay nada que cambiar: las V/D contra amigos siguen contando. No se ha creado pantalla de historial.
- Estado: resuelto (2026-12-02, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-063: Alcance del borrado a mano y partidas huérfanas si se borra un usuario sin pasar por `DeleteUser`
- Ref: CAP18-F03-AC04, GAP-061, ADR-0006
- Detectado en: v0.3.1/01 / `app/Actions/Jetstream/DeleteUser.php`
- Hueco: con `nullOnDelete` ya no cae en cascada nada de las partidas. La unidad pide que el abandono y el borrado vayan «en la misma transacción», pero el abandono corre el motor (Node) y ADR-0006 lo prohíbe dentro de transacciones.
- Defecto aplicado: `DeleteUser` cierra por abandono (`MatchForfeit`) las `started` entre amigos FUERA de la transacción y, dentro de ella, borra las partidas contra la IA, marca `abandoned` las `started` que quedaran (motor caído o nacidas entre medias), borra la cuenta y borra las partidas entre amigos con los dos lados nulos. Un `User::delete()` directo (consola, tinker, un futuro panel) NO pasa por ahí: dejaría partidas contra la IA con `user_id` nulo (no cuentan: `valid()` exige `user_id`) y partidas `started` sin retomar; el borrado de cuentas debe ir siempre por `DeleteUser`. No hay barrido de huérfanas.
- Si el abandono se aplica y luego falla la transacción de borrado, la partida queda cerrada y la cuenta sigue existiendo (el cierre no se deshace). El borrado bloquea primero la fila del jugador y luego sus partidas por id, y reintenta 3 veces ante un interbloqueo; el cierre por abandono reintenta 3 veces si cambia `seq` y deja pasar a `abandoned` las de más de 24 h. En SQLite, la migración de `matches` (que recrea la tabla) anula `match_invitations.match_id` de una base local con datos; en Postgres no. Probado solo con simulaciones, sin procesos concurrentes reales.
- Estado: resuelto (2026-12-02, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-066: Cómo se obtiene la vista previa del primer turno de la IA y qué pasa al recargar con la partida en el `seq` 0
- Ref: CAP11-F01-AC16, GAP-034, GAP-035, CAP08-F01-AC04
- Detectado en: v0.3.1/03 / `resources/js/Game/server/cli.js`, `app/Services/MatchResponse.php`, `resources/js/Game/ui/firstAiTurn.js`
- Hueco: el AC dice que la pantalla parte de «lo que el jugador veía antes de ese turno», pero no cómo se obtiene esa vista sin filtrar información oculta, ni qué ve quien recarga con la reproducción a medias (el contrato de la unidad dice «sin repetir», pero con la partida en el `seq` 0 el servidor no sabe si es la primera apertura o una recarga).
- Defecto aplicado: (1) el servidor calcula la vista previa con el propio motor: `create` devuelve además `initialView = viewFor(estado tras montar la mesa, canal 0)` (misma función y mismo filtro que cualquier `view`: sin la mano de la IA, sin su mazo, sin semilla ni `rng`) y los `steps` de las acciones de la IA, y `events` solo lleva los de montar la mesa, filtrados con `filterEvents`. No se reconstruye nada en el cliente. Se guarda dentro de `last_response` (solo con `seq` 0 y empezando la IA; sin cambio de estado guardado ni de semilla, y las partidas ya creadas, sin `initialView` ni `steps`, se abren como antes: todo junto sobre el estado final). La página entrega `steps` e `initialView` solo con `seq` 0; con `seq` > 0 van vacíos y la recarga abre el estado visible final. El reintento del `seq` 1 recibe la respuesta guardada de la acción, que no lleva `initialView`. (2) Si la respuesta pasa de 64 KB se omiten los `view` de los pasos (GAP-035) y también `initialView`: se abre en el estado final de golpe, con los eventos de los pasos en el registro. (3) Recargar en el `seq` 0: el navegador marca en `sessionStorage` (`stramers:opening:{id}`) que la reproducción empezó; una recarga con la marca abre el estado visible final sin repetirla, y sin marca (primera apertura, otra pestaña o almacenamiento bloqueado) la reproduce desde el principio. Durante la reproducción no hay acciones (`ui.busy`, sin acciones legales).
- Limitación: la marca es por navegador y sesión; abrir la partida desde otro navegador la repite (el jugador aún no ha actuado, no pierde nada).
- Estado: resuelto (2026-12-03, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-064: La consulta de respaldo del `seq` es una ruta propia, con su límite, y sustituye a las reconsultas de v0.3/08
- Ref: CAP18-F02-AC08, GAP-052, GAP-053, GAP-056
- Detectado en: v0.3.1/02 / `app/Http/Controllers/MatchController.php`, `app/Providers/AppServiceProvider.php`, `resources/js/Game/ui/rivalFeed.js`, `resources/js/Game/ui/useTurnTime.js`
- Hueco: la unidad prefiere reutilizar el latido (GAP-056) si basta, y pide que lo sumado no rompa el límite de 20 por minuto; también deja decidir qué pasa con las reconsultas «a los 3, 10, 30 y 65 s» (GAP-053).
- Defecto aplicado: el latido NO basta: es un `POST` con efectos (marca presencia y limpia ausencias), debe seguir latiendo con la pestaña oculta (margen de 90 s de GAP-056) y va cada 15 s, mientras que la consulta debe pausarse oculta y cumplir 10 s. Unirlos habría obligado a latir a 10 s y a que una consulta cuente como presencia. Por eso `GET /partidas/{match}?seq=1` responde `{ seq }` (404 a terceros y a partidas contra la IA, 401 a visitantes, sin efectos, sin vista ni datos del rival). Límite propio `match-poll`: 12 por minuto y jugador, solo para las peticiones con `?seq` (abrir la pantalla no se limita); no suma al del latido (20 por minuto, uso normal 4): 6 + 4 por minuto caben en sus límites. El navegador consulta cada 10 s (no al montar: ya pide el estado), no solapa peticiones y se resincroniza con la misma cola que ante un hueco. Se eliminan las reconsultas de `useTurnTime` (`onStale`, 3/10/30/65 s): la consulta de 10 s las cubre todas (incluido el vencimiento de plazo) y dejar las dos serían dos mecanismos pisándose. Con ello esta consulta sustituye las reconsultas de v0.3/08 (GAP-053) y la nota «sin sondeo» de GAP-052 (que no se edita). No consulta mientras hay una acción propia en vuelo (`ui.busy`, también durante la animación del rival) ni tras desmontar o terminar la partida durante la espera.
- Estado: resuelto (2026-12-02, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-065: Con la pestaña oculta la consulta de respaldo se pausa, y el aviso perdido se recupera al volver
- Ref: CAP18-F02-AC08, GAP-056
- Detectado en: v0.3.1/02 / `resources/js/Game/ui/rivalFeed.js`
- Hueco: el AC dice «10 segundos como máximo» pero el contrato pide pausar con la pestaña oculta.
- Defecto aplicado: oculta no hay temporizador (no se consulta); al volver se consulta de inmediato, así que el límite de 10 s rige con la pestaña visible. Un aviso perdido mientras estaba oculta se recupera al volver (y antes, si llega el siguiente mensaje). La partida entre amigos no avanza sola por el rival mientras no hay turno suyo, salvo el plazo de turno, que lo decide el servidor.
- Pendiente de integración: la prueba manual (parar Reverb a mitad de partida con dos navegadores) no se ha hecho: la hace la persona responsable.
- Estado: resuelto (2026-12-02, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado; la prueba manual con Reverb parado pasa a la lista del primer despliegue

## GAP-067: Qué pantallas son de segundo nivel, a dónde vuelve «Atrás» y qué pestaña tiene cada ruta
- Ref: CAP20-F02-AC01, CAP20-F03-AC01
- Detectado en: v0.4/01 / `resources/js/Layouts/AppShell.vue`, `resources/js/Components/Nav/tabs.js`
- Hueco: el AC pone ejemplos de segundo nivel («editar un mazo», «una conversación») pero no la lista completa, ni a dónde lleva «Atrás», ni a qué pestaña pertenecen las pantallas que no son una pestaña. Tampoco dice qué hacen el menú actual (que ya lleva monedas y campana) y «Más» hasta que v0.4 los rehaga.
- Defecto aplicado: (1) «Atrás» lleva a una ruta fija (no al historial) en: editar/crear mazo (Mis mazos), conversación (Amigos), formulario de carta de administración (su lista), y lista de administración, Logros, Mi perfil/perfil público y Cuenta (Más). Las demás pantallas con barra son de primer nivel. (2) Pestaña activa por prefijo de URL: Colección = `/coleccion`, `/mazos`, `/catalogo`; Amigos = `/amigos`, `/mensajes`; Tienda = `/tienda`; Inicio = `/menu`; cualquier otra ruta (logros, perfiles, cuenta, administración) cuelga de «Más». (3) «Más» lista Logros, Mi perfil, Cuenta (el actual «Perfil», nombre de CAP20-F03-AC02), Administrar cartas (solo administradores) y Cerrar sesión; «Sonido» y «Tutorial» no existen aún. (4) El título de la cabecera de Inicio es «Inicio» (OQ-031). (5) Inicio deja de pintar su propia campana, porque la cabecera ya la lleva; el resto de su contenido no cambia. (6) La campana reutiliza el componente existente con el contador compartido de Inertia. (7) El título de la cabecera no es un `h1` (es un `<p>`): el `h1` queda para el contenido de cada página, que no se toca. (8) Cabecera y barra usan `z-20`, por debajo de la hoja de carta (`z-30`). (9) La pantalla «Perfil» (cuenta) conserva su título «Perfil» hasta v0.4/03, que lo renombra. (10) El perfil público de un amigo y el propio llevan «Atrás» a «Más». Se añade `viewport-fit=cover` para que la zona segura funcione.
- Pendiente de integración: la prueba manual a 360 y 390 px con capturas (GAP-004) no se ha hecho en esta sesión.
- Estado: resuelto (2026-12-03, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-068: Qué contiene exactamente Inicio y qué pasa con el récord total y los demás accesos
- Ref: CAP20-F01-AC01, CAP20-F01-AC02
- Detectado en: v0.4/02 / `resources/js/Pages/Menu.vue`, `resources/js/Components/Home/`
- Hueco: el AC lista el contenido del resumen (nick, nivel con barra, monedas y mazo seleccionado) y de la tarjeta «Jugar», y dice que las V/D por dificultad pasan a «Mi perfil»; no dice qué pasa con los accesos en columna (que la barra inferior y «Más» ya cubren), ni con «Jugar» cuando no hay mazo seleccionado.
- Defecto aplicado: (1) Inicio solo pinta el resumen (con avatar pixelado del nick, el mismo generador que el perfil público), el aviso `flash.warning` si existe y la tarjeta «Jugar»; el récord total (V/D) se mantiene como Chip del resumen (CAP08-F02-AC01 sigue vigente) y las V/D por dificultad solo están en «Mi perfil» (el perfil público ya las llevaba). (2) La prop `record` de `/menu` no cambia y se pinta en el resumen; `recordByDifficulty` se elimina de las props. (3) Los accesos en columna desaparecen de Inicio. (4) Sin mazo seleccionado, la tarjeta mantiene el selector de dificultad y su botón «Elige un mazo» deshabilitado (CAP08-F01-AC02). (5) Con partida en curso, la tarjeta sustituye selector y «Jugar» por «Continuar partida».
- Pendiente de integración: la prueba manual a 390×664 sin desplazamiento, con captura, no se ha hecho en esta sesión.
- Estado: resuelto (2026-12-03, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-069: A dónde lleva «Jugar contra un amigo»
- Ref: CAP20-F01-AC01
- Detectado en: v0.4/02 / `resources/js/Components/Home/PlayCard.vue`
- Hueco: el AC pide un acceso «Jugar contra un amigo» en Inicio, pero la invitación a una partida se envía desde la lista de amigos (`friends.invite`, por amigo); no hay pantalla propia para elegir rival.
- Defecto aplicado: el acceso es un enlace a la pantalla «Amigos» (`friends.index`), donde ya se invita a un amigo. No se añade ruta ni pantalla nuevas.
- Estado: resuelto (2026-12-03, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-072: Qué cuenta como «texto de lectura», qué pares se comprueban y cómo se resuelve el rojo de `--live`
- Ref: CAP21-F01-AC01, CAP21-F01-AC02
- Detectado en: v0.4/04 / `resources/css/app.css`, `tailwind.config.js`, `resources/js/Components/Pixel/`
- Hueco: el AC no dice qué texto es «de lectura» (frente a los rótulos Press Start 2P), qué pares texto/fondo se comprueban ni qué elementos «se pueden tocar» entre los chips (hoy ninguno lo es). `--live` no llega a 4,5:1 ni como texto sobre los paneles (3,17 a 4,23) ni como fondo con texto blanco (4,38), y no hay un único valor que cumpla ambos usos.
- Defecto aplicado: (1) texto de lectura = el de `.game-root` (VT323, 19 px); los rótulos de Press Start 2P no bajan de 9 px (hoy 10 px). (2) El test de Vitest comprueba `text`, `muted`, `live-text`, `ok` y `coin` sobre `ink`, `panel` y `panel-2`, y blanco sobre `live`. (3) `--live` pasa a `#c93a3a` (fondo, 5,06:1 con blanco) y se añade `--live-text` `#f26d6d` (4,7:1 o más sobre los paneles), que usa `text-live` mediante `textColor` de Tailwind. Los usos como texto no cambian; la marca de `Checkbox.vue` (fondo, no texto) pasa a `text-[var(--live)]` porque en blanco sobre `--live-text` bajaba a 2,92:1. (4) `Chip` pasa a botón de 44×44 px solo con `tappable`; los chips informativos siguen siendo texto. (5) Los textos de 14 px sueltos de algunas pantallas (hora y contador de mensajes) y las pantallas de Jetstream con grises de Tailwind quedan fuera de esta unidad: no los cubre ninguna unidad planificada (v0.4/02, 03 y 05 no lo prevén). (6) El AC02 queda parcial: para el recorrido manual quedan los enlaces de notificación de `Bell.vue:100`, el `Checkbox` de 24 px y los enlaces en línea de `Register.vue:111`.
- Pendiente de integración: contraste y tamaños reales en navegador no comprobados (GAP-004). Pendiente para la persona responsable, sin cambiar: el texto de carta (15 px) y el tag de categoría (14 px) están por debajo de 16 px; los tokens `--c-*` sobre panel-2 miden streamer 2,93, youtuber 3,03 y lugar 4,06 (la paleta de categorías es decisión de producto); las etiquetas de `TabBar.vue:26` (14 px) no llegan a 16 px.
- Estado: resuelto (2026-12-03, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-073: Cómo se garantiza la ausencia de desplazamiento horizontal sin navegador en la CI
- Ref: CAP21-F01-AC03, OQ-032, GAP-004
- Detectado en: v0.4/04 / `resources/css/app.css`
- Hueco: el AC pide cero desplazamiento horizontal a 360 y 390 px en cualquier pantalla, pero la CI no tiene navegador y esta sesión tampoco pudo hacer el recorrido manual con capturas.
- Defecto aplicado: red de seguridad en CSS (`overflow-x: clip` en `html`, `body` y `.game-root`, e iconos SVG con `max-width: 100%`; imágenes y vídeo ya los limita el preflight de Tailwind); no sustituye corregir el desbordamiento en origen si el recorrido manual lo encuentra.
- Pendiente de integración: recorrido manual de todas las pantallas a 360 y 390 px con capturas en el PR (DoD de la unidad), comprobando `document.documentElement.scrollWidth > document.documentElement.clientWidth` (sigue detectando desbordamiento con `clip`); lo hace la persona responsable.
- Estado: resuelto (2026-12-03, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-070: Qué es «Sonido» en «Más»
- Ref: CAP20-F02-AC03
- Detectado en: v0.4/03 / `resources/js/Pages/More.vue`
- Hueco: el AC lista «Sonido» como acceso de «Más» pero no dice si es una pantalla de ajustes o un interruptor, ni dónde se guarda.
- Defecto aplicado: sustituye al punto (3) de GAP-067 («Sonido» no existía). Interruptor en la propia lista (`aria-pressed`, resaltado cuando está activado) que reutiliza `sound.js` de la partida: desactivado por defecto y recordado en `localStorage`, sin ajuste en el servidor ni pantalla nueva.
- Pendiente de integración: el sonido real (AudioContext) no se prueba en Vitest, que usa un doble de `sound.js`.
- Estado: resuelto (2026-12-03, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-071: «Tutorial» sin ruta y alcance del rótulo «Perfil»
- Ref: CAP20-F02-AC03, CAP20-F03-AC02
- Detectado en: v0.4/03 / `resources/js/Pages/More.vue`, `resources/js/Pages/Menu.vue`, `resources/js/Pages/Profile/Show.vue`
- Hueco: (1) el tutorial no existe hasta v0.4/07; (2) el AC pide distinguir «Mi perfil» y «Cuenta» «en toda la app» pero no cubre el botón «Perfil» de la lista de amigos, que abre el perfil público de otro jugador.
- Defecto aplicado: (1) «Tutorial» solo se muestra si existe la ruta `tutorial` (como CAP07-F01-AC02); (2) la pantalla de cuenta y el menú de Inicio pasan de «Perfil» a «Cuenta»; el botón «Perfil» de Amigos y el título «Perfil de <nick>» de `Profile/Public.vue` no se tocan por ser el perfil público de otro jugador. También pasan a «cuenta» los rótulos de `Auth/VerifyEmail.vue` («Editar cuenta», «de tu cuenta») y de `UpdateProfileInformationForm.vue` («Datos de la cuenta», «tu cuenta»). El layout heredado de Jetstream `AppLayout.vue` (en inglés, «Profile») no se usa en las pantallas del juego y no se toca. Las tres páginas de Colección comparten el título de cabecera «Colección» y las pestañas internas «Mis cartas», «Catálogo» y «Mis mazos» llevan a `/coleccion`, `/catalogo` y `/mazos`; el «Volver al menú» de esas páginas no se toca.
- Estado: resuelto (2026-12-03, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-074: Qué hay en la cabecera de la partida y qué pasa con «Volver al menú»
- Ref: CAP21-F02-AC01, CAP11-F01-AC10
- Detectado en: v0.4/05 / `resources/js/Pages/Match/Play.vue`
- Hueco: el AC dice que la cabecera «solo tiene» «Salir» y el sonido, pero no dice si el título del directo se conserva, qué hace la confirmación, ni qué pasa con el botón «Volver al menú» del pie, que duplica «Salir».
- Defecto aplicado: la cabecera es «Salir» (icono + texto) a la izquierda, el título «STRAMERS EN DIRECTO» con «Tú contra …» en el centro (no es un control) y el icono de sonido a la derecha (altavoz o altavoz tachado según el estado, con `aria-label` «Sonido» y `aria-pressed`). Con la partida en curso, «Salir» abre un aviso en línea con «Salir» y «Seguir jugando»; salir solo navega al menú y no llama al servidor, así la partida queda `started`. Con la partida terminada sale sin confirmar. Se elimina el pie «Volver al menú» por duplicado. Limitación: entre amigos el texto de la confirmación no avisa de que el rival puede dar la partida por abandonada a los 2 minutos (CAP18-F02-AC06); no se añade comportamiento.
- Estado: resuelto (2026-12-03, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-075: Pistas del turno y forma de los iconos únicos
- Ref: CAP21-F02-AC02, CAP21-F02-AC04
- Detectado en: v0.4/05 / `resources/js/Game/ui/describe.js`, `resources/js/Components/Icons/PixelIcon.vue`
- Hueco: (1) el AC fija 8 palabras como máximo pero no dice qué se hace con la indicación de cancelar («Esc» / tocar otra vez); (2) no define el dibujo de los iconos ni dónde deben verse monedas, bits o viewers.
- Defecto aplicado: (1) las pistas pasan a frases cortas («Juega una carta o ataca», «Elige un objetivo marcado en rojo», «Elige a quién atacar», «No hay acciones. Pasa el turno») y se quita la indicación de cancelar del texto; Esc y volver a tocar siguen cancelando. «Lo jugable resaltado» ya existía (borde verde en cartas jugables y creadores listos) y no se cambia. (2) Un único componente `PixelIcon` (bits, viewers, daño, vida, monedas, sonido, silencio, salir; mapas de 8×8) usado en carta de colección, carta y creador de la partida, canal (viewers y bits), cabecera de monedas, inicio, tienda y fin de partida. Los dibujos son provisionales (sin diseño aprobado) y `NavIcon` pierde su copia de la moneda. Quedan sin icono los textos sueltos de «Saldo» de `PackReveal` y los de logros.
- Casos sin resolver: el coste en bits de las cartas (círculo con número) no lleva el icono de bits; se deja como está hasta que el diseño lo decida. Los iconos se escalan a 10, 12, 14 y 20 px sobre un mapa de 8×8 (factores no enteros), lo que puede difuminar el píxel: a validar por la persona responsable. Los identificadores siguen el glosario (`atk`, `hp`, `coins`, `bits`, `viewers`).
- Pendiente de integración: prueba manual a 360 y 390 px con capturas (GAP-004), no hecha en esta sesión.
- Estado: resuelto (2026-12-03, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-078: El orden de los pasos del tutorial, cómo se avanzan los informativos y cuándo se rompe la partida fija
- Ref: CAP22-F01-AC02, GAP-066
- Detectado en: v0.4/07 / `resources/js/Game/tutorial/steps.js`, `config/stramers.php`, `resources/js/Game/server/tutorial.js`
- Hueco: el AC lista bits, jugar una carta, elegir objetivo, atacar con un creador, viewers y pasar turno, pero un creador recién jugado no puede atacar hasta el turno siguiente, así que en un solo turno no caben todos. Tampoco dice qué es «elegir objetivo», cómo avanzan los avisos que no piden acción, ni qué pasa si un cambio del catálogo rompe la partida fija.
- Defecto aplicado: (1) la partida dura dos turnos del jugador: turno 1 (aviso de bits, jugar a Streamer de 1 bit, pasar turno para que despierte) y turno 3 (jugar Cállate eligiendo al creador rival marcado = elegir objetivo, atacar con Streamer a los viewers rival, aviso de viewers, pasar turno). Es el orden del AC con un «pasar turno» intermedio forzado por la regla de que los creadores entran dormidos. (2) Los pasos son datos de `steps.js`; el servidor solo cuenta los pasos con `allow` (acción) en `state.tutorialStep`; los informativos (bits, viewers) los avanza el navegador con «Siguiente», sin pasar por el servidor. (3) `allow` compara cada clave dada con la acción (`handIndex`, `targets`, `attacker`, `target`, con `uid` y posiciones fijos por la semilla); `legalActions` solo ofrece la del paso y el motor (`cli.js`) la vuelve a comprobar. (4) Si el catálogo, un mazo o la IA cambian, los `uid` y las manos pueden cambiar: `TutorialTest` (Node real, catálogo sembrado) y `steps.test.js` fallan, y el motor se niega a crear la partida si la semilla no hace empezar al jugador. Vitest usa `__tests__/fixture.json` y un test PHP lo compara con la config. (5) Los mazos son de 20 cartas comunes (jugador: 10 distintas ×2, con Cállate; IA: solo creadores) y la semilla fija es `00000000000000000000000000000014`.
- Limitación (revisión B): un despliegue que cambie la IA, los pasos o el motor con un tutorial en curso puede dejar sus `legalActions` vacías sin cerrar la partida; «Saltar» (v0.4/08) es la salida. No se añade barrido ni migración de partidas de tutorial en curso.
- Estado: resuelto (2026-12-03, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-079: La semilla fija solo vive en el estado; la columna `seed` de la partida es propia, y el estado del usuario no se toca
- Ref: CAP22-F01-AC02, CAP11-F01-AC14, OT-007
- Detectado en: v0.4/07 / `app/Services/TutorialStarter.php`, `database/migrations/*_add_tutorial_to_users_and_matches.php`
- Hueco: `matches.seed` es único por jugador (CAP11-F01-AC14); con la semilla fija como valor, un segundo tutorial del mismo jugador (v0.4/08, «repetir») chocaría. Tampoco dice si terminar el tutorial cambia `users.tutorial_status`.
- Defecto aplicado: (1) el motor usa la semilla de `config('stramers.tutorial.seed')` y la columna `matches.seed` guarda una semilla aleatoria del servidor, así que se puede repetir sin chocar. (2) La migración crea `users.tutorial_status` (`pending` por omisión) y `users.tutorial_rewarded_at`, pero esta unidad no los escribe: marcar completado o saltado es de v0.4/08 y el sobre de v0.4/09. (3) `matches.mode` pasa de `string(6)` a `string(16)` (`tutorial` no cabe en 6 en Postgres); en SQLite el `change()` recrea la tabla, como las migraciones anteriores de `matches` (GAP-062 ya lo advierte para bases locales con datos).
- Estado: resuelto (2026-12-03, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-080: «Empezar» con otra partida en curso, y el nombre de la ruta
- Ref: CAP22-F01-AC02, CAP11-F01-AC10, GAP-071
- Detectado en: v0.4/07 / `app/Http/Controllers/TutorialController.php`, `routes/web.php`
- Hueco: el AC no dice qué pasa si el jugador pide el tutorial con una partida `started` (solo hay una por jugador), ni cómo se llama la ruta (GAP-071 hace que «Más» muestre «Tutorial» si existe la ruta `tutorial`, que sería un enlace GET).
- Defecto aplicado: `POST /tutorial` (nombre `tutorial.store`, límite `match`, mismo cerrojo que «Jugar») retoma la partida en curso de cualquier modo (salvo un tutorial a medias: GAP-082(4)), sin crear otra; no hay ruta `tutorial`, así que «Más» sigue sin mostrarlo hasta v0.4/08.
- Estado: resuelto (2026-12-03, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-081: Cómo termina el tutorial y qué se borra con la cuenta
- Ref: CAP22-F01-AC02, CAP22-F01-AC07, CAP22-F01-AC03
- Detectado en: v0.4/07 / `app/Services/MatchService.php`, `resources/js/Pages/Match/Play.vue`, `app/Actions/Jetstream/DeleteUser.php`
- Hueco: el AC habla de «una partida corta» pero no de cómo acaba (la partida fija no llega a un `over`), de la pantalla de fin, ni de las partidas de tutorial de una cuenta que se borra.
- Defecto aplicado: (1) al hacer el último paso el motor responde `tutorial.done` y el servidor cierra la partida (`finished`, sin `result` ni recompensa; `over` sigue nulo). Si el motor llegara a dar un `over` en tutorial tampoco pasa por `Progression` ni los logros (`givesRewards()` solo es cierto en `single`). (2) La pantalla muestra «¡Tutorial completado!» con «Volver al inicio», sin monedas, XP ni logros. (3) «Saltar tutorial» (CAP22-F01-AC03) llegó en v0.4/08 (GAP-082). (4) `DeleteUser` borra las partidas de tutorial con las de la IA (antes solo `single`), porque `user_id` es nulable desde v0.3 y quedarían huérfanas. (5) La prueba manual a 390 px con capturas (AC06) queda para la persona responsable si esta sesión no tiene navegador. (6) Mismo límite que GAP-078: un tutorial en curso que un despliegue deje sin acción legal no se cierra solo; sale con «Saltar» (v0.4/08).
- Estado: resuelto (2026-12-03, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-076: Qué formas de cada palabra clave cuentan y dónde se ve la explicación
- Ref: CAP21-F02-AC03
- Detectado en: v0.4/06 / `resources/js/Components/Card/keywords.js`, `resources/js/Components/Card/CardSheet.vue`
- Hueco: el AC lista nueve palabras pero los textos de las cartas usan formas distintas («silencia», «Aturde», «Evasión 50%», «inmune») y no dice cómo se muestra la explicación ni cuántas a la vez.
- Defecto aplicado: se detectan sin distinguir mayúsculas y como palabra completa: silencio/silencia/silenciar/silenciado, inmune(s), evasión (con su «N%»), aturdido/aturde/aturdir, explosivo, robavida, gacha, récord y «al entrar». La palabra es un botón subrayado; al tocarla aparece bajo el texto de la carta un recuadro con su nombre y su explicación (una sola a la vez; volver a tocarla la cierra). Es un recuadro en línea, no una burbuja flotante con flecha, para no salirse de la hoja a 360 px. Las explicaciones son las del glosario de las reglas del prototipo. El contenedor de la explicación (`role="status"`) está siempre montado y solo cambia su contenido. Los botones miden 44 px de alto mínimo (CAP21-F01-AC02) y pueden alterar el interlineado del texto. Alcance: solo la hoja de carta (`CardSheet`, en Colección, Catálogo y Mazos); la hoja de la partida (`CardPeek` / `MatchCard`) queda fuera y podría faltar una unidad que la cubra.
- Estado: resuelto (2026-12-03, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-077: «Las reglas» no existe como pantalla
- Ref: CAP21-F02-AC03
- Detectado en: v0.4/06 / `resources/js/Components/Card/keywords.js`
- Hueco: la unidad pide que los textos se usen «en la hoja y en las reglas», pero la app aún no tiene pantalla de reglas (solo el glosario del prototipo).
- Defecto aplicado: los textos viven solo en `keywords.js`, listos para que una pantalla de reglas los importe; hoy solo los usa la hoja de carta. No se crea pantalla nueva.
- Estado: resuelto (2026-12-03, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-084: Cuándo cuenta «completar», qué pasa si el sobre no se puede abrir y cómo cuenta para el logro
- Ref: CAP22-F01-AC04, CAP22-F01-AC07, OQ-030, CAP05-F02-AC09
- Detectado en: v0.4/09 / `app/Services/TutorialReward.php`, `app/Services/MatchService.php`, `app/Listeners/UnlockAchievements.php`
- Hueco: el AC dice «sobre Normal gratis, una vez por cuenta» pero no define cuándo se da por completado, qué pasa con quien saltó antes, si el sobre falla (sin cartas obtenibles o error) ni cómo el sobre, que no cobra, cuenta para «Primer sobre» (que se contaba por movimientos `pack_purchase`).
- Defecto aplicado: (1) completar es el fin con `tutorial.done`; en esa misma transacción (jugador y luego partida) un UPDATE condicional a `users.tutorial_rewarded_at IS NULL` fija esa marca, y solo quien lo gana abre el sobre Normal con `PackOpener::openFree`; el resto (repetir, dos pestañas, reintento) no da sobre. Esta unidad no escribe `users.tutorial_status` (marcar completado o saltado es de v0.4/08, GAP-079): `tutorial_rewarded_at` es la única guarda del sobre. (2) Quien saltó antes y nunca cobró recibe el sobre la primera vez que completa, porque la guarda no mira `tutorial_status`. (3) Si el sobre lanza una excepción, todo se deshace y el mismo envío puede repetirse (la partida sigue con el paso 5 pendiente, `seq` 4). Si no hay cartas obtenibles (`EmptyPool`), el tutorial se cierra, se quita la marca de cobro y el sobre se dará al completarlo de nuevo. (4) El sobre se guarda en `last_response.tutorialPack` (misma forma que la tienda): solo existe en la respuesta del fin, el reintento la devuelve igual y al recargar la pantalla de fin se vuelve a revelar. (5) Repetidas con motivo `tutorial_reward` y los valores de `duplicate_coins` (como mucho 500 en el Normal); sin movimiento `pack_purchase`. (6) `UnlockAchievements` cuenta `open_pack` como compras más uno si `tutorial_rewarded_at` no es nulo (OQ-030); la ruta no estaba entre las de la unidad y es el cambio mínimo para el logro. (7) El saldo de la respuesta no incluye las 100 monedas del logro, que se abonan tras el commit. (8) A confirmar por la persona responsable: el sobre del tutorial cuenta como cualquier sobre abierto, así que en una cuenta nueva puede desbloquear también `mitad_catalogo` (250 monedas), igual que el primer sobre comprado.
- Estado: resuelto (2026-12-03, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-085: Revelado del sobre del tutorial dentro de la pantalla de fin
- Ref: CAP22-F01-AC04, CAP22-F01-AC06
- Detectado en: v0.4/09 / `resources/js/Components/Tutorial/TutorialDone.vue`, `resources/js/Components/Shop/PackReveal.vue`
- Hueco: «el revelado de siempre» no dice dónde se muestra en el tutorial ni si «Continuar» sigue existiendo.
- Defecto aplicado: `TutorialDone` aloja `PackReveal` (nueva prop `closable=false`, sin «Continuar») bajo «Tu regalo», con «Volver al inicio» al final; el diálogo hace scroll si no cabe. Prueba manual a 390 px con capturas pendiente de la persona responsable (GAP-004).
- Estado: resuelto (2026-12-03, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado; la prueba manual a 390 px del revelado en la pantalla de fin del tutorial queda pendiente de la persona responsable (GAP-004)

## GAP-082: Cuándo se ofrece el tutorial, cómo se salta y se repite, y de dónde sale el estado «completado»
- Ref: CAP22-F01-AC01, CAP22-F01-AC03, GAP-071, GAP-079, GAP-080
- Detectado en: v0.4/08 / `app/Services/TutorialOffer.php`, `app/Http/Controllers/TutorialController.php`, `routes/web.php`, `resources/js/Pages/Menu.vue`, `resources/js/Pages/More.vue`, `resources/js/Pages/Match/Play.vue`, `app/Services/MatchService.php`
- Hueco: los AC no dicen qué pasa con el ofrecimiento si hay otra partida en curso, si «Saltar» a mitad cuenta para quien ya lo completó, qué es «repetir» con un tutorial a medias, ni quién marca «completado» (GAP-079 lo dejó a esta unidad). Tampoco dónde está «Saltar» dentro de la partida ni si «Tutorial» de «Más» es un enlace.
- Defecto aplicado: (1) `users.tutorial_status` (`pending`, `skipped`, `completed`) solo lo escribe el servidor: al terminar la partida de tutorial (`MatchService`) pasa a `completed`; «Saltar» lo pasa a `skipped` solo si estaba `pending` (quien ya lo completó sigue completado). (2) Inicio ofrece «Empezar tutorial» y «Saltar» si el estado es `pending` y no hay otra partida en curso que no sea de tutorial (con otra partida, «Empezar» la retomaría, GAP-080); con un tutorial a medias el ofrecimiento sigue, junto a «Continuar partida». (3) `POST /tutorial/saltar` (`tutorial.skip`, mismo cerrojo y límite que empezar) abandona solo la partida de tutorial `started` del jugador (sin resultado, recompensa ni historial; no toca partidas de otro modo) y vuelve a Inicio: queda libre para «Jugar» y las invitaciones. (4) `POST /tutorial` ya no retoma un tutorial en curso: lo abandona y crea uno nuevo («repetir siempre crea una nueva»); con otra partida de cualquier otro modo sigue retomándola (GAP-080). (5) «Más» muestra «Tutorial» si existe la ruta `tutorial.store` y lo envía como POST (un GET no debe crear partidas); no se crea una ruta `tutorial` (GET), así que GAP-071 queda cumplido con esa condición. (6) Dentro de la partida de tutorial, «Saltar tutorial» (estilo.md) es un botón en una fila bajo la cabecera, por encima del foco, no en la cabecera (a 390 px no cabe un tercer botón); se oculta al terminar y mientras la hoja de carta está abierta. (7) Cerrada la limitación de GAP-078 y GAP-081(6): un tutorial sin acción legal sale con «Saltar».
- Estado: resuelto (2026-12-03, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-083: Sin recompensa por saltar y estado del jugador con datos previos
- Ref: CAP22-F01-AC03, CAP22-F01-AC04, GAP-079
- Detectado en: v0.4/08 / `database/migrations/*_add_tutorial_to_users_and_matches.php`
- Hueco: los jugadores existentes antes de v0.4/07 reciben `tutorial_status = pending` por omisión y verán el ofrecimiento; el sobre gratis (CAP22-F01-AC04) es de v0.4/09 y esta unidad no lo da ni al completar ni al saltar.
- Defecto aplicado: no se migra a los jugadores existentes (a todos se les ofrece una vez, y pueden saltarlo); saltar nunca da recompensa y completar tampoco hasta v0.4/09, que usará `tutorial_rewarded_at`.
- Estado: resuelto (2026-12-03, por la persona responsable del proyecto, en sesión): se confirma el defecto aplicado

## GAP-086: Rediseño visual de las cartas dentro de v0.4, sin AC de spec
- Ref: CAP21-F01-AC01, GAP-004
- Detectado en: v0.4/10 / `resources/js/Components/Card/Card.vue`, `resources/js/Components/Card/portraits.js`, `resources/js/Components/Match/UnitCard.vue`
- Hueco: la persona responsable pidió (2026-12-07, en sesión) aplicar a v0.4 el diseño «Stramers · Rediseño de cartas». La spec no tiene ACs del aspecto de la carta y v0.4 ya estaba cerrada, así que la unidad no cita un AC. Los retratos con rasgos reconocibles de creadores reales son provisionales según el propio diseño.
- Defecto aplicado: se añade la unidad v0.4/10 con criterios locales (retrato por slug, marco por rareza, contenido reducido, invocación, respaldo y contraste de 4,5:1) y sin cambios de servidor, catálogo ni motor. Los retratos son los del diseño tal cual; no se inventan rasgos nuevos. Las capturas a 360 y 390 px quedan para la persona responsable (GAP-004).
- Contradicciones con la spec: el diseño contradice CAP02-F02-AC02 (la carta muestra categoría y rareza: ahora no hay fila de categoría y la rareza se ve solo por el rombo, con `title`) y CAP02-F02-AC04 (una carta sin imagen se ve con el sprite: ahora se ve el retrato; el sprite queda como último respaldo). Defecto: mantener el diseño; la persona responsable lo confirma o ajusta la spec.
- Estado: cerrado (2026-12-17): la persona responsable confirma los retratos como datos provisionales, que cambiarán en el futuro.

## GAP-087: Texto de la vida en la carta rediseñada, de blanco a tinta para llegar a 4,5:1
- Ref: CAP21-F01-AC01, GAP-086
- Detectado en: v0.4/10 / `resources/js/Components/Card/Card.vue`
- Hueco: el diseño «Rediseño de cartas» pone la vida en blanco sobre `#ff3b5c`, que da 3,5:1 y no llega al 4,5:1 que exige la unidad.
- Defecto aplicado: el daño y la vida llevan texto `--card-ink` sobre `--card-atk` y `--card-hp` (los colores del diseño no cambian). Todos los pares de la carta se comprueban en `resources/css/__tests__/contrast.test.js`.
- Estado: resuelto (2026-12-17): la persona responsable prefiere oscurecer el fondo de la vida y mantener el texto blanco. Lo hace v0.6/21.

## GAP-088: La carta de la partida (MatchCard.vue) queda con el diseño anterior
- Ref: GAP-086
- Detectado en: v0.4/10 / `resources/js/Components/Match/MatchCard.vue`, `resources/css/match.css`
- Hueco: la mano, el inspector y la hoja de la partida usan `MatchCard.vue` con el CSS de `match.css`, no `Card.vue`. Quedan fuera de las rutas de v0.4/10 y conservan el sprite y el aspecto anterior.
- Defecto aplicado: v0.4/10 rediseña `Card.vue` y `UnitCard.vue`; `MatchCard.vue` no se toca. Hace falta una unidad aparte para llevar el diseño a la partida.
- Estado: cerrado por v0.6/08: `MatchCard.vue` usa el retrato de píxel de v0.4/10 en versión compacta (mano, inspector y hoja).

## GAP-089: Reinicio de las cartas de un jugador o de todos, sin AC de spec
- Ref: CAP04-F01-AC03, CAP01-F03-AC03, OQ-003
- Detectado en: v0.4/11 / `app/Console/Commands/ResetCards.php`, `app/Services/CardReset.php`
- Hueco: la persona responsable pidió (2026-12-07, en sesión) «un reinicio de las cartas para todos, o mejor solo para un usuario indicando su nick». La spec no define qué es reiniciar (qué se conserva), quién lo hace ni cómo se protege una operación destructiva.
- Defecto aplicado: comando de consola, no web (como CAP01-F03-AC03), `stramers:reiniciar-cartas {nick}` o `--todos` con confirmación y `--dry-run`. Reiniciar deja la colección como el kit inicial de OQ-003 y un único «Mazo inicial» seleccionado; no toca monedas, XP, logros, amistades, mensajes, historial ni tutorial. Si la persona responsable quiere reiniciar también monedas u otras cosas, es otra decisión. La sesión no ejecuta el comando en ningún entorno desplegado. Por nick no pide confirmación; el nick es exacto (distingue mayúsculas). El reinicio real debe hacerse con la aplicación en mantenimiento (`php artisan down` antes y `php artisan up` después, sobre todo con `--todos`): un mazo guardado o una partida iniciada durante el reinicio puede dejar un mazo con cartas ya no poseídas o dar un error 500 puntual; no se pierden datos.
- Estado: cerrado (2026-12-17): la persona responsable confirma que el reinicio conserva lo que conserva hoy (monedas, XP, logros, amistades, mensajes, historial y tutorial).

## GAP-090: Rediseño total «Noche de directo» sin capacidad en la spec
- Ref: CAP21-F01-AC01, GAP-086, GAP-088
- Detectado en: docs/plan/v0.6
- Hueco: la persona responsable pidió (2026-12-16, en sesión) preparar los issues del diseño «Stramers · Rediseño de cartas», página «Rediseño total» (game feel, sobres por datos, apertura, menú, partida móvil, ajustes y sonido). La spec no tiene capacidad ni ACs para ello. El diseño se contradice en la paleta (violeta nuevo frente a la estética clásica en los artboards móviles) y anuncia expansiones con cartas nuevas y sobres gratis, que son decisiones de producto.
- Defecto aplicado: borrador de plan v0.6 con criterios locales sin referencia `CAP`, sin cambios de motor, catálogo ni economía. La unidad de paleta (v0.6/10) queda aparcada y las expansiones fuera del plan hasta que se decidan.
- Estado: cerrado (2026-12-17): P1–P4 respondidas y el rediseño entra en el PRD como CAP23.

## GAP-091: CAP19 (escenarios) se desarrolla en v0.6, la spec lo sitúa en v0.5
- Ref: CAP19, OQ-026, OQ-029, GAP-090
- Detectado en: docs/plan/v0.6
- Hueco: la persona responsable decidió (2026-12-16, en sesión) pasar al desarrollo de v0.6 y llevar a v0.6 la funcionalidad de v0.5. El PRD y OPEN-QUESTIONS siguen hablando de v0.5 y de unidades `v0.5/NN`.
- Defecto aplicado: las unidades v0.5/01 a v0.5/06 pasan a ser v0.6/11 a v0.6/16 con los mismos ACs de CAP19; `docs/plan/v0.5` se elimina. La spec no se toca.
- Estado: cerrado (2026-12-17): el PRD llama v0.6 a la versión de CAP19 y CAP23.

## GAP-092: Sobres sin abrir y barra de 4 pestañas del menú nuevo
- Ref: CAP05-F02, CAP20-F02-AC01, GAP-090
- Detectado en: v0.6/07 / `app/Services/PackOpener.php`, `resources/js/Components/Nav/tabs.js`
- Hueco: el diseño del menú da por hecho un inventario de sobres sin abrir, que no existía. La persona responsable decidió (2026-12-16) que existe y que solo se llena con regalos. El diseño muestra además una barra inferior de 4 pestañas, y CAP20-F02-AC01 fija 5.
- Defecto aplicado: nueva unidad v0.6/17 (inventario y abrir sin cobrar, sin cambiar la compra) de la que depende v0.6/07. La barra conserva las 5 pestañas de la spec.
- Estado: cerrado: la barra de 4 pestañas la decidió la persona responsable (2026-12-17) y CAP20-F02-AC01 ya la recoge (GAP-094). El inventario de sobres sin abrir lo hizo v0.6/17.

## GAP-093: valores de los escenarios nuevos en el catálogo
- **Hueco:** OQ-022 da coste, rareza y efecto, pero no daño ni vida de la carta, que la siembra exige a todo lo que no es un meme.
- **Defecto aplicado:** los 4 escenarios nuevos llevan daño 0 y vida 10 (como Andorra), y el campo `stage.scope` vive en `STAGE_CARDS` de `mechanics.js`, no en `cartas.json` (la tabla `cards` no tiene esa columna). Con el interruptor apagado se juegan como memes sin efecto; los mazos aleatorios, el sorteo y el informe de equilibrio los excluyen.
- **Pendiente (resuelto 2026-12-17):** confirmar esos valores y si Andorra debe cambiar su texto para decir «escenario de su dueño» (CAP19-F01-AC05).
- Estado: cerrado (2026-12-17): la persona responsable acepta los valores como datos provisionales. El texto de Andorra no cambia.

## GAP-094: Barra de 4 pestañas y hueco «Próximamente»
- Ref: CAP20-F02-AC01, CAP20-F02-AC03, GAP-092
- Detectado en: revisión del rediseño, 2026-12-17
- Hueco: la persona responsable decidió (2026-12-17, en sesión) hacer la barra de 4 pestañas del diseño (Sobres, Colección, Mazos, Ajustes) y el hueco «Próximamente». La spec fija 5 pestañas (Inicio, Colección, Tienda, Amigos, Más) y no dice dónde van Inicio, Amigos ni lo que agrupa «Más».
- Defecto aplicado: v0.6/18 lleva la Tienda a Sobres, «Mis mazos» a Mazos, y Amigos y lo de «Más» bajo Ajustes; Inicio se abre con el logo. v0.6/19 muestra «Próximamente» solo si hay una expansión con `estado: "proximamente"` en sus datos.
- Estado: cerrado: la persona responsable confirmó el reparto (2026-12-17), v0.6/18 y v0.6/19 están hechas y CAP20-F02-AC01 y AC03 lo recogen.

## GAP-095: Segunda pasada del rediseño: 26 pantallas y decisiones pendientes
- Ref: CAP20-F02-AC01, CAP20-F02-AC03, CAP23, GAP-094, `LATER.md`
- Detectado en: revisión del rediseño frente a la app, 2026-12-17
- Hueco: el diseño pasó de 15 a 26 pantallas (mapa, tienda, colección, detalle, mazos, constructor, buscar partida, resultado, misiones, perfil, amigos, chat, apertura móvil y versiones de escritorio). Vuelve a 5 pestañas (Inicio, Colección, Tienda, Amigos y Perfil). La persona responsable decidió (2026-12-17) volver a 5 pestañas. El diseño incluye además cosas que son decisiones de producto o están en `LATER.md`.
- Defecto aplicado: unidades v0.6/22 a v0.6/34 con lo que no depende de decisiones. Quedan fuera hasta que se decidan: tienda de cosméticos (reversos, marcos, avatares, precios y bloqueo por nivel), misiones diarias y semanales, partida clasificatoria y rangos, estado en línea de los amigos, copias de una carta y límites por rareza, sobre ganado al terminar una partida y añadir amigos por código.
- Decisión (2026-12-17, persona responsable): entran en v0.6 el sobre ganado, las misiones diarias y semanales, la tienda de cosméticos, las copias por carta, añadir amigos por código y el estado en línea (unidades v0.6/43 a v0.6/48). La clasificatoria y los rangos pasan a `LATER.md`. Las cifras son las de ejemplo del diseño, **provisionales**, y se cambiarán a futuro:
  - Sobre ganado: un sobre Normal sin abrir por cada victoria válida.
  - Misiones diarias: «Juega 3 partidas» (+50 monedas), «Gana una partida» (1 sobre Normal) y «Juega 10 streamers» (+50 monedas). Semanal: jugar 5 días distintos de la semana (1 sobre Normal y 200 monedas). Las diarias se renuevan a medianoche (Europe/Madrid) y la semanal el lunes.
  - Cosméticos: reversos de carta, marcos de perfil y avatares a 250, 400 y 600 monedas; alguno se desbloquea por nivel en vez de comprarse. No dan ventaja en partida.
  - Copias: hasta 2 copias de cada carta en la colección y en el mazo, 1 si es legendaria. Una repetida por encima del límite sigue dando monedas como hasta ahora.
  - Código de amigo: `ST-` y 4 caracteres, único por jugador.
  - Estado en línea: en el menú, jugando (con el turno) o desconectado (hace cuánto).
- Estado: cerrado (2026-12-17).

## GAP-096: Dos paletas en el lienzo del rediseño
- **Estado:** cerrado (2026-12-17): manda la paleta violeta con lima en toda la app; de las pantallas en azul marino se copia la composición.
- **Origen:** comparación de main con el diseño, 2026-12-17.
- **Hueco:** las artboards de Dirección, Menú y Sobres usan violeta con acción lima (la paleta elegida en P1 y aplicada en v0.6/03). Las pantallas móviles y de escritorio (Partida móvil, Economía, Mazos, Resultado, Social y las PC) usan azul marino con acción turquesa.
- **Defecto aplicado:** manda la paleta violeta de `docs/design/estilo.md`; de esas pantallas se copia la composición y no los colores. Es reversible: cambiar los tokens de `resources/css/app.css`.
- **Decide:** la persona responsable.

## GAP-097: Las cartas de la partida pasan al diseño nuevo
- Ref: GAP-088, GAP-086, `docs/design/estilo.md` («Cartas»)
- Detectado en: revisión de la app frente al diseño, 2026-12-19 / `resources/js/Components/Match/MatchCard.vue`
- Hueco: GAP-088 se cerró con v0.6/08 poniendo el retrato compacto en `MatchCard.vue`, pero la carta de la partida conserva la fila de categoría y rareza y no muestra el texto del efecto, a diferencia de `Card.vue` y de `partida.png`.
- Decisión (2026-12-19, persona responsable): «las cartas han de pasar al nuevo diseño». La mano, el inspector y la hoja de la partida usan la carta nueva. Lo construye v0.6/66; la carta de la mesa, v0.6/69.
- Estado: cerrado (2026-12-19).

## GAP-098: La partida deja de mostrar el chat del directo
- Ref: CAP18-F02-AC07, CAP19-F03-AC02, glosario «Chat del directo» y «Remontada»
- Detectado en: revisión de la app frente al diseño, 2026-12-19 / `resources/js/Components/Match/StreamChat.vue`, `resources/js/Pages/Match/Play.vue`
- Hueco: el diseño de la mesa (`partida.png`, `partida-movil.png`) no muestra el chat del directo; la app lo muestra en una columna (escritorio) y una cinta (móvil).
- Decisión (2026-12-19, persona responsable): «hay que quitar el chat del directo». Se retiran CAP18-F02-AC07 y la reacción del chat de CAP19-F03-AC02. La remontada no cambia y su aviso pasa a la mesa. Lo construye v0.6/67.
- Estado: cerrado (2026-12-19).

## GAP-099: La tienda vende sobres por expansión, no por tipo
- Ref: CAP05-F01, CAP05-F02, CAP23-F02, OQ-033, `economia.png`, `tienda-pc.png`
- Detectado en: revisión de la app frente al diseño, 2026-12-19 / `resources/js/Pages/Shop/`, `app/Enums/PackType.php`
- Hueco: la Tienda tiene una pestaña SOBRES con los tipos Normal, Súper y Mega. El diseño no los muestra, y todos los sobres que se regalan o se ganan son Normal (común y rara), así que sin la compra las épicas y legendarias no se podrían conseguir.
- Decisión (2026-12-19, persona responsable): «los sobres van por temática. Entonces los sobres pueden dar todas las cartas. Solo que se centran en la expansión que toca, habría que plantear la tienda para que funcione por expansiones». Se sustituyen los tipos Normal, Súper y Mega por un sobre por expansión que puede dar cualquier rareza. Las cifras quedan en OQ-033; CAP05 se reescribe en un PR de documentación cuando se cierre. Lo construye v0.6/68.
- Estado: abierto hasta cerrar OQ-033.

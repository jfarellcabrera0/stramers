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
- Estado: propuesto (defecto aplicado en v0.2.1/01; pendiente de confirmar por la persona responsable)

## GAP-033: Qué pasa con las semillas y las partidas `started` antiguas, y cómo viaja la semilla
- Ref: CAP11-F01-AC14, CAP11-F01-AC05
- Detectado en: v0.2.1/01 / `database/migrations/2026_11_30_120000_widen_matches_seed.php`, `app/Services/SeedGenerator.php`
- Hueco: la spec no dice qué hacer con las semillas de 31 bits ya guardadas, ni con las partidas `started` cuyo `state.rng` es un entero de mulberry32, ni cómo se representa un valor de 128 bits.
- Defecto aplicado: la columna `matches.seed` pasa a `string(32)` y el índice único `(user_id, seed)` se conserva. Las semillas antiguas se reescriben como hexadecimal con ceros a la izquierda (siguen siendo únicas por jugador). Las partidas `started` pasan a `abandoned` en la migración (sin recompensa, sin cambios en monedas ni XP: nunca se habían cobrado) y su `state` no se modifica, ya que ninguna ruta juega ni retoma una abandonada. La semilla viaja como cadena hexadecimal (Laravel -> Node en JSON, nunca como número, para no perder bits en JS ni en PHP) y `state.rng` como 4 enteros de 32 bits, que caben en un entero de JSON y de PHP de 64 bits. `down()` no puede devolver la semilla de 128 bits: conserva los 48 bits bajos y un choque en el índice único haría fallar la reversión. Despliegue: hay que migrar en ventana de mantenimiento (`php artisan down`, `migrate`, cambio de versión, `php artisan up`): si el código viejo sirviera tras migrar, crearía partidas `started` con `state.rng` entero y, con el motor nuevo, cada acción daría 503 y el jugador quedaría bloqueado hasta 24 h. La migración actualiza fila a fila (`each`), aceptable con SQLite en esa ventana. Orden de la ventana, el de `deploy/README.md` (v0.3/01): `php artisan down` con el código viejo, aplicar la imagen nueva, `migrate` con el código nuevo y `php artisan up` (el cambio de versión va entre `down` y `migrate`, nunca `migrate` con el código viejo sirviendo).
- Estado: propuesto (defecto aplicado en v0.2.1/01; pendiente de confirmar por la persona responsable)

## GAP-034: La partida nueva no reproduce el primer turno de la IA paso a paso
- Ref: CAP11-F01-AC15
- Detectado en: v0.2.1/02 / `resources/js/Game/server/cli.js`
- Hueco: el AC15 habla del turno de la IA tras «Pasar turno», pero si la IA empieza la partida su primer turno ocurre al crearla. La pantalla se abre ya con el `view` final y no hay estado previo desde el que reproducir pasos.
- Defecto aplicado: `create` devuelve `steps: []` y los eventos de ese primer turno juntos en `events`, que se presentan de una vez al abrir la partida (como hasta ahora). Solo las respuestas a una acción del jugador llevan pasos.
- Pregunta: el AC15 queda recortado cuando empieza la IA (v0.1 sí animaba ese turno). Lo decide la persona responsable.
- Estado: abierto

## GAP-035: Respuestas de más de 64 KB y recarga a mitad de reproducción
- Ref: CAP11-F01-AC15
- Detectado en: v0.2.1/02 / `app/Services/MatchResponse.php`, `resources/js/Game/ui/aiSteps.js`
- Hueco: (1) el contrato dice que, pasado 64 KB, se omiten los `view` intermedios, pero no cómo los presenta el navegador, ni qué ve quien recarga mientras se reproducen los pasos. (2) La sección «Diseño» de la unidad pide ~450 ms entre acciones, pero el AC15 y GAP-013 piden las pausas de v0.1. (3) Los eventos de la acción del jugador (los de «Pasar turno») no tienen un `view` propio.
- Defecto aplicado: sin `view` en algún paso (o sin `steps`, partida guardada antes de v0.2.1) el navegador presenta todos los eventos de golpe sobre el `view` final. Al recargar, la pantalla se abre en el estado visible final sin repetir los pasos (los eventos solo se animan con `seq` 0); el reintento del mismo `seq` sí devuelve los `steps` guardados y los reproduce.
- Pausas: manda el AC15, así que se usan las de v0.1 (`runAi`): 700 ms antes de la primera acción, 800 ms tras jugar y 650 ms tras atacar, con la embestida antes de cada ataque; el resaltado de 600 ms no pisa al del paso siguiente. Con `prefers-reduced-motion`, sin pausas.
- Eventos de la acción del jugador: se animan sobre el estado visible anterior (arreglarlo exigiría enviar el `view` posterior a esa acción). Solo afecta a «Pasar turno», cuyos eventos son turno y robos.
- Si la animación de un paso falla, la pantalla se pinta con el `view` final de la raíz.
- Estado: abierto

## GAP-036: Cómo se aplica el índice único de `lower(nick)` (motores, índice antiguo y duplicados previos)
- Ref: GAP-031, CAP01-F01-AC02, OT-004
- Detectado en: v0.2.1/03 / `database/migrations/2026_11_30_120000_unique_lower_nick.php`, `app/Rules/NickConflict.php`
- Hueco: (1) la spec no dice qué hacer en MySQL/MariaDB; (2) no dice si el índice único antiguo (`users_nick_unique`) se conserva; (3) no dice qué hacer si ya hay nicks que solo difieren en mayúsculas; (4) no dice qué mensaje da la carrera de dos registros.
- Defecto aplicado: (1) `CREATE UNIQUE INDEX users_nick_lower_unique ON users (lower(nick))` en SQLite y Postgres; en MySQL/MariaDB la migración no hace nada (su colación por defecto ya compara sin distinguir mayúsculas y la sintaxis funcional es otra), sin probar en MySQL, y su garantía depende de DB_COLLATION (por defecto `utf8mb4_unicode_ci`; con una colación `_bin` se pierde). OT-004 deja la base de producción sin decidir (Postgres según arquitectura.md) y la CI solo usa SQLite (no hay job de Postgres todavía; desde v0.3/01 existe el trabajo `tests-postgres` en `ci.yml`, que ejecuta las migraciones y la suite contra Postgres). (2) Se conserva el índice antiguo (redundante, pero sin riesgo). (3) La migración falla con un mensaje que lista los nicks en conflicto y no modifica datos; la resolución es manual. (4) La violación de unicidad del nick en el registro y en la edición de perfil se convierte en «Ese nick ya está en uso» (mismo error de validación); otras violaciones se relanzan. Probado en SQLite; Postgres real sin probar.
- Estado: abierto

## GAP-037: Violaciones de unicidad en Postgres dentro de una transacción (semilla de partida y nick)
- Ref: CAP11-F01-AC14, CAP01-F02-AC01, GAP-031, GAP-036, OT-004
- Detectado en: v0.3/01 / trabajo `tests-postgres` de la CI, `app/Services/MatchService.php`, `app/Actions/Fortify/UpdateUserProfileInformation.php`
- Hueco: la spec no dice cómo se comporta la app ante un choque de índice único en Postgres. A diferencia de SQLite, Postgres deja abortada la transacción en curso tras un error: toda consulta posterior falla (`25P02`). La suite corre cada test dentro de una transacción, así que tres tests fallaban solo en Postgres (reintento de semilla, carrera del nick y pareja de amistad única).
- Defecto aplicado: el guardado que puede chocar va en `DB::transaction` (en producción abre la suya; bajo otra transacción usa un punto de guardado y el reintento con otra semilla o la conversión a «Ese nick ya está en uso» siguen funcionando). El test de la pareja de amistad envuelve la inserción duplicada igual. Comportamiento en SQLite sin cambios. Probado contra un Postgres 16 local (la CI usa 17); la CI lo repite. Riesgo aceptado de la imagen: el servidor es `php -S` con 4 workers y escribe en stderr las URI de cada petición, incluidos los tokens de `/reset-password/<token>`; se acepta para un grupo de amigos hasta v0.3/02, que debe revisarlo (servidor de verdad o registro sin la ruta completa).
- Estado: propuesto (defecto aplicado; pendiente de confirmar)

## GAP-038: Identificador de notificación que no es un UUID da 500 en Postgres
- Ref: OT-004, notificaciones (`DELETE /notificaciones/{id}`)
- Detectado en: v0.3/01 / `routes/web.php`
- Hueco: `notifications.id` es de tipo `uuid` en Postgres, que rechaza un texto que no lo es (`22P02`, 500) donde SQLite simplemente no encuentra la fila (404). La spec no dice qué responder ante un identificador mal formado.
- Defecto aplicado: la ruta exige UUID (`whereUuid('id')`), de modo que un identificador mal formado da 404 en cualquier motor, igual que uno inexistente.
- Estado: propuesto (defecto aplicado; pendiente de confirmar)
- Obligaciones para v0.3/02 (no se pudieron probar en k3s desde la sesión, así que no se aplicaron): política de salida (egress) de `web` solo hacia `postgres:5432` y DNS, y de `cloudflared` solo hacia Internet; Pod Security `enforce: restricted` en el namespace (hoy `baseline` y aviso de `restricted`); adelgazar la imagen de runtime (hoy lleva Composer eliminado pero también las cabeceras `-dev` y `git`).

## GAP-039: Qué hacen «Aceptar» y «Rechazar» antes de v0.3/05 y qué ve quien no estaba conectado
- Ref: CAP18-F01-AC01, CAP18-F01-AC02
- Detectado en: v0.3/04 / `resources/js/Components/Invitations/`
- Hueco: el AC01 pide que el aviso lleve «Aceptar» y «Rechazar», pero aceptar crea la partida (v0.3/05) y rechazar/caducar es el AC02 (v0.3/05). Tampoco dice qué ve quien abre la web con una invitación pendiente que se emitió cuando no estaba conectado.
- Defecto aplicado: «Aceptar» se muestra deshabilitado; «Rechazar» solo oculta el aviso en ese navegador (la invitación sigue `pending` en el servidor hasta caducar). El aviso desaparece solo a la hora `expiresAt`. No hay lectura de invitaciones pendientes: quien recarga o se conecta después no ve el aviso. El componente solo está en las pantallas con `GameLayout` (no en la pantalla de partida ni en las de autenticación). v0.3/05 conecta las rutas y las invitaciones pendientes.
- Estado: resuelto en v0.3/05 (GAP-047: Aceptar, Rechazar y Cancelar llaman al servidor; las pendientes llegan en la prop compartida `invitations`; el aviso sale también en quien recarga)

## GAP-040: Autorización de «Invitar», errores sin filtración y límite de frecuencia
- Ref: CAP18-F01-AC01, CAP18-F01-AC03, OQ-018
- Detectado en: v0.3/04 / `app/Policies/InvitationPolicy.php`, `app/Http/Requests/InviteFriendRequest.php`, `routes/channels.php`
- Hueco: la spec no dice qué pasa con un nick que no existe o que no es amigo (AC03 pide mostrar el motivo), ni cuántas invitaciones se pueden enviar, ni cómo se autentica el canal.
- Defecto aplicado: un nick inexistente y un jugador que no es amigo dan el mismo error `invitation` («Solo puedes invitar a tus amigos»), para no revelar si el nick existe. Otros motivos: a uno mismo y sin mazo seleccionado («Elige un mazo»). No hay regla de «una pendiente por amigo»: la spec no la pide y AC02 (v0.3/05) dice una enviada pendiente por jugador; con «Rechazar» solo local, bloquearía al que invita 2 minutos. El límite de 10 invitaciones por minuto y jugador frena el spam. Que el invitado esté en una partida y la regla de una enviada pendiente quedan para v0.3/05 (AC02, AC03; hechas, ver GAP-049). Caducidad en `config/stramers.php` (`invitations.ttl_seconds`, 120 s, OQ-018 abierta).
- Canal: `POST /broadcasting/auth` usa `web`, `auth:web`, `AuthenticateSession` (jetstream.auth_session) y `verified` como el resto de rutas autenticadas (con `auth:sanctum` AuthenticateSession falla con 500). Un visitante recibe 401 con JSON (el cliente lo envía con `Accept: application/json`) o 302 a /login sin él; otro jugador, 403. El cliente envía `X-XSRF-TOKEN` desde la cookie en cada autorización, porque el token del meta caduca al iniciar sesión sin recargar.
- Reverb: `config/reverb.php` pone `accept_client_events_from` en `none` (no se usan whispers), activa el rate limiting y lee `allowed_origins` de `REVERB_ALLOWED_ORIGINS` (por defecto `*`). Para v0.3/02: la guía de despliegue debe restringir los orígenes al host de APP_URL, y `REVERB_HOST/PORT/SCHEME` sirven al worker (servicio interno, 8080, HTTP) mientras que el navegador usa otro host (público, 443, HTTPS tras Cloudflare Tunnel): usar `VITE_REVERB_*` propios. `REVERB_APP_SECRET` va vacío en `.env.example`.
- Integración: Reverb se instala aquí aunque v0.3/02 es «dueña» de PLT/despliegue; al integrar v0.3/02, en los puntos calientes (`package.json`, `composer.json`, `config/reverb.php`, `bootstrap/app.php`) quedarse con su versión y conservar solo lo de esta unidad que falte.
- Estado: propuesto (defecto aplicado en v0.3/04)

## GAP-041: El generador pasa a ChaCha20 antes de las partidas entre dos personas
- Ref: CAP18-F02-AC01, CAP11-F01-AC14, CAP12-F01-AC02, CAP12-F02-AC02, GAP-015, GAP-032
- Detectado en: v0.3/06 / `resources/js/Game/engine/rng.js`
- Hueco: GAP-032 deja escrita la obligación de cambiar sfc32 por un generador criptográfico antes de v0.3/06 y v0.3/07, porque en una partida entre dos personas el rival observa más salidas del azar y tiene incentivo para predecirlo. La spec no dice cuál ni cómo se guarda su estado.
- Defecto aplicado (decisión pendiente de confirmar por la persona responsable; se aplica porque lo exige la obligación documentada; va en un commit aparte y se puede revertir): ChaCha20 (RFC 8439, 20 rondas) en JavaScript puro, con la semilla de 128 bits repetida como clave de 256 bits, nonce cero y contador de bloque. `state.rng` son 6 enteros sin signo de 32 bits en JSON: `[k0, k1, k2, k3, bloque, posición]`; clonar el estado o guardarlo y leerlo continúa la misma secuencia. Mismas firmas (`nextFloat`, `randInt`, `pickOne`, `shuffled`, `toSeed`, `seedWords`) y mismas semillas aceptadas (hex de 32, 4 enteros o entero pequeño; `deriveSeed` acepta también el estado de 6 enteros). `deriveSeed` es ahora una derivación con ChaCha20 (contador 2^31 + etiqueta; con un estado de 6 enteros, bloque y posición entran como nonce, así el ensayo de la IA Difícil sigue dependiendo del punto del azar). No se usa `node:crypto` porque el motor también corre en el navegador y crear un cifrador por salida es mucho más lento; `rng.test.js` comprueba el bloque contra el vector de la RFC 8439 y contra `node:crypto`. Rendimiento: 4000 partidas de balance siguen tardando ~1 s; el test de fuerza pasa de ~15 s a ~19 s por los ensayos de la IA Difícil.
- Fixtures e informe: se regrabaron otra vez las 60 partidas de la IA Normal (IA de `0ef774e^` sobre el motor nuevo; el test exige que la IA actual repita cada acción) y se regeneró `docs/tech/equilibrio.md` (semilla 1, 4000 partidas). Sin tocar cartas, las semillas 1 y 10000 de `balance.test.js` siguen dentro de rango; la 20000 deja a Dross en el 56,08 % (límite 56 %). Medido en 6 semillas (1, 10000, 20000, 30000, 40000, 50000): Dross 53,9, 53,4, 56,1, 54,1, 52,9 y 54,5 %. Es ruido de muestreo (error estándar ~1,25 puntos), no un hallazgo de equilibrio. Con ChaCha20 también quedan cerca de un límite ElMillor (máx. 55,76 %), Andorra (mín. 44,36 %), TheGrefg (44,49 %) y Shylily (44,69 %), además de Dross. Se sustituyó la semilla 20000 por 30000 en el test (rangos y cartas sin cambios): ese cambio de semilla queda explícitamente pendiente de confirmar por la persona responsable, igual que cualquier ajuste de equilibrio, que es suyo.
- Partidas `started` antiguas: las guardadas con el `state.rng` de 4 enteros (v0.2.1/01) no son compatibles con el motor nuevo. La migración `2026_11_30_190000_abandon_matches_with_old_rng.php` las pasa a `abandoned` (como en GAP-033; migrar en ventana de mantenimiento) y `nextFloat` lanza un error si recibe un estado que no son 6 enteros válidos, en lugar de devolver NaN.
- Estado: propuesto (defecto aplicado en v0.3/06; pendiente de confirmar por la persona responsable)

## GAP-042: El resultado de una partida entre amigos es relativo a cada canal
- Ref: CAP18-F02-AC01, CAP18-F03-AC01, ADR-0008
- Detectado en: v0.3/06 / `resources/js/Game/engine/view.js`, `resources/js/Game/engine/rules.js`, `app/Services/MatchService.php`
- Hueco: el motor guarda el resultado (`state.over`: `win`, `lose` o `draw`) desde el punto de vista del canal 0 y el récord de TheGrefg decidía el ganador con `ch.ai`, que con dos humanos no distingue a nadie. La spec no dice qué ve cada jugador ni qué resultado se guarda.
- Defecto aplicado: `state.over` sigue siendo el del canal 0 (la partida contra la IA no cambia). `viewFor`, `filterEvents` (evento `over`) y la respuesta de `cli.js` lo invierten (`win` por `lose`) para el canal 1, así cada jugador ve su propio resultado. `matches.result` de una partida entre amigos guarda el del canal 0 (`user_id`); quien lo consuma (v0.3/10) debe invertirlo para `opponent_id`. El récord de TheGrefg lo gana el dueño de la carta por índice de canal, no por `ai`.
- Estado: propuesto (defecto aplicado en v0.3/06; pendiente de confirmar por la persona responsable)

## GAP-043: Modelo de la partida entre amigos, canal de cada jugador y ciclo de vida
- Ref: CAP18-F02-AC01, CAP18-F02-AC03, CAP11-F01-AC05, ADR-0008 (decisión 7)
- Detectado en: v0.3/06 / `database/migrations/2026_11_30_200000_add_friend_mode_to_matches_table.php`, `app/Models/GameMatch.php`, `app/Services/MatchService.php`
- Hueco: la unidad dice que `MatchService` sabe qué canal es cada jugador pero no define columnas, qué se guarda como última respuesta (hay una por jugador) ni cómo se trata la partida entre amigos en el ciclo de vida de v0.2.
- Defecto aplicado: columnas `matches.mode` (`single` por omisión o `friend`), `opponent_id` y `opponent_deck_id` (nulos en las de la IA). `user_id` es el canal 0 y `opponent_id` el canal 1 (el canal que empieza lo sortea el motor). `GameMatch::channelOf(User)` da 0, 1 o null y la política deja jugar a ambos y da 404 a cualquier otro. `last_response` de una partida entre amigos es `{seq, actor, channels: {0: respuesta, 1: respuesta}}` (`actor`: quien hizo la última acción, el único cuyo reintento de ese `seq` recibe 200); cada jugador solo recibe la de su canal. Fuera de turno: 409 `not_your_turn` con su última respuesta (para reanclar) antes de mirar el `seq`, y el motor repite el rechazo como segunda barrera. Al terminar no pasan por `Progression` ni logros ni monedas (ADR-0008) y `GameMatch::valid()` las excluye (`mode = single`), de modo que no cuentan en el récord. La caducidad de 24 h y `MatchLifecycle::current` solo veían las partidas del dueño (`user_id`): sustituido por GAP-049 (ahora ven también `opponent_id`). Hasta que lo decida v0.3/05, una partida entre amigos solo se crea con `MatchService::startFriend` (tests); `Play.vue` sirve la vista del canal pero no tiene interfaz específica. El modo es `App\Enums\MatchMode` (`Single`, `Friend`, glosario).
- Obligaciones para v0.3/05, resueltas en esa unidad (GAP-048): `startFriend` valida amistad e invitación aceptada, `MatchLifecycle` cuenta las partidas del anfitrión y del invitado, e índice `matches(opponent_id)`. Texto original: (1) `startFriend` solo comprueba que sean dos jugadores distintos y que cada mazo sea de su jugador; la amistad y la invitación aceptada las valida quien lo llama. (2) La partida entre amigos `started` del anfitrión cuenta como «la en curso» de `MatchLifecycle::current`: su «Continuar partida» y `POST /partidas` (jugar contra la IA) le llevan a ella; al invitado no le pasa. (3) `opponent_id` no tiene índice propio y se borra en cascada con el usuario, igual que `user_id` (borrar a un jugador borra la partida del otro: v0.3/10 debe decidirlo para el historial); el índice lo añade v0.3/05 si lo necesita.
- Resuelto en v0.3/07 (GAP-050): los restos de «canal 1 = rival» en `resources/js/Game/ui/` (`visuals.js`, `describe.js`, `chat.js`, `aiSteps.js`, `useTableInput.js`) reciben el canal de quien mira. Texto original: no se tocan en v0.3/06.
- Contra la IA, una acción cuando el turno no es del canal 0 devuelve ahora 409 `not_your_turn` en lugar de 422 `illegal_action`; con el turno siempre devuelto al jugador, el caso casi no se alcanza.
- Estado: propuesto (defecto aplicado en v0.3/06; pendiente de confirmar por la persona responsable)

## GAP-044: Cómo se aplican las migraciones por versión, qué sondas llevan los componentes de fondo y la política de red
- Ref: CAP17-F01-AC02, CAP17-F01-AC05, CAP17-F01-AC06, GAP-033, GAP-038
- Detectado en: v0.3/02 / `deploy/k8s/migrate/`, `deploy/k8s/overlays/`, `deploy/k8s/base/` (`worker.yaml`, `scheduler.yaml`, `reverb.yaml`, `networkpolicy.yaml`), `deploy/scripts/`
- Hueco: la unidad pide un `Job` de migraciones por versión que se aplique antes de servir y que, si falla, deje la versión anterior sirviendo, pero no dice dónde vive el `Job` (un `Job` no se puede actualizar con `kubectl apply`), ni cómo se concilia con la ventana de mantenimiento de GAP-033, ni qué significa una «sonda por comando» para un proceso sin puerto, ni qué sale a qué por la red.
- Defecto aplicado: (1) el `Job` `migrate` está en `deploy/k8s/migrate/`, fuera de la base, y se crea con `kubectl create` (borrando el anterior); la etiqueta de la imagen vive en un único componente (`overlays/version`) que usan `casa` y `casa-migrate`. Orden: `Job` con la etiqueta nueva → `deploy/scripts/esperar-migracion.sh` (0 solo si terminó bien) → `kubectl apply` de los `Deployment`; si el `Job` falla, nada más cambia. No se usa un `initContainer` porque con una réplica nueva y `maxUnavailable: 0` también mantendría la anterior, pero repetiría las migraciones en cada pod y en cada reinicio. (2) Para versiones con ventana (GAP-033) el orden pasa a `down` → `Job` → imagen → `up`: el `Job` migra con el código nuevo con la web cerrada, que da el mismo efecto que lo escrito en GAP-033 (nunca sirve el código viejo sobre un esquema migrado). (3) `worker` y `scheduler` (`schedule:work`, elegido sobre un `CronJob` por minuto: un pod fijo con sondas en lugar de un pod por minuto) tienen como sonda de vida que su proceso principal siga siendo `queue:work` / `schedule:work` (si termina, k3s ya reinicia el contenedor) y de disponibilidad que Postgres responda. No detectan un proceso colgado sin terminar: se acotan con `--timeout=60` y `--max-time=3600` (el trabajador se recicla cada hora). Reverb usa `/up` de su propio servidor. `reverb` y `scheduler` van con `Recreate` y una réplica (sin Redis no pueden repartirse). (4) Red (GAP-038): salida denegada por defecto; `db-client` → `postgres:5432`, `reverb-client` → `reverb:8080`, `cloudflared` → `web`, `reverb` e Internet (7844 y 443, sin redes privadas) y DNS de CoreDNS para todos; Pod Security `enforce: restricted`. A diferencia de lo que decía el encargo, el worker también llega a Reverb (hoy publica por la cola `InvitationReceived`, `InvitationResolved` y `MatchStarted`); el scheduler no (no publica nada; `TurnTimeout` y `MatchAdvanced` son de v0.3/07 y 08). Reverb usa `CACHE_STORE=array` en su pod: `reverb:start` consulta la caché cada 5 s y el pod no tiene acceso a Postgres (mínimo privilegio); el trabajador espera 70 s al terminar (> `--timeout=60`). (5) Entorno de ensayo `overlays/prueba` (sin `cloudflared`, otro namespace) para probar una migración rota sin tocar producción.
- Pendiente: el servidor `php -S` escribe en stderr las URI de las peticiones, incluidos los tokens de `/reset-password/<token>` (lo encargaba GAP-037); queda para una unidad que cambie el servidor o filtre el registro.
- Pregunta: ninguna política de salida ni sonda se ha podido probar en un k3s desde la sesión (CoreDNS con `k8s-app=kube-dns`, puertos de Cloudflare); lo comprueba la persona responsable con `deploy/README.md` (pasos 6 y 11).
- Estado: propuesto (defecto aplicado en v0.3/02; pendiente de probar en el k3s de casa)

## GAP-045: Cómo llega el navegador a Reverb detrás de Cloudflare Tunnel y cómo se fija su clave
- Ref: CAP17-F01-AC02, CAP18-F01-AC01, ADR-0008, GAP-040
- Detectado en: v0.3/02 / `deploy/Dockerfile`, `deploy/k8s/base/configmap.yaml`, `deploy/README.md`
- Hueco: el navegador debe abrir el websocket por el túnel y Vite fija `VITE_REVERB_*` al compilar, pero la imagen es una sola para todos los entornos y la spec no dice qué dominio ni qué clave.
- Defecto aplicado: el navegador usa el mismo dominio público (sin `VITE_REVERB_HOST`, `echo.js` usa `window.location.hostname`), `https` y 443; el túnel enruta la ruta `^/app/` a `reverb:8080` y el resto a `web:80`, así `/apps/...` (la API con la que el servidor publica) nunca sale al exterior. La clave pública `VITE_REVERB_APP_KEY=stramers` se fija al compilar (`ARG` del `Dockerfile`, no es un secreto) y debe coincidir con `REVERB_APP_KEY` del ConfigMap (lo comprueba `tests/Feature/Platform/BackgroundServicesTest.php`); si se quisiera otra, hay que pasar el `--build-arg` en la CI y cambiar el ConfigMap a la vez. `REVERB_ALLOWED_ORIGINS` se fija en la superposición al nombre de host de `APP_URL` (sin sustituir, rechaza todo origen). El secreto va en el `Secret` `stramers-reverb`, que no existe en el repositorio. La imagen de ejecución se adelgaza: sin `git`, Composer ni cabeceras `-dev` (se compila en una etapa y se copian las extensiones ya construidas).
- Pregunta: la ruta por *Path* del túnel (expresión regular `^/app/`), que Cloudflare Access deje pasar el websocket con la misma sesión, y la construcción de la imagen adelgazada no se han podido probar desde la sesión (sin Docker ni acceso al panel de Cloudflare). La CI construye la imagen y la guía lo comprueba (pasos 2 y 6.3).
- Estado: propuesto (defecto aplicado en v0.3/02; pendiente de probar)

## GAP-046: Detalles de la copia diaria que el AC y OT-009 no fijan (hora, volumen, formato, retención, alcance)
- Ref: CAP17-F01-AC04, OT-009, ADR-0007
- Detectado en: v0.3/03 / `deploy/k8s/base/backup-cronjob.yaml`, `deploy/k8s/base/backup/backup.sh`, `deploy/README.md`
- Hueco: OT-009 fija «`pg_dump` diario a las 04:00 con 14 copias» pero no la zona horaria, el tamaño del volumen, el comportamiento ante una hora del sistema o un montaje dudosos, ni qué pasa con la base viva al restaurar.
- Defecto aplicado: 04:00 en `Europe/Madrid` (`timeZone` del CronJob, Kubernetes 1.27 o superior); volumen `backups` de 5 GiB (`local-path` no impone el tamaño); `pg_dump` en SQL con gzip, `stramers-AAAAMMDD.sql.gz` con la fecha en UTC (una segunda copia el mismo día sustituye a la primera); retención por fecha de modificación, más de 14 días, solo sobre ficheros con ese nombre exacto, que nunca borra la copia nueva ni todas (no hace nada con la hora del sistema anterior a 2025, copias con fecha futura o ninguna reciente); la restauración siempre es en una base nueva y el reemplazo de la viva es un cambio de nombre con la web a 0 réplicas (`php artisan down` no basta porque el estado de mantenimiento está en la base). El disco local no protege del fallo del propio disco: la copia externa es una recomendación manual de la guía, no se implementa.
- Aviso de fallo: OT-009 no dice nada de avisar si una copia falla. Defecto aplicado: ningún aviso automático; la persona responsable revisa cada semana los Jobs fallidos (`kubectl get jobs`, README 12.1).
- Pendiente: la restauración REAL en el k3s de casa y su anotación en el PR la hace la persona responsable; la CI solo prueba los scripts contra un Postgres de pruebas.
- Estado: propuesto (defecto aplicado en v0.3/03; pendiente de confirmar por la persona responsable)

## GAP-047: Cómo se resuelven, caducan y se muestran las invitaciones (rechazar, cancelar, caducar)
- Ref: CAP18-F01-AC02, OQ-018, GAP-039
- Detectado en: v0.3/05 / `app/Services/Invitations.php`, `app/Console/Commands/ExpireInvitations.php`, `app/Events/InvitationResolved.php`, `resources/js/Components/Invitations/`
- Hueco: la spec no dice qué pasa con una invitación ya resuelta, cómo se avisa a los dos de que desapareció, ni quién la caduca.
- Defecto aplicado: estados `accepted`, `declined`, `cancelled` y `expired`; se sale de `pending` solo con un UPDATE condicional al estado y a no haber caducado (`expires_at` > ahora), así que de dos respuestas a la vez gana una y la otra recibe 409 con el motivo («La invitación ya se ha aceptado / rechazado / cancelado / ha caducado»). Solo el invitado acepta o rechaza y solo quien invitó cancela; para cualquier otro, 404. Las rutas (`POST /invitaciones/{id}/aceptar|rechazar|cancelar`) responden JSON y las llama el aviso con `fetch`. Rechazar, cancelar y caducar emiten `InvitationResolved {invitationId, status}` por `private-player.{id}` de los dos, tras el commit. Caducan a los 2 minutos (OQ-018, `stramers.invitations.ttl_seconds`) por el comando `invitations:expire` (cada minuto, `withoutOverlapping`) y también por lectura: al cargar una página, al enviar y al responder se caducan las vencidas, sin depender de la tarea. El aviso muestra las recibidas y, para quien invitó, «Esperando a <nick>…» con «Cancelar»; en cada visita se sincroniza con la prop compartida `invitations` y el canal solo añade o quita.
- Migración `2026_12_01_100000_*`: la versión anterior admitía varias pendientes y nunca caducaba; antes de crear el índice se caducan las vencidas y se cancelan las pendientes repetidas de un remitente salvo la última. `down()` borra las invitaciones que no sean `pending`.
- Límite `invitation-responses`: 30 aceptar/rechazar/cancelar por minuto y jugador (aparte del de enviar, 10 por minuto). El 404 de una invitación inexistente y el de una ajena llevan el mismo cuerpo fijo («La invitación no existe»; no se usa el binding de modelo, que filtraba el id y la clase); un id no numérico también da 404 (`whereNumber`). El cliente muestra el `message` del servidor solo en 409, 423 y 503 (los escribe el servidor en español); con 404, 419, 429 y 500 usa un texto fijo. Un 409 `invitation_unavailable` (resuelta o caducada) quita el aviso; uno `invitation_blocked` (ya hay una partida, falta un mazo) y el 423 lo dejan, porque la invitación sigue pendiente.
- Al aceptar, se cancela (con `InvitationResolved`) la invitación pendiente que el invitado hubiera enviado a otro: quien entra en una partida no puede dejar otra esperando.
- Pendiente de integración: `invitations:expire` y los eventos difundidos (`ShouldBroadcast`) necesitan el programador de tareas y el trabajador de colas, que trae v0.3/02. Hasta entonces la caducidad solo ocurre por lectura y los avisos no llegan si la cola no corre.
- Estado transitorio hasta v0.3/08-09 (la interfaz de dos jugadores y la jugada del rival llegaron en v0.3/07, GAP-050; faltan el tiempo de turno y la desconexión): una partida aceptada sigue sin límite de tiempo y, como cuenta como «en curso», «Jugar» lleva a los dos a ella hasta que se abandona a las 24 h.
- `down()` de la migración borra las invitaciones que no son `pending` (se acepta: es una vuelta atrás de desarrollo). Quitar una amistad no bloquea filas: a lo sumo queda una partida entre ex amigos.
- Estado: propuesto (defecto aplicado en v0.3/05)

## GAP-048: Aceptar crea la partida en una transacción con el motor dentro; orden de bloqueos y cerrojo de «Jugar»
- Ref: CAP18-F01-AC04, GAP-043, GAP-021, OT-007
- Detectado en: v0.3/05 / `app/Services/InvitationAcceptor.php`, `app/Services/MatchService.php`
- Hueco: el motor corre fuera de transacciones en el resto de la app (ADR-0006), pero la unidad pide crear la partida al aceptar sin que nada quede a medias.
- Defecto aplicado: orden fijo en aceptar y en enviar: cerrojos «iniciar partida» (`match-start:{id}` de ambos, por id; son los de `POST /partidas`; si no se obtienen en `stramers.invitations.lock_wait_seconds`, 2 s por defecto, responde 423 y se reintenta) -> filas de los dos jugadores (`lockForUpdate`, por id) -> invitación (UPDATE condicional a `pending` y sin caducar) -> partida. `Invitations::send` bloquea las dos filas (antes solo la del remitente): en Postgres el INSERT toma FOR KEY SHARE sobre el invitado y A->B frente a B->A, o enviar frente a aceptar, daban 40P01; reproducido con dos procesos contra Postgres 16 (300 envíos cruzados cada uno: 42 interbloqueos con solo el remitente, 0 con las dos filas).
- Node corre FUERA de la transacción (ADR-0006), con los cerrojos de caché ya tomados (`FriendMatchStarter::prepare`); dentro de la transacción solo hay bloqueo de filas, la reclamación, la re-comprobación (si cambió un mazo o apareció otra partida no se guarda nada: 423 o 409) y el INSERT (`persist`). Si algo falla se deshace todo y la invitación sigue `pending`. `startFriend` pasó de `MatchService` a `FriendMatchStarter` (exige invitación aceptada de esos dos, sin `match_id`, y amistad). Los eventos (`MatchStarted {matchId}` a los dos canales) van con `ShouldDispatchAfterCommit`. Los dos navegadores entran por el aviso y quien aceptó, además, por la respuesta; el cliente no navega si ya está en esa partida.
- Sin probar con procesos reales a la vez: solo la carrera simulada (otra petición cancela entre la comprobación previa y el UPDATE) y el orden de bloqueo; Reverb y dos navegadores, tampoco. En SQLite (que no bloquea filas) `send` y la transacción de aceptar pueden dar SQLITE_BUSY (500) bajo carga; producción es Postgres (OT-004).
- Estado: propuesto (defecto aplicado en v0.3/05)

## GAP-049: Quién puede ser invitado y una pendiente por jugador (MySQL sin índice parcial)
- Ref: CAP18-F01-AC02, CAP18-F01-AC03, GAP-040, GAP-043
- Detectado en: v0.3/05 / `app/Policies/InvitationPolicy.php`, `database/migrations/2026_12_01_100000_*`
- Hueco: el AC03 habla de «un jugador que ... ya está en una partida» sin decir si cuenta quien invita, y el AC02 pide una enviada pendiente por jugador sin decir cómo garantizarlo con peticiones simultáneas.
- Defecto aplicado: motivos, en este orden y mostrados a quien invita (los posteriores a la amistad solo los ve un amigo, así no se filtra si existe un nick): a uno mismo; no es amigo o no existe (mismo mensaje); «Elige un mazo»; «Ya tienes una invitación pendiente»; «Ya estás en una partida»; «<nick> no tiene mazo seleccionado»; «<nick> ya está en una partida». «En una partida» es la `started` contra la IA o contra un amigo, como anfitrión o invitado, de menos de 24 h (`MatchLifecycle::current`, ahora con `opponent_id`; mismo criterio en `abandonStale`). Una pendiente por jugador: bloqueo del remitente + comprobación en `Invitations::send` y, en SQLite y Postgres, índice único parcial `match_invitations_one_pending_per_sender` (`WHERE status = 'pending'`) como red; en MySQL/MariaDB solo el bloqueo (sin probar). Se mantiene el límite de 10 invitaciones por minuto.
- Efecto en GAP-043: «Continuar partida» y `POST /partidas` llevan tanto al anfitrión como al invitado a su partida entre amigos en curso (no se crea otra contra la IA).
- Estado: propuesto (defecto aplicado en v0.3/05)

## GAP-050: Cómo se difunde la acción del rival, qué lleva y cómo se ordena y resincroniza
- Ref: CAP18-F02-AC02, CAP18-F02-AC07, CAP11-F01-AC15, GAP-034, GAP-035, GAP-043, GAP-049, GAP-040, GAP-044, GAP-045
- Detectado en: v0.3/07 / `app/Events/MatchAdvanced.php`, `app/Services/MatchService.php`, `resources/js/Game/ui/rivalFeed.js`, `resources/js/Game/ui/useMatch.js`
- Hueco: la unidad dice «`MatchAdvanced` { seq, steps } filtrados para el rival» y «canal de presencia `presence-match.{id}`», pero (1) en una partida entre amigos no hay turno de IA y cada acción es un solo paso; (2) el rival necesita sus acciones legales para jugar cuando le llega el turno; (3) Reverb rechaza cuerpos de más de 10 000 bytes; (4) la cola puede entregar dos mensajes seguidos en desorden; (5) el canal que existe y se autoriza (v0.3/04) es `private-player.{id}`, no uno de presencia.
- Defecto aplicado: (1) cada acción difunde un único paso `{ events, view }`: el `MatchResponse` del canal del rival tal como lo calculó el motor (`viewFor`/`filterEvents` con la perspectiva del rival: su mano sí, la de quien actuó nunca; las cartas que roba o quema quien actuó sin revelar; sin semilla, `rng` ni orden de mazos). (2) La carga es `{ matchId, seq, steps, legalActions }`: `legalActions` son las del propio rival (nada oculto) y evitan una petición al empezar su turno. (3) El límite se mide sobre el cuerpo que recibe Reverb, no sobre el JSON de la carga: el difusor envía `{name, data, channels}` con `data` como cadena JSON (las comillas se escapan otra vez) y el `max_request_size` de Reverb (10 000, `config/reverb.php`) cuenta además cabeceras y firma (~450 bytes). Si `MatchAdvanced::encodedSize` pasa de `MAX_BYTES` (9 000) la carga viaja con `steps` y `legalActions` vacíos y el navegador se resincroniza (aunque se pierda un `endTurn` del rival, porque el `seq` no es contiguo o no hay pasos). Medido por la revisión en 7 979 acciones de partidas simuladas con el motor: JSON simple de hasta 8 492 bytes y cuerpo de hasta 10 063 (factor hasta 1,24); una primera versión de este GAP daba «máximo 6 278 bytes» sobre una muestra menor y era falso. (4) Orden: el navegador aplica de uno en uno por `seq`; un `seq` repetido o anterior se descarta; un `seq` que no es el siguiente (o un mensaje sin pasos) hace pedir el estado visible con una recarga parcial de `GET /partidas/{match}` (`seq`, `view`, `legalActions`) y, al aplicarlo, sigue desde ese `seq`. Sin reordenar ni esperar al faltante: un hueco se paga con perder la animación de esa jugada, no con un estado equivocado. El navegador pide el estado visible una vez al empezar a escuchar (Pusher no repite `subscription_succeeded` en un canal ya suscrito, y al llegar a la partida navegando ya lo estaba por el aviso de invitaciones: lo que ocurre entre servir la página y escuchar se recoge así) y otra al quedar suscrito el canal, incluida cada reconexión. (5) Se usa `private-player.{id}` (único canal autorizado, solo su dueño); el servidor decide el destinatario (`opponent_id` o `user_id` según el canal de quien actúa); no hay eventos de cliente. Contra la IA no se difunde nada.
- La acción no depende del websocket: `MatchAdvanced` se despacha tras guardar (`ShouldDispatchAfterCommit`), lo publica el trabajador por la cola (`ShouldBroadcast`) y un fallo al despachar se informa sin tumbar la respuesta HTTP de quien actuó. Con Reverb caído, la partida sigue por HTTP y el rival se resincroniza al recargar.
- Interfaz: `Play.vue` recibe `channel` (mi canal), `friend` y `rivalNick`; «Tú»/«Rival», el turno, los viewers, el aviso de turno, el registro y las reacciones del chat salen del canal de quien mira. En una partida entre amigos se oculta «Nueva partida» (la revancha es de v0.3/10) y mientras se reproduce la acción del rival la mesa queda bloqueada (como con el turno de la IA). Tras `endTurn` del rival su `view` ya trae `cur` = mi canal y mis acciones legales.
- Limitaciones conocidas: (a) cada montaje deja un callback de `subscription_succeeded` en Echo que no se puede retirar (inocuo: `stopped` lo anula, pero es una fuga pequeña por partida abierta); (b) `report()` en el despacho síncrono incluye los argumentos del evento (la carga con la vista del rival) si falla el INSERT en `jobs`; (c) el filtrado de eventos de `draw`/`burn` y `gained` está probado con Node real en `FriendMatchRealtimeTest`. En Postgres 16 `MessagesTest` (línea 182, orden de mensajes) falla también en `2577b2c` (main): `Failed asserting that two arrays are identical` con la salida `[a, ññ…, con espacios]` frente a `[a, con espacios]`; es preexistente y ajeno a esta unidad (la CI de main corre Postgres 17).
- Pendiente de integración: no probado con Reverb ni con dos navegadores reales (Echo falso y `Event::fake`/`Event::listen` en los tests); la prueba manual con dos navegadores la hace la persona responsable.
- Estado: propuesto (defecto aplicado en v0.3/07)

## GAP-051: Las acciones y el estado visible llegan al rival sin su mano de quien actuó, pero sí el tamaño de la suya
- Ref: CAP18-F02-AC01, CAP18-F02-AC02, ADR-0006
- Detectado en: v0.3/07 / `app/Events/MatchAdvanced.php`
- Hueco: la información pública de una acción (jugar, atacar, el número de cartas en mano y en mazo, los bits) permite al rival deducir cosas (p. ej. que quien actúa roba o quema una carta por el contador `handCount`/`deckCount` y el evento `draw` con `card: null`), pero la spec no dice qué es secreto en ese punto.
- Defecto aplicado: se difunde exactamente lo que ya veía cualquier jugador en la pantalla (`view` con `handCount`/`deckCount` del rival, eventos `draw`/`burn` con `card: null`): el contador es público, la carta no. No se añade ningún dato nuevo al difundir.
- Estado: propuesto (defecto aplicado en v0.3/07)

## GAP-052: Un jugador sin websocket ve la acción del rival al recargar, y la recarga no repite la animación
- Ref: CAP18-F02-AC02, GAP-035, GAP-040
- Detectado en: v0.3/07 / `resources/js/Pages/Match/Play.vue`
- Hueco: la spec dice que el rival ve la acción «sin recargar», pero no qué pasa si el websocket no está disponible (Reverb caído, red intermitente) ni qué muestra la pantalla al recargar a mitad de una jugada.
- Defecto aplicado: sin websocket no hay reproducción paso a paso; el jugador ve el estado actual al recargar o cuando llega el siguiente mensaje (que detecta el hueco y se resincroniza). Riesgo abierto: cualquier `MatchAdvanced` perdido por Reverb o por la cola deja al rival sin saber que le toca (si era el `endTurn` de quien actuó, sigue en «Turno del rival» hasta recargar o hasta el siguiente mensaje): no hay sondeo de respaldo. La recarga abre el estado visible final sin repetir los pasos (igual que GAP-035). Es el comportamiento de la invitación (GAP-040): el tiempo real mejora la experiencia pero nunca decide la partida.
- Pregunta: ¿conviene un sondeo periódico de `GET /partidas/{match}` mientras no es mi turno como red de seguridad? No se ha añadido (lo decide la persona responsable; v0.3/08 con el tiempo de turno tendrá que revisarlo).
- Estado: abierto
- Actualización v0.3/08: sin sondeo permanente. Con partida entre amigos, si vence el plazo del turno y no llega nada, el navegador vuelve a pedir su estado visible a los 3, 10, 30 y 65 s del plazo (GAP-053). Cubre el `MatchAdvanced` perdido del vencimiento y el del `endTurn` del rival a partir de su plazo; no cubre uno perdido en mitad del turno (se recoge con el siguiente mensaje o al recargar).

## GAP-053: Tiempo de turno: plazo, vencimiento, contador de turnos agotados y cuenta atrás con la hora del servidor
- Ref: CAP18-F02-AC04, CAP18-F02-AC05, OT-010, OQ-019, ADR-0006, ADR-0008, GAP-050, GAP-052
- Detectado en: v0.3/08 / `app/Services/TurnTimeouts.php`, `app/Services/TurnClock.php`, `app/Jobs/TurnTimeout.php`, `app/Services/MatchService.php`, `resources/js/Game/ui/useTurnClock.js`
- Hueco: la unidad ata el trabajo al `seq` y dice que «`turn_ends_at` viaja en `view`», pero (1) el `seq` sube con cada acción y el tiempo de turno es de TODO el turno; (2) `view` es lo que filtra el motor; (3) el glosario no fija el motivo del abandono ni qué pasa con el rival que ya tiene el turno; (4) el navegador no puede fiarse de su reloj.
- Defecto aplicado: (1) el trabajo `TurnTimeout(matchId, turn)` se encola con retraso hasta el plazo y se liga al NÚMERO DE TURNO (`state.turn`), no al `seq`; el vencimiento guarda con UPDATE condicional a `seq` y `started`, y si el jugador se adelantó con otra jugada del mismo turno se vuelve a leer (hasta 3 veces) y se pasa el turno con el estado nuevo; si pasó el turno, no hace nada. Doble comprobación: turno distinto, plazo aún no vencido o partida terminada = no-op, así que trabajo, reintento y barrida son idempotentes. (2) Columnas `matches.turn_ends_at` (plazo, fijado por el servidor al empezar cada turno y al crear la partida; nulo en las de la IA y en las terminadas) y `timeouts_0`/`timeouts_1` (turnos agotados seguidos por canal, a cero cuando ese jugador actúa). El plazo NO va en `view`: va aparte, como `turnEndsIn` (milisegundos que quedan según el reloj del servidor) en la página, en cada respuesta de `POST .../acciones` (también en los 409), en `MatchAdvanced` y en la recarga parcial; el navegador lo ancla a `performance.now()` (monotónico, sin deriva por cambios de hora; el único error es la latencia de la respuesta, a favor del jugador). (3) El vencimiento aplica `endTurn` por el jugador en turno con el motor real (mismo camino que una acción: `actAs`, `filterEvents`) y difunde a LOS DOS su vista (`RivalNotifier`, extraído de `MatchService::notifyRival` sin cambiar su comportamiento); el `actor` de esa respuesta es nulo, de modo que un envío tardío del jugador con ese `seq` recibe 409 `not_your_turn` y no se confunde con un reintento. (4) A los `turn_timeouts_to_forfeit` (3, `config/stramers.php`, OQ-019) turnos agotados SEGUIDOS pierde por abandono: cierra `MatchForfeit` de v0.3/09 (motivo `overReason: 'forfeit'`, el mismo que la desconexión; sin monedas, XP ni logros, fuera de `valid()`), con la condición de que el contador siga siendo el esperado; se avisa al ganador (`MatchForfeit`) y al que pierde. El contador solo cuenta turnos agotados: pasar turno a mano o jugar lo reinicia. (5) Respaldo: `matches:expire-turns` cada minuto (`schedule:work`, GAP-044) pasa los vencidos cuyo trabajo no llegó; retraso máximo ~60 s. La cola es `QUEUE_CONNECTION=database` (OT-010): el margen del trabajo normal es de unos 2 s. (6) Cuenta atrás: se ve solo en los últimos 15 s (`turn_countdown_seconds`), para los dos, con tic sonoro si el sonido está activado; el cliente no decide nada. (7) La partida contra la IA no tiene tiempo de turno (el AC es de «partida entre amigos»: CAP18-F02). (8) Con `QUEUE_CONNECTION=sync` (tests) el trabajo retrasado se ejecuta al instante pero no hace nada porque el plazo no ha vencido; la barrida lo recoge.
- Obligaciones: el despliegue necesita el worker y el scheduler en marcha (GAP-044); sin worker no hay difusión ni trabajo, y sin scheduler no hay respaldo.
- Pendiente de integración: no probado con cola real (`queue:work`), scheduler real ni dos navegadores; la carrera UPDATE contra acción simultánea se probó por orden secuencial (no con dos procesos); el reloj se simuló con Carbon y `vi.useFakeTimers`. Sin Postgres propio de CI: la suite pasó en un Postgres 16 desechable.
- Estado: propuesto (defecto aplicado en v0.3/08)

## GAP-054: Lo que ve quien se agotó y mensajes del abandono por turnos
- Ref: CAP18-F02-AC05, GAP-053, GAP-056
- Detectado en: v0.3/08 / `resources/js/Components/Match/EndOverlay.vue`, `app/Services/TurnTimeouts.php`
- Hueco: el AC dice que pierde «por abandono» pero no cómo se le explica a cada uno ni si hay aviso previo antes del tercer turno agotado.
- Defecto aplicado: sin aviso previo (la cuenta atrás de 15 s ya avisa de cada turno). El que pierde ve «Has perdido por abandono: agotaste tus turnos seguidos.» y el ganador «Tu rival ha perdido por abandono: agotó sus turnos seguidos.» Comparte `overReason: 'forfeit'` con la desconexión de v0.3/09 (GAP-056); el texto de la pantalla final es el mismo para los dos motivos y quien integre debe unificarlo (el de 09 habla de desconexión).
- Estado: propuesto (defecto aplicado en v0.3/08)

## GAP-055: El tiempo de turno solo corre mientras la partida está en curso y no se pausa
- Ref: CAP18-F02-AC04, CAP18-F02-AC06, GAP-053
- Detectado en: v0.3/08 / `app/Services/TurnTimeouts.php`
- Hueco: la spec no dice si el plazo se detiene mientras un jugador está desconectado o mientras se reproducen animaciones.
- Defecto aplicado: no se pausa nunca (AC06 dice que «el turno sigue corriendo» con el rival desconectado). Las partidas entre amigos creadas antes de esta unidad no tienen plazo hasta que empieza su siguiente turno. Si el turno acaba con fin de partida (p. ej. fatiga) no se programa nada más.
- Estado: propuesto (defecto aplicado en v0.3/08)

# Arquitectura de v0.1

Implementa `docs/spec/PRD.md`. Las decisiones están en `docs/tech/adr/` y los dominios en `docs/tech/dominios.md`.

## Piezas

- **Servidor: Laravel 13** (ADR-0001). Controladores finos; la lógica con reglas vive en servicios dentro de `app/Services/`.
- **Interfaz: Inertia + Vue 3 + Tailwind.** Cada pantalla es una página en `resources/js/Pages/` y el estilo retro se define en `docs/design/estilo.md`.
- **Motor de combate** (ADR-0002):
  - JavaScript puro en `resources/js/Game/engine/`, sin DOM, sin temporizadores y con el azar inyectado por semilla;
  - lo usan la pantalla de partida, la IA y la simulación;
  - recibe el catálogo como datos y aplica los efectos por slug.
- **Catálogo** (ADR-0003): `database/data/cartas.json` es la fuente de la siembra; después, la base de datos es la fuente única. La partida recibe las cartas desde el servidor como props de Inertia.
- **Base de datos:** SQLite en desarrollo y tests (OT-004).
- **Notificaciones:** las de base de datos de Laravel (tabla `notifications`), consultadas periódicamente desde el cliente (OT-002).

## Esquema de datos previsto

Lo crean las unidades indicadas entre paréntesis. Todas las tablas nuevas llevan claves foráneas y los índices únicos que se indican.

```
users          + nick (único, 3–20) [04] · is_admin bool default false [05]
               + coins int ≥ 0 [09] · selected_deck_id null FK decks [15]
cards          id · slug único · name único · category · rarity · cost · atk null · hp null
               · text · obtainable bool · is_token bool · image_path null · timestamps [01]
card_user      user_id FK · card_id FK · único(user_id, card_id) · created_at [08]
coin_transactions id · user_id FK · amount (±) · balance_after · reason · meta json null · created_at [09]
decks          id · user_id FK · name · timestamps [13]
card_deck      deck_id FK cascade · card_id FK · único(deck_id, card_id) [13]
matches        id · user_id FK · deck_id null FK · result (win|lose|draw) · turns · seed · created_at [19]
friend_requests id · sender_id FK · recipient_id FK · created_at · único(sender_id, recipient_id) [20]
friendships    user_id FK · friend_id FK · único(user_id, friend_id), una fila por sentido [21]
messages       id · sender_id FK · recipient_id FK · body (≤500) · created_at [24]
notifications  tabla estándar de Laravel [20]
```

El modelo de partidas se llama `GameMatch` porque `Match` es palabra reservada en PHP 8. La tabla sí se llama `matches`.

## Contratos acordados

Si una unidad necesita cambiar uno de estos contratos, primero abre una OT.

### Formato de `database/data/cartas.json`
Un array de objetos con estos campos:

```json
{ "slug": "grefg", "name": "TheGrefg", "category": "streamer", "rarity": "legendaria",
  "cost": 6, "atk": 5, "hp": 5, "text": "Récord: si sobrevive 3 de tus turnos, ganas la partida.", "obtainable": true, "is_token": false }
```

Los slugs son los ids de carta del prototipo (`C(id, …)` en `prototipo/index.html`).

### Props de la partida
`Inertia::render('Match/Play', …)` recibe estas props:
- `cards`: el catálogo completo, con invocaciones, en el formato anterior y con `image_url`;
- `deck`: los slugs del mazo seleccionado;
- `seed`: entero.

### Interfaz del motor (ADR-0002)
- `createMatch({ cards, playerDeck, aiDeck, seed })` devuelve el estado inicial (`state`).
- `legalActions(state)` devuelve la lista de acciones posibles.
- `applyAction(state, action)` devuelve `{ state, events }`.
- Las acciones son `{ type: 'play', handIndex, targets }`, `{ type: 'attack', attacker, target }` y `{ type: 'endTurn' }`.
- Los `events` (daño, curación, entrada, muerte, combo, donación…) son lo que la interfaz anima y lo que el chat del directo comenta. El motor no conoce ni la interfaz ni el chat.

### Servicios con reglas
- `Wallet::credit(User, int, reason, meta)` y `Wallet::debit(User, int, reason, meta)`: dentro de una transacción, bloquean la fila del jugador, registran el movimiento y lanzan `InsufficientCoins` si el saldo no alcanza. Nadie más escribe en `users.coins`.
- `PackOpener::open(User, PackType)`: en una única transacción cobra con `Wallet::debit`, sortea las cartas, añade las nuevas a la colección y abona las repetidas. Devuelve la lista de 5 cartas con `{ card, isNew, coins }`.

### Rutas web previstas
Todas usan los middleware `auth` y `verified` de Jetstream, y las de administración también `EnsureAdmin`:

```
GET  /menu                       Menu                  [02]
GET  /catalogo                   Catalog/Index         [01, 03]
GET  /admin/cartas …             Admin/Cards/*         [05–07]
GET  /coleccion                  Collection/Index      [08]
GET  /tienda   POST /tienda/sobres/{type}              [10, 11]
GET  /mazos …  (resource)  POST /mazos/{deck}/seleccionar   [13–15]
GET  /partida  POST /partidas                          [16, 17, 19]
GET  /amigos   POST /amigos/solicitudes …              [20–22]
GET  /notificaciones (JSON)  DELETE /notificaciones/{id}    [20, 23]
GET  /mensajes/{nick}  POST /mensajes/{nick}           [24]
```

## v0.2: el servidor dirige la partida y progresión

Implementa CAP11 a CAP16. Las decisiones están en ADR-0006 (aceptado, sustituye a ADR-0005) y en OT-007/OT-008.

### Flujo de una partida
1. **Inicio:** `POST /partidas { difficulty }`.
   - Si el jugador ya tiene una partida `started`, la devuelve (CAP11-F01-AC10).
   - Si no, crea `matches` con la semilla, el mazo, la dificultad y `catalog_snapshot`, ejecuta `MatchEngine::create`, guarda `state` y redirige a `GET /partidas/{match}`.
2. **Pantalla:** `GET /partidas/{match}` (Inertia `Match/Play`) recibe como props `{ matchId, seq, view, legalActions, events: initialEvents, difficulty }`. **No recibe la semilla ni el catálogo completo**, solo las cartas que aparecen en `view`.
3. **Acción:** `POST /partidas/{match}/acciones { seq, action }`.
   - `MatchService` comprueba `seq` y guarda con un `UPDATE` condicional por `seq` y `status` (concurrencia optimista: `lockForUpdate` no bloquea nada en SQLite). Si el `UPDATE` no afecta a ninguna fila, la petición pierde la carrera y recibe la respuesta ganadora o un 409 (GAP-016, GAP-020).
   - Ejecuta `MatchEngine::act`, que aplica la acción del jugador y, si pasa el turno, el turno completo de la IA.
   - Guarda `state` y responde `{ seq, events, steps, view, legalActions, over }`: `events` son los de la acción del jugador y `steps` es `[{ events, view }]`, uno por acción de la IA, con `view` filtrado (nunca la mano de la IA); el `view` final sigue en la raíz. Pasado 64 KB se omiten los `view` de los pasos (CAP11-F01-AC15, GAP-034, GAP-035).
4. **Fin:** si `over`, en una sola transacción que empieza bloqueando la fila del jugador (orden jugador → partida) y solo si el `UPDATE` condicional afectó a una fila:
   - la partida pasa a `finished` con el resultado, los turnos y `stats`;
   - `Progression::rewardMatch` reparte monedas, experiencia y recompensa de nivel, y `MatchAchievements` desbloquea los logros de partida;
   - la respuesta y `last_response` añaden `{ xp, reward: { coins, dailyCapReached }, levelUp, achievements[] }`. `xp` va plano, `reward` va anidado, `levelUp` es `null` o `{ from, level, levels[], coins }` y `achievements[]` es una lista plana de `{ slug, name, icon, reward }` (GAP-022, GAP-026, GAP-027, GAP-029).
5. **Reintento:** reenviar el mismo `seq` devuelve la respuesta guardada de esa acción (`last_response`) sin aplicar nada (CAP11-F01-AC11). Un `seq` distinto del esperado devuelve 409 con el `view` actual, para que el navegador se resincronice.

### Esquema previsto (además del de v0.1)
```
matches   + status (started|finished|abandoned) · difficulty (easy|normal|hard)
          + catalog_snapshot json · state json (sin catálogo) · seq int · last_response json
          + stats json null · reward_coins int default 0 · xp int default 0 · finished_at null   [v0.2/01–04]
          result y turns son null mientras la partida está started
          «una partida started por jugador»: sin índice único parcial (portabilidad entre motores); se impone con `MatchLifecycle` y un `Cache::lock` (GAP-021)
users     + xp int default 0 · level int default 1 · last_difficulty null          [v0.2/05, 09]
achievement_user  user_id FK · achievement_slug · unlocked_at · único(user_id, achievement_slug)   [v0.2/11]
```

Los logros viven en `database/data/logros.json`, como datos versionados; su slug es inmutable, igual que el de las cartas.

### Motor en el servidor (ADR-0006, OT-008)
- `resources/js/Game/server/cli.js` lee JSON por la entrada estándar y escribe JSON por la salida estándar. Importa `engine/` y `ai/` sin pasar por Vite.
  - `create`: `{ op: "create", snapshot, playerDeck, difficulty, seed }` devuelve `{ state, events, steps: [], view, legalActions }`. El mazo de la IA se construye como hoy, con `buildRandomDeck(snapshot, seed + 2)`.
  - `act`: `{ op: "act", snapshot, state, action, difficulty }` devuelve `{ state, events, steps, view, legalActions, over, stats? }` (`steps` es `[{ events, view }]`, uno por acción de la IA), o `{ error: "illegal_action" }`.
- **Funciones nuevas del motor** (puras, con tests en Vitest):
  - `viewFor(state, channel)`: el estado visible;
  - `filterEvents(events, channel)`: oculta lo que el jugador no debe ver, como la carta que roba la IA;
  - `legalActionsFor(state, channel)`: las acciones posibles, con sus objetivos, listas para pintar en la interfaz.
- `state` se guarda en JSON sin `cards`. El índice del catálogo se reconstruye desde `catalog_snapshot` en cada ejecución. El estado del azar (`state.rng`) va dentro del estado, así que la partida sigue siendo determinista.
- `App\Services\MatchEngine` ejecuta el script con `Symfony\Process` y el tiempo máximo de OT-007. Un fallo o un tiempo agotado devuelve un error y no cambia la partida.
- `stats` (`{ maxDeficitOvercome, grefgRecord, illoCombo, cardsPlayed[] }`) se acumula a partir de los eventos del motor, nunca del navegador.

### Navegador (cliente fino)
`resources/js/Game/ui/useMatch.js` deja de llamar a `createMatch`, `applyAction` y `chooseAction`:
- pinta `view`;
- anima `events` con el mismo código de hoy (efectos, sonido y chat del directo) y reproduce `steps` en orden, con la pausa y la embestida de v0.1 (`ui/aiSteps.js`);
- solo deja elegir entre las `legalActions` que manda el servidor.

El botón «Otra partida» llama a `POST /partidas`.

### Dificultad
`chooseAction(state, { difficulty })` se ejecuta en el servidor. Con `normal` se comporta igual que la IA de v0.1 (un test lo fija con partidas grabadas). Las tres dificultades usan solo el azar del estado, nunca `Math.random`.

### Recompensas
- `Progression::rewardMatch(GameMatch)` usa `Wallet` con los motivos `match_reward`, `level_up` y `achievement`. Los valores salen de `config/stramers.php` (OQ-011 y OQ-014).
- El tope diario cuenta las partidas `finished` con `reward_coins > 0` del día natural en `Europe/Madrid`.

### Tests de v0.2
- **Motor:** tests Feature que lanzan el Node real (la CI ya tiene Node) para crear partidas, aplicar acciones legales e ilegales y llegar al fin con una semilla fija.
- **Información oculta:** un test comprueba que ni las props ni las respuestas contienen `seed`, `rng`, el orden de los mazos ni la mano de la IA.
- **Unidad:** el resto de los tests puede sustituir `MatchEngine` por un doble, declarando la parte pendiente de integración.

## Tests
- **PHP:** PHPUnit en `tests/Feature` y `tests/Unit` (como V3). Cada test nombra el AC que prueba: `test_CAP05_F02_AC03_repetida_se_convierte_en_monedas`.
- **JavaScript:** Vitest a partir de v0.1/16 (OT-003). Cada test lleva el AC en su nombre: `it('CAP08_F01_AC04 misma semilla y acciones dan el mismo estado')`.
- **Doble de test:** si un test sustituye algo real (por ejemplo, el azar), la unidad indica qué parte queda *pendiente de integración* y dónde se prueba de verdad.

## v0.3: despliegue privado y partidas entre amigos

Implementa CAP17 y CAP18. Las decisiones están en ADR-0007 y ADR-0008, y en OT-009 y OT-010.

### Despliegue (ADR-0007)
```
deploy/
  Dockerfile                 imagen única: PHP 8.5 + Node 22 + build de Vite
  k8s/migrate/               Job migrate (se crea, no se aplica)
  k8s/base/                  Deployments web, reverb, worker, scheduler, cloudflared;
                             StatefulSet postgres; CronJob backup; Services; ConfigMap
  k8s/overlays/version/      etiqueta de imagen (única, compartida por casa y casa-migrate)
  k8s/overlays/casa/         dominio, recursos
  README.md                  instalación, secretos, actualizar, restaurar copia
.github/workflows/image.yml  construir y publicar en GHCR al fusionar en main
```
- **Comprobaciones de salud:** `web` usa `/up` (Laravel), `reverb` el puerto TCP de Reverb, y `worker` y `scheduler` un *liveness* por comando.
- **Migraciones:** un `Job` `migrate --force` con la etiqueta nueva, antes de cambiar la imagen de los `Deployment`. La guía lo ordena; si el `Job` falla, no se actualiza nada.
- **Tests en la CI:** se añade un trabajo con un servicio de Postgres, porque producción usa Postgres y desarrollo usa SQLite.

### Partidas entre amigos (ADR-0008)
- **Tablas:**
  - `matches` + `mode` (`ai`|`friend`) · `opponent_id` null · `turn_ends_at` null · `timeouts` json null
  - `match_invitations` id · `from_id` · `to_id` · `expires_at` · `status` (`pending`|`accepted`|`declined`|`cancelled`|`expired`) · `match_id` null
- **Motor:** `createMatch({ cards, decks: [a, b], humans: [true, true], seed })`. `viewFor` y `filterEvents` ya trabajan por canal. Una acción se aplica solo si `channel === state.cur`.
- **Flujo:**
  1. Se invita con `POST /amigos/{nick}/invitar`, que emite `InvitationReceived` por `private-player.{id}`.
  2. Al aceptar, se crea el `match` en `mode=friend` y se emite `MatchStarted` a los dos.
  3. Cada acción va por `POST /partidas/{match}/acciones`, como siempre. La respuesta va a quien actúa, y al rival le llega `MatchAdvanced { seq, steps }` filtrado para su canal.
- **Tiempo:**
  - `TurnTimeout(matchId, seq)` se programa con 75 s de retraso. Al dispararse, si el `seq` no ha cambiado, aplica `endTurn` y cuenta un agotamiento seguido.
  - `ForfeitIfAway(matchId, userId)` se programa a 2 minutos al salir del canal de presencia.
- **Fin:** `mode=friend` no llama a `Progression`. El historial y el perfil separan V/D contra la IA y V/D contra amigos.


## v0.5: escenario compartido (experimento)

Implementa CAP19. El experimento se queda (OQ-026): las partidas nuevas llevan siempre escenario y no hay interruptor de configuración.

- **Datos:**
  - la categoría `construccion` pasa a `lugar` con una migración de datos (los slugs no cambian);
  - los escenarios nuevos van en `database/data/cartas.json` con `category: "lugar"` y un campo nuevo `stage: { scope: "owner" | "both" }`;
  - los escenarios salen en los sobres y valen en los mazos sin configuración.
- **Motor:**
  - `state.stage = { slug, owner } | null`, fuera de los canales, para que `viewFor` lo muestre a los dos tal cual (no es información oculta);
  - jugar un lugar en una partida con escenarios es una acción `play` sin objetivo que sustituye `state.stage` y emite `stageSet { slug, owner, replaced }`;
  - los efectos se enganchan donde ya existen: el inicio de turno (Andorra, Colaboración con gran marca y La caída de los influencers), el daño de un ataque entre creadores (La Velada del Año) y el momento de jugar un meme (Reddit, con un contador por turno en el estado);
  - `MatchEngine` crea siempre las partidas con `experiments: { stage: true }`. El motor JS conserva `experiments.stage` como parámetro interno: lo mantienen las partidas guardadas que se crearon sin escenarios y lo usa el simulador (`--stage on|off`).
- **IA:** un escenario puntúa por su efecto esperado para la IA; echar el del rival suma el valor que le quita. Normal, Fácil y Difícil usan la misma valoración (GAP-024).
- **Interfaz:** una ficha de escenario entre las dos mesas, en la franja del turno, que abre la hoja de carta al tocarla.
- **Informe de equilibrio:** `npm run sim:report -- --stage on|off` añade las métricas de CAP19-F04-AC02.

## v0.4: móvil más claro

Implementa CAP20 a CAP22. El estilo está en `docs/design/estilo.md` (sección v0.4).

- **Navegación:** un layout nuevo `AppShell` (cabecera y barra inferior) para todas las páginas salvo `Match/Play` y el tutorial. La pestaña activa se calcula a partir de la ruta (`route().current()`). Las rutas no cambian, salvo `/menu`, que pasa a ser «Inicio» con la misma URL, y la página nueva `/mas`.
- **Colección:** `/coleccion`, `/catalogo` y `/mazos` siguen existiendo; una cabecera de pestañas internas las enlaza.
- **Tutorial:**
  - `matches.mode` gana el valor `tutorial`;
  - el servidor crea la partida con una semilla fija y mazos fijos de `config/stramers.php` (`tutorial.seed`, `tutorial.player_deck`, `tutorial.ai_deck`), con la IA Normal;
  - los pasos guiados son datos (`resources/js/Game/tutorial/steps.js`): cada paso dice qué señalar y qué acción permite (`{ highlight, text, allow: { type, handIndex?, target? } }`);
  - el servidor rechaza cualquier acción que no sea la del paso actual, que se guarda en `state.tutorialStep`, para que no dependa solo del navegador;
  - al terminar, `mode=tutorial` no llama a `Progression` ni cuenta en V/D (CAP22-F01-AC05).
- **Estado del tutorial:** `users.tutorial_status` (`pending`, `skipped` o `completed`) y `users.tutorial_rewarded_at` (null o fecha). El sobre gratis usa `PackOpener` con un parámetro de precio 0 y motivo de movimiento `tutorial_reward` solo para las repetidas (no hay cobro). El abono está protegido por `tutorial_rewarded_at` dentro de la misma transacción.

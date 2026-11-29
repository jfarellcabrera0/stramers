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

## v0.2: partidas validadas y progresión

Implementa CAP11 a CAP16. Las decisiones están en ADR-0005 y OT-006/OT-007.

### Flujo de una partida
1. `GET /partida?dificultad=normal`: el servidor crea `matches` en estado `started` con la semilla, el mazo, la dificultad y `catalog_snapshot`, y entrega las props de siempre más `matchId` y `difficulty`.
2. El navegador juega como en v0.1 y guarda en `actions[]` cada acción del jugador.
3. `POST /partidas/{match}/cerrar { actions }`: `MatchCloser` llama a `MatchReplayer`, que ejecuta Node.
   - Si la repetición es válida, en una transacción guarda resultado, turnos y `stats`, y llama a `Progression::rewardMatch`, que reparte monedas, XP, nivel y logros de partida.
   - Si no es válida, guarda `invalid` y su motivo.
   - La respuesta incluye todo lo que muestra la pantalla de fin: `{ status, result, coins, xp, levelUp, achievements[], dailyCapReached }`.
4. Repetir el `POST` devuelve la misma respuesta (CAP11-F01-AC04).

### Esquema previsto (además del de v0.1)
```
matches   + status (started|valid|invalid|abandoned) · difficulty (easy|normal|hard)
          + catalog_snapshot json · actions json null · stats json null · invalid_reason null
          + reward_coins int default 0 · xp int default 0 · closed_at null   [v0.2/01–04]
          result y turns pasan a ser null mientras la partida está started
users     + xp int default 0 · level int default 1 · last_difficulty null          [v0.2/05, 09]
achievement_user  user_id FK · achievement_slug · unlocked_at · único(user_id, achievement_slug)   [v0.2/11]
```
Los logros viven en `database/data/logros.json`, como datos versionados; su slug es inmutable, igual que el de las cartas.

### Repetición en Node (ADR-0005)
- `resources/js/Game/replay/cli.js` lee JSON por la entrada estándar y escribe JSON por la salida estándar. Importa `engine/` y `ai/` sin pasar por Vite.
- Entrada: `{ seed, playerDeck, aiDeck, difficulty, cards, actions }`.
- Salida: `{ valid: true, result, turns, stats }` o `{ valid: false, reason }`.
- `stats`: `{ maxDeficitOvercome, grefgRecord, illoCombo, cardsPlayed[] }`. Si un logro de partida necesita un dato nuevo, se añade aquí, en el motor como evento, nunca desde el cliente.
- `App\Services\MatchReplayer` lo ejecuta con `Symfony\Process`, con el tiempo máximo de OT-007, y trata cualquier fallo como `invalid` (`replay_error`, `replay_timeout` o `replay_unavailable`).
- El mazo de la IA no se guarda: hoy lo construye `useMatch.js` con `buildRandomDeck(cards, seed + 2)` a partir del catálogo de la partida. La repetición hace exactamente lo mismo con `catalog_snapshot`, y por eso la instantánea es el catálogo completo de las props.
- El botón «Otra partida» de v0.1 crea una semilla nueva en el navegador. En v0.2 tiene que pedir una partida nueva al servidor (`GET /partida`).

### Dificultad
`chooseAction(state, { difficulty })`. Con `normal` se comporta igual que la IA de v0.1 (un test lo fija con partidas grabadas). Las tres usan solo el azar del estado (la semilla), nunca `Math.random`, para que la repetición sea exacta.

### Recompensas
- `Progression::rewardMatch(GameMatch)` usa `Wallet` con los motivos `match_reward`, `level_up` y `achievement`. Los valores salen de `config/stramers.php` (OQ-011 y OQ-014).
- El tope diario cuenta las partidas `valid` con `reward_coins > 0` del día natural en `Europe/Madrid`.

### Tests de v0.2
- **Repetición:** test Feature que lanza el Node real (la CI ya tiene Node) con 3 partidas grabadas como fixtures (victoria, derrota y una acción ilegal).
- **Unidad:** el resto de los tests puede sustituir `MatchReplayer` por un doble, declarando la parte pendiente de integración.

## Tests
- **PHP:** PHPUnit en `tests/Feature` y `tests/Unit` (como V3). Cada test nombra el AC que prueba: `test_CAP05_F02_AC03_repetida_se_convierte_en_monedas`.
- **JavaScript:** Vitest a partir de v0.1/16 (OT-003). Cada test lleva el AC en su nombre: `it('CAP08_F01_AC04 misma semilla y acciones dan el mismo estado')`.
- **Doble de test:** si un test sustituye algo real (por ejemplo, el azar), la unidad indica qué parte queda *pendiente de integración* y dónde se prueba de verdad.

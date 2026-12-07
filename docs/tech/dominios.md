# Dominios

Un dominio es una parte del juego con sus propios datos y reglas. Cada unidad de trabajo declara los dominios que toca, para que quien implementa sepa qué puede romper y quien revisa sepa qué mirar. El código de dominio en minúsculas es el ámbito de los commits (por ejemplo, `feat(tnd): …`).

## Mapa

| Código | Dominio | Es dueño de (datos y reglas) | Rutas de código previstas | Capacidades |
|---|---|---|---|---|
| IDN | Identidad y cuentas | `users` (nick, `is_admin`, `selected_deck_id`), autenticación, perfil y rol de administrador | `app/Models/User.php`, `app/Actions/Fortify/`, `app/Http/Middleware/EnsureAdmin.php`, `resources/js/Pages/Auth/`, `resources/js/Pages/Profile/` | CAP01 |
| CAT | Catálogo | `cards`, slugs, siembra de las 52 cartas y el sprite por slug | `app/Models/Card.php`, `database/data/cartas.json`, `database/seeders/CardSeeder.php`, `resources/js/Pages/Catalog/`, `resources/js/Components/Card/` | CAP02 |
| ADM | Administración | Formularios y validación para crear y editar cartas, y almacenamiento de imágenes | `app/Http/Controllers/Admin/`, `app/Http/Requests/Admin/`, `resources/js/Pages/Admin/` | CAP03 |
| COL | Colección y monedas | `card_user`, `users.coins`, `coin_transactions` y el kit inicial | `app/Models/CoinTransaction.php`, `app/Services/Wallet.php`, `app/Services/StarterKit.php`, `resources/js/Pages/Collection/` | CAP04 |
| TND | Tienda | Tipos de sobre, precios, sorteo de cartas y conversión de repetidas | `app/Services/PackOpener.php`, `config/stramers.php` (precios y valores), `app/Http/Controllers/ShopController.php`, `resources/js/Pages/Shop/` | CAP05 |
| MAZ | Mazos | `decks`, `card_deck`, reglas de construcción y mazo seleccionado | `app/Models/Deck.php`, `app/Http/Controllers/DeckController.php`, `app/Http/Requests/DeckRequest.php`, `resources/js/Pages/Decks/` | CAP06 |
| CMB | Combate | Motor de combate (reglas y efectos por slug), IA, chat del directo, pantalla de partida y `matches` | `resources/js/Game/engine/`, `resources/js/Game/ai/`, `resources/js/Pages/Match/`, `app/Models/GameMatch.php`, `app/Http/Controllers/MatchController.php` | CAP08 |
| SOC | Social | Amistades y solicitudes de amistad | `app/Models/Friendship.php`, `app/Models/FriendRequest.php`, `app/Http/Controllers/FriendController.php`, `resources/js/Pages/Friends/` | CAP09 |
| MSG | Mensajería y notificaciones | `messages`, `notifications` y los tipos de notificación | `app/Models/Message.php`, `app/Notifications/`, `app/Http/Controllers/NotificationController.php`, `app/Http/Controllers/MessageController.php`, `resources/js/Components/Notifications/` | CAP10 |
| PRG | Progresión (v0.2) | `users.xp`, `users.level`, logros (`achievements` en datos y `achievement_user`) y el reparto de recompensas de una partida válida | `app/Services/Progression.php`, `app/Services/Achievements.php`, `database/data/logros.json`, `config/stramers.php` (recompensas, XP y niveles), `resources/js/Pages/Achievements/`, `resources/js/Pages/Profile/Public.vue` | CAP11-F02, CAP13, CAP14 y CAP15 |
| PLT | Plataforma | Menú principal, layout, estilo retro, rutas, CI e idioma | `resources/js/Pages/Menu.vue`, `resources/js/Layouts/`, `routes/web.php`, `resources/css/`, `lang/es/`, `.github/workflows/` | CAP07 y transversal |

## Dependencias entre dominios

Una flecha `A → B` significa que A usa datos o reglas de B. Ningún dominio escribe en las tablas de otro: llama a su servicio o modelo.

- **CAT** no depende de nadie.
- **ADM** usa CAT.
- **COL** usa IDN y CAT.
- **TND** usa COL y CAT.
- **MAZ** usa COL, CAT e IDN.
- **CMB** usa CAT, MAZ e IDN.
- **SOC** usa IDN y MSG, y el perfil público (v0.2/14) lee PRG (nivel y logros), CMB (`DifficultyRecord`, partidas válidas) y COL/CAT (`card_user`, `cards`).
- **MSG** usa IDN y SOC (solo para comprobar la amistad antes de mandar un mensaje).
- **PRG** usa IDN, COL (a través de `Wallet`), CMB (resultado y `stats` de la partida terminada en el servidor), MSG (notificaciones de logro) y los eventos de TND, MAZ y SOC para los logros que no son de partida.
- **CMB** (v0.2) llama a PRG solo cuando una partida termina en el servidor; PRG nunca ejecuta el motor.
- **PLT** usa todos para mostrar los accesos del menú.

## Matriz de impacto

Antes de cambiar algo, mira qué más hay que comprobar:

| Si cambias… | Revisa también |
|---|---|
| El esquema de `cards` o el formato de `database/data/cartas.json` | CAT, ADM, TND (sorteo por rareza y `obtainable`), MAZ (validación de invocaciones) y CMB (lectura del catálogo por slug) |
| Un slug de carta | CMB: los efectos están indexados por slug. **Un slug nunca cambia.** |
| `users` (columnas nuevas) | IDN, el registro de Fortify y `UserFactory`, que usan todos los tests |
| El saldo de monedas | COL (siempre a través de `Wallet`), TND y el menú (PLT) |
| `card_user` | COL, TND (repetidas) y MAZ (posesión) |
| `decks` o el mazo seleccionado | MAZ, CMB (mazo de la partida) y el menú (PLT) |
| La interfaz pública del motor | CMB (IA, pantalla de partida y simulación) |
| Un tipo de notificación | MSG, SOC y el contador del menú (PLT) |
| `routes/web.php` o el menú principal | PLT y la autenticación (IDN) de cada ruta nueva |
| `matches`, el formato de las acciones o `view` (v0.2) | CMB (servidor y cliente fino), PRG (recompensas, XP y logros de partida) y el perfil público |
| La interfaz de la IA, la dificultad o el formato de `state` (v0.2) | CMB: las partidas en curso guardan `state`; un cambio incompatible exige migrar o abandonar las partidas `started` (ADR-0006) |
| `database/data/logros.json` (v0.2) | PRG y cualquier dominio cuyo evento dispare un logro (TND, MAZ, SOC) |
| `config/stramers.php` | TND (precios y repetidas) y COL (saldo inicial) |

## Puntos calientes

Ficheros que tocan muchas unidades y que conviene modificar con cambios pequeños y en orden:
- `routes/web.php`
- `resources/js/Pages/Menu.vue`
- `app/Models/User.php`
- `database/migrations/`
- `database/data/cartas.json`
- `config/stramers.php`
- `package.json` y `package-lock.json`
- `composer.json` y `composer.lock`
- `lang/es/`
- `resources/js/Game/server/`, `app/Services/MatchEngine.php` y `app/Services/MatchService.php` (v0.2)
- `docs/spec/SPEC-GAPS.md`

## v0.3
- **PLT** pasa a ser dueño también del despliegue: `deploy/`, `.github/workflows/image.yml` y el canal `private-player.{id}`.
- **CMB** es dueño de las partidas entre amigos: `match_invitations`, el modo `friend`, los trabajos `TurnTimeout` y `ForfeitIfAway`, y el canal `presence-match.{id}`.
- **SOC** solo aporta la comprobación de amistad (`Friends::areFriends`) y el botón «Invitar».
- **PRG** no interviene: una partida entre amigos nunca llama a `Progression`.
- **Matriz de impacto:**

  | Si cambias… | Revisa también |
  |---|---|
  | El contrato de `MatchAdvanced` o de `steps` | El turno de la IA (v0.2.1/02) y la jugada del rival (v0.3) |
  | `createMatch` y los canales humanos | La IA, la simulación de equilibrio y las partidas grabadas |
  | La imagen o `deploy/` | La CI, el despliegue de la persona responsable y la guía `deploy/README.md` |


## v0.5 (experimento)
- **CMB** es dueño del escenario (`state.stage`, las reglas y los efectos de los lugares) y del interruptor `experiments.stage`.
- **CAT** cambia la categoría `construccion` a `lugar` y añade el campo `stage` a `cartas.json`.
- **TND** solo filtra en el sorteo los lugares nuevos cuando el experimento está apagado.
- **Matriz de impacto:** si cambias un efecto o el coste de un escenario, revisa el informe de equilibrio con `--stage on` y la IA (valoración de escenarios).

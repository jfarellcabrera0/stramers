# 🎮 Stramers

**Juego de cartas coleccionables sobre la cultura de internet: streamers, youtubers, memes y construcciones.**
Abre sobres, monta tu mazo de 20 cartas y gana el directo: tu vida son los **viewers** y tu recurso por turno son los **bits**.

![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![Vue](https://img.shields.io/badge/Vue-3-4FC08D?logo=vuedotjs&logoColor=white)
![Inertia](https://img.shields.io/badge/Inertia-3-9553E9)
![Tailwind](https://img.shields.io/badge/Tailwind-3-06B6D4?logo=tailwindcss&logoColor=white)
[![CI](https://github.com/jfarellcabrera0/stramers/actions/workflows/ci.yml/badge.svg)](https://github.com/jfarellcabrera0/stramers/actions/workflows/ci.yml)

<!-- Añade aquí una captura o un GIF de una partida: docs/img/partida.png -->

## ¿Cómo se juega?

1. **Colecciona.** Compra sobres de 5 cartas en la tienda con las monedas que ganas jugando. Las cartas repetidas se convierten en monedas.
2. **Construye.** Monta mazos de 20 cartas distintas de tu colección y elige con cuál entras en partida.
3. **Juega.** Enfréntate a la IA (Fácil, Normal o Difícil), también desde el móvil. Quien deja el canal rival a 0 viewers gana.
4. **Progresa.** Cada partida válida da monedas, experiencia, niveles y logros. Todo se valida en el servidor, así que no hay trampas posibles.

### Reglas en una mirada

| Concepto | Cómo funciona |
|---|---|
| **Viewers** | Tu vida: empiezas con 20. |
| **Bits** | Tu recurso por turno: crece 1 por turno hasta 10 y se recarga. |
| **Creadores** | Streamers y youtubers: se quedan en la mesa y atacan. |
| **Memes** | Efecto instantáneo; se descartan al usarse. |
| **Construcciones** | Se quedan en la mesa, no atacan y activan un efecto cada turno. |
| **Mesa** | Hasta 5 creadores o construcciones por canal. |
| **Rarezas** | Común, rara, épica y legendaria. |
| **Remontada** | El chat regala un bit extra al canal que va 5 o más viewers por detrás. |

El catálogo tiene **52 cartas** (con sus invocaciones). Los términos del juego están en el [glosario](GLOSSARY.md).

## Funcionalidades

- 🧑‍🎤 Cuentas con nick único y perfil público
- 🃏 Catálogo filtrable por categoría y rareza
- 🛠️ Administración de cartas (crear y editar, con imagen redimensionada)
- 📦 Colección, monedas y tienda de sobres (Normal, Súper y Mega)
- 🧱 Constructor de mazos
- 🤖 Partidas contra la IA con tres dificultades, aptas para móvil
- 🏆 Experiencia, niveles y logros
- 👥 Amigos, mensajes privados y notificaciones
- 🕹️ Partidas entre amigos por invitación, en tiempo real *(v0.3, en curso)*

## Stack

- **Backend:** PHP 8.3+, Laravel 13, Jetstream, Sanctum
- **Frontend:** Vue 3, Inertia, Tailwind CSS, Vite
- **Base de datos:** SQLite
- **Tests:** PHPUnit, Vitest, Laravel Pint
- **CI:** GitHub Actions (PHP 8.3 y 8.5, Node 22)

## Puesta en marcha

Necesitas PHP 8.3 o superior, Composer, Node 20 o superior y SQLite.

```bash
git clone https://github.com/jfarellcabrera0/stramers.git
cd stramers
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate --seed
php artisan storage:link
npm ci && npm run build
php artisan serve
```

Abre <http://localhost:8000>, regístrate o entra con el jugador de prueba que crea la siembra: `test@example.com` / `password`.

Para desarrollar con recarga en caliente:

```bash
composer dev
```

Para dar el rol de administrador a un jugador (permite crear y editar cartas):

```bash
php artisan stramers:admin test@example.com
```

Para reiniciar las cartas de un jugador (su colección vuelve al kit inicial y se queda con un único «Mazo inicial» seleccionado; no toca monedas, XP, logros, amistades, mensajes, historial ni tutorial). Es destructivo: prueba siempre antes con `--dry-run`, que no escribe nada y cuenta lo que se perdería:

```bash
php artisan stramers:reiniciar-cartas ana --dry-run   # simulacro: no cambia nada
php artisan stramers:reiniciar-cartas ana             # reinicia al jugador con nick «ana» (nick exacto)
php artisan stramers:reiniciar-cartas --todos --dry-run
php artisan stramers:reiniciar-cartas --todos         # pide escribir REINICIAR (o --force sin terminal)
```

Hay que dar exactamente una de las dos formas (nick o `--todos`). Por nick no pide confirmación (por defecto) y `--force` con nick no cambia nada. El nick se busca exacto, con las mayúsculas tal cual.

El reinicio real se hace con la aplicación en mantenimiento, sobre todo con `--todos`: `php artisan down` antes y `php artisan up` después. Si alguien guarda un mazo o inicia una partida durante el reinicio, puede quedar un mazo con cartas ya no poseídas o darse un error 500 puntual; no se pierden datos. Un jugador con una partida en curso se reinicia igual y la partida sigue; el comando lo avisa. Solo lo ejecuta la persona responsable, nunca una sesión (GAP-089).

## Tests

```bash
./vendor/bin/pint --test && npm run build && php artisan test && npx vitest run
```

Informe de equilibrio (simulación reproducible de la tasa de victorias de cada carta):

```bash
npm run sim:report
```

## Estructura

```
app/            Lógica de dominio (servicios, modelos, políticas, comandos)
resources/js/   Interfaz Vue + motor de combate (Game/)
database/data/  Catálogo de cartas y logros en JSON
docs/           Spec (PRD), arquitectura, ADR, diseño y planes por versión
prototipo/      Prototipo original del combate en un único HTML
```

## Documentación

- [`docs/spec/PRD.md`](docs/spec/PRD.md): qué hace el juego, con criterios de aceptación
- [`docs/tech/`](docs/tech/): arquitectura, dominios y decisiones (ADR)
- [`docs/design/estilo.md`](docs/design/estilo.md): estilo visual retro
- [`docs/plan/`](docs/plan/): unidades de trabajo por versión
- [`CLAUDE.md`](CLAUDE.md): cómo se trabaja en el repo (también para agentes)
- [`LATER.md`](LATER.md): lo que queda fuera por ahora

## Estado

| Versión | Contenido | Estado |
|---|---|---|
| v0.1 | Cuentas, catálogo, colección, tienda, mazos, combate contra la IA, amigos | ✅ |
| v0.2 | Partidas validadas, dificultades, niveles, logros, perfil público | ✅ |
| v0.2.1 | Cierre de v0.2 | 🚧 |
| v0.3 | Despliegue privado y partidas entre amigos | 📝 Planificada |

## Aviso

Proyecto personal y sin ánimo de lucro, para uso privado. Muchas cartas llevan nombres de creadores reales como homenaje; no hay afiliación ni respaldo por parte de ninguno de ellos. Mientras no se decida otra cosa, el juego no se publica ni se distribuye (OQ-008).

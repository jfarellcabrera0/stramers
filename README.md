# Stramers

Juego de cartas coleccionables sobre la cultura de internet: streamers, youtubers, memes y lugares.
- Tu vida son los **viewers** de tu directo y tu recurso por turno son los **bits**.
- Abres sobres, montas mazos de 20 cartas y juegas contra la IA.

Versión actual: **v0.1** (privada). Incluye:
- cuentas con nick;
- catálogo de 52 cartas;
- administración de cartas;
- colección y monedas;
- tienda de sobres;
- mazos;
- partida contra la IA, también en el móvil;
- amigos, mensajes y notificaciones.

## Ponerlo en marcha

Necesitas PHP 8.3 o superior, Composer, Node 20 o superior y SQLite.

```bash
composer install
```

```bash
cp .env.example .env && php artisan key:generate
```

```bash
touch database/database.sqlite && php artisan migrate --seed
```

```bash
php artisan storage:link
```

```bash
npm ci && npm run build
```

```bash
php artisan serve
```

Abre `http://localhost:8000` y regístrate, o entra con el jugador de prueba que crea la siembra: `test@example.com` con la contraseña `password`.

Para dar el rol de administrador a un jugador (permite crear y editar cartas):

```bash
php artisan stramers:admin test@example.com
```

## Tests

```bash
./vendor/bin/pint --test && npm run build && php artisan test && npx vitest run
```

## Documentación
- `CLAUDE.md`: cómo se trabaja en el repo (también para agentes).
- `docs/spec/PRD.md`: qué hace el juego, con criterios de aceptación.
- `docs/tech/`: arquitectura, dominios, decisiones (ADR) e inventario de versiones anteriores.
- `docs/design/estilo.md`: estilo visual retro.
- `docs/plan/`: unidades de trabajo por versión.
- `prototipo/`: el prototipo original del combate, en un único HTML.
- `GLOSSARY.md`: términos del juego.

Muchas cartas llevan nombres de creadores reales. Mientras no se decida otra cosa, el juego es solo para uso privado (OQ-008).

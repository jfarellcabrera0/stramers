# Perfil: tareas web en Laravel + Inertia + Vue

## Repositorio
- **Repositorio:** `jfarellcabrera0/stramers`.
- **Rama base:** `main`.
- **Requisitos:** PHP 8.3 o superior (la CI corre en 8.3 y 8.5), Composer, Node 20 o superior y SQLite.

## Comandos

| Para qué | Comando |
|---|---|
| Preparación | `composer install`, `cp .env.example .env`, `php artisan key:generate`, `touch database/database.sqlite`, `php artisan migrate --seed`, `php artisan storage:link` (imágenes de cartas) y `npm ci` |
| Test focalizado (PHP) | `php artisan test --filter=CAP05_F02` |
| Test focalizado (JavaScript, desde v0.1/16) | `npx vitest run -t CAP08_F01` |
| Formato | `./vendor/bin/pint` (comprobar sin cambiar: `./vendor/bin/pint --test`) |
| Compilar la interfaz (antes de los tests: las páginas necesitan `public/build/manifest.json`) | `npm run build` |
| Validación completa | `./vendor/bin/pint --test && npm run build && php artisan test`, más `npx vitest run` desde v0.1/16 |

Verificados el 2026-11-29 en PHP 8.3 y Node 22: `composer install` (lento tras el proxy: unos 10 min), `pint --test`, `npm ci` y `npm run build` funcionan. `php artisan migrate --seed` y `php artisan test` (24 correctos, 7 omitidos) funcionan tras eliminar una migración duplicada de doble factor (PR #1). En un `cp` con `-n` usa `--update=none`.

## Umbrales
- Todo test nuevo nombra su AC.
- No se fija cobertura mínima en v0.1, para no crear checks que no se mantengan.
- Ficheros de 300 líneas como máximo. Si una responsabilidad crece, va a un fichero nuevo.
- El motor de combate se divide por responsabilidad (reglas, efectos por slug, azar con semilla), nunca en un único fichero.

## Convenciones
- **Servidor:**
  - controladores finos;
  - las reglas van en `app/Services/`;
  - la validación va en Form Requests (`app/Http/Requests/`);
  - la autorización va en Policies (`app/Policies/`);
  - las rutas tienen nombre en inglés (`shop.index`) y URL en español (`/tienda`).
- **Base de datos:**
  - una migración por cambio y nunca se edita una migración ya fusionada;
  - claves foráneas e índices únicos según `docs/tech/arquitectura.md`.
- **Interfaz:**
  - una página Inertia por pantalla en `resources/js/Pages/<Dominio>/`;
  - los componentes compartidos van en `resources/js/Components/`;
  - estilo según `docs/design/estilo.md`;
  - textos en español.
- **Tests:**
  - PHPUnit con `RefreshDatabase`;
  - en el sorteo de sobres el azar se inyecta (`Random\Randomizer` con semilla), nunca se usa `inRandomOrder` sin controlar;
  - los dobles de test se declaran en la unidad.
- **Idioma de la aplicación:** `APP_LOCALE=es`. Los mensajes de validación van en `lang/es/` (punto caliente).

## Puntos calientes
`routes/web.php`, `resources/js/Pages/Menu.vue`, `app/Models/User.php`, `database/migrations/`, `database/data/cartas.json`, `config/stramers.php`, los lockfiles, `lang/es/` y `docs/spec/SPEC-GAPS.md`.

## Señales de tier
Ver `docs/process/work-unit-template.md`. En este proyecto son siempre L:
- `Wallet` y `PackOpener`;
- el registro y los permisos;
- el contrato de notificaciones;
- el port del motor de combate (por tamaño).

## Foco de la revisión
- La autorización por ruta y por dueño (mazos, notificaciones, mensajes).
- Que nada que deba decidir el servidor llegue del cliente.
- Transacciones con `lockForUpdate` en las monedas.
- Que los slugs no cambian.

## Extras del PR
- Título con el formato `tipo(dominio): …` y el id de la unidad.
- En el cuerpo: el mapa AC → test, los huecos añadidos y lo pendiente de integración.
- Si hay interfaz, captura en móvil (390 px de ancho) y en escritorio.

## Entorno
- Solo local y CI. No hay entornos desplegados en v0.1.
- Fuente del contrato: `docs/tech/arquitectura.md`.

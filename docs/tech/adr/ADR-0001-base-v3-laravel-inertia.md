# ADR-0001: V3 (Laravel + Jetstream + Inertia + Vue) es la base de v0.1

- **Estado:** aceptado (2026-11-29, por la persona responsable del proyecto en la sesión). La versión de Laravel y PHP se actualiza en v0.1/25 sin cambiar esta decisión.
- **Fecha:** 2026-11-29

## Contexto
Hay tres versiones:
- **V1:** Angular + Phaser, un esqueleto con el backend vacío.
- **V2:** Laravel 9 + Blade + jQuery. Es la más completa, pero tiene errores de seguridad (ver `docs/tech/legado.md`).
- **V3:** Laravel 11 + Jetstream + Inertia + Vue. Es una base limpia y con tests.

## Decisión
Se construye sobre V3. Las funcionalidades de V2 se reimplementan siguiendo el PRD, sin copiar su código. V1 solo aporta los datos de cartas.

## Consecuencias
- Se aprovechan la autenticación, el perfil y los tests de Jetstream.
- La interfaz de V2 (Blade y Bootstrap) se rehace en Vue con el estilo del prototipo.
- Las migraciones de V2 no se reutilizan. El esquema nuevo está en `docs/tech/arquitectura.md`.

## Versiones (v0.1/25, 2026-11-29)
Laravel 13.44, Jetstream 5.5, Sanctum 4.5, adaptador de Inertia 3.8 con `@inertiajs/vue3` 3.11, PHPUnit 12 y PHP 8.3 como mínimo (la CI corre en 8.3 y 8.5). La decisión no cambia.

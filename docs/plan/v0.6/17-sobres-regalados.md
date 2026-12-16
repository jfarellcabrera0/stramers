---
{"scheduling": {"version": 1, "id": "v0.6/17", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 17, "tier": "L", "dependencies": [], "domains": ["TND", "COL"], "paths": ["database/migrations/", "app/Models/", "app/Services/PackOpener.php", "app/Http/Controllers/", "routes/web.php", "tests/Feature/"], "hotspots": ["app/Services/PackOpener.php"]}}
---
# Unidad v0.6/17: Sobres regalados que se guardan sin abrir y se abren cuando quiere el jugador

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-17-sobres-regalados`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** decisión de la persona responsable del 2026-12-16: hay inventario de sobres sin abrir y **solo se consiguen como regalo** (P2: 2 sobres al salir una expansión). Lo pide v0.6/07 para el contador y el sobre destacado (GAP-092).

## Qué construir
1. Inventario de sobres sin abrir por jugador (tabla nueva): tipo de sobre, motivo del regalo y fecha.
2. Un servicio `PackGifts::grant(User, string $packType, string $reason, int $count)` que regala sobres. Es idempotente por `(usuario, motivo)`: regalar dos veces por el mismo motivo no duplica.
3. Abrir un sobre del inventario: consume uno y lo reparte con el mismo `PackOpener` que la compra (mismas probabilidades, OQ-004; mismas repetidas), sin cobrar monedas.
4. La prop compartida del jugador incluye `unopenedPacks` (recuento, y lista por tipo).
5. Comprar un sobre sigue abriéndolo al momento: la tienda no cambia.

## Alcance y camino
Servidor (migración, modelo, servicio, ruta y prop) y el test de punta a punta. Sin interfaz nueva salvo lo mínimo para abrir desde la ruta; el menú y el carrusel los hace v0.6/07.

## Dominios afectados
TND (Tienda y sobres), COL (Colección). Revisa la matriz de impacto de `docs/tech/dominios.md`: toca el reparto de sobres.

## Rutas afectadas
- `database/migrations/…_create_unopened_packs_table.php` (planificada)
- `app/Models/UnopenedPack.php` (planificada)
- `app/Services/PackGifts.php` (planificada)
- `app/Services/PackOpener.php`: abrir sin cobrar (existente)
- ruta `POST /sobres/{pack}/abrir` (planificada)

## Criterios de aceptación
Sin AC en la spec (GAP-092). Criterios locales:
- **Regalo:** dado un jugador, cuando se le regalan 2 sobres por un motivo, entonces su inventario tiene 2 sobres sin abrir.
- **Idempotencia:** cuando se le regala otra vez por el mismo motivo, entonces sigue teniendo 2.
- **Abrir:** dado un sobre sin abrir, cuando lo abre, entonces recibe 5 cartas con las reglas de CAP05-F02, no se le cobran monedas y le queda uno menos.
- **Ajeno:** un jugador no puede abrir un sobre de otro (403) ni uno que ya abrió (404).
- **Concurrencia:** dos peticiones a la vez sobre el mismo sobre lo abren una sola vez.
- **Compra sin cambios:** los tests de CAP05-F02 siguen en verde.

## Contratos de implementación
`PackGifts::grant()` es el único punto de entrada para regalar; la primera expansión (P2) lo llamará. Abrir va en transacción con bloqueo de la fila del sobre. Señales L: persistencia nueva, concurrencia.

## Ajustes y glosario
«Sobre» según `GLOSSARY.md`. «Sobre sin abrir» no está en el glosario: añadirlo en el PR (identificador `unopened pack`).

## Diseño
No aplica (sin interfaz propia).

## Relaciones y prerrequisitos
OQ-004 (probabilidades), P2 del PLAN, GAP-092.

## Primer checkpoint
Falla `test_v06_17_regalo_deja_dos_sobres_sin_abrir`; lo pasa la migración más `PackGifts::grant()`.

## Definition of Done
- [ ] Test «Regalo»
- [ ] Test «Idempotencia»
- [ ] Test «Abrir»
- [ ] Test «Ajeno»
- [ ] Test «Concurrencia»
- [ ] Tests de CAP05-F02 en verde
- [ ] CI en verde

## Tamaño y planificación
Tier L: persistencia nueva y concurrencia.

## Fuera de alcance
Qué regalos existen y cuándo se dan (lo decide cada expansión), la interfaz del menú (v0.6/07) y comprar sobres para guardarlos (decidido: solo regalos).

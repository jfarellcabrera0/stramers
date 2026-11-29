---
{"scheduling": {"version": 1, "id": "v0.1/09", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 9, "tier": "L", "dependencies": [{"task": "v0.1/02", "gate": "start"}, {"task": "v0.1/04", "gate": "start"}], "domains": ["COL", "IDN", "PLT"], "paths": ["database/migrations/*_add_coins_to_users_table.php", "database/migrations/*_create_coin_transactions_table.php", "app/Models/CoinTransaction.php", "app/Services/Wallet.php", "app/Exceptions/InsufficientCoins.php", "config/stramers.php", "app/Actions/Fortify/CreateNewUser.php", "app/Http/Middleware/HandleInertiaRequests.php", "resources/js/Pages/Menu.vue", "tests/Feature/Coins/WalletTest.php"], "hotspots": ["app/Models/User.php", "database/migrations/", "config/stramers.php", "resources/js/Pages/Menu.vue"]}}
---
# Unidad v0.1/09: El jugador tiene un saldo de monedas auditable que nunca baja de cero

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.1-09-monedas`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.1/02](02-menu-principal.md) (start), [v0.1/04](04-nick-jugador.md) (start).

## Qué construir
Saldo de monedas con un registro de movimientos, el servicio `Wallet` y el saldo visible en el menú. El saldo inicial se abona al registrarse. La tienda (v0.1/10) mostrará el saldo usando lo que deja esta unidad.

## Alcance y camino
Base de datos, servicio, hook del registro e interfaz del menú. CAP04-F02-AC01 pide mostrar el saldo también en la tienda: aquí se comparte como prop global y v0.1/10 lo muestra.

## Dominios afectados
COL (Colección y monedas), IDN (Identidad), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `database/migrations/*_add_coins_to_users_table.php`: saldo (planificada)
- `database/migrations/*_create_coin_transactions_table.php`: movimientos (planificada)
- `app/Models/CoinTransaction.php`: modelo (planificada)
- `app/Services/Wallet.php`: credit/debit con bloqueo (planificada)
- `app/Exceptions/InsufficientCoins.php`: excepción (planificada)
- `config/stramers.php`: saldo inicial (planificada)
- `app/Actions/Fortify/CreateNewUser.php`: saldo inicial con Wallet::credit (existente)
- `app/Http/Middleware/HandleInertiaRequests.php`: compartir el saldo (existente)
- `resources/js/Pages/Menu.vue`: mostrar el saldo (existente)
- `tests/Feature/Coins/WalletTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP04-F02-AC01:** Dado un jugador, entonces su saldo de monedas se ve en el menú principal y en la tienda.
- **CAP04-F02-AC02:** Dada cualquier operación, entonces el saldo de monedas nunca queda negativo.
- **CAP04-F02-AC03:** Dado cualquier cambio de saldo, entonces queda registrado un movimiento de monedas con el motivo, la cantidad y el saldo resultante.

## Contratos de implementación
Firmas de `Wallet` según `docs/tech/arquitectura.md`. Los motivos (`reason`) son un enum: `starting_balance`, `pack_purchase`, `duplicate_refund`.

## Ajustes y glosario
Monedas, Movimiento de monedas.

## Diseño
Chip con el saldo en el menú, con el color `--coin`.

## Relaciones y prerrequisitos
ADR-0004, **OQ-001 (nombre visible)** y **OQ-002 (saldo inicial)**. Sin resolver, se usa «Monedas» y 2000 desde la configuración y se anota como GAP.

## Primer checkpoint
Falla primero `test_CAP04_F02_AC02_debit_sin_saldo_lanza_y_no_cambia`.

## Definition of Done
- [ ] test_CAP04_F02_AC01_menu_muestra_saldo
- [ ] test_CAP04_F02_AC02_saldo_nunca_negativo (debit mayor que el saldo lanza InsufficientCoins y no cambia nada)
- [ ] test_CAP04_F02_AC03_cada_cambio_registra_movimiento_con_saldo_resultante
- [ ] test_registro_abona_saldo_inicial_via_wallet
- [ ] CI en verde

## Tamaño y planificación
Tier **L**. L: concurrencia y bloqueos, y es un contrato compartido (TND y, más adelante, las recompensas).

## Fuera de alcance
Compras (v0.1/11) y recompensas por partida (OQ-006).

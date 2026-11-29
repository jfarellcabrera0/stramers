# ADR-0004: Las monedas se cambian solo con Wallet y cada cambio queda registrado

- **Estado:** aceptado (2026-11-29, por la persona responsable del proyecto, en sesión).
- **Fecha:** 2026-11-29

## Contexto
En V2, el saldo (`money`) se modificaba desde varios sitios, sin transacciones, y el cliente decidía lo que recibía. CAP04-F02 y CAP05-F02 exigen que el saldo no sea negativo, que las compras sean atómicas y que las compras simultáneas sean seguras.

## Decisión
- **`users.coins`** guarda el saldo actual.
- **`coin_transactions`** registra cada cambio (cantidad, saldo resultante, motivo y `meta`).
- **Solo `App\Services\Wallet` escribe el saldo.** Lo hace dentro de una transacción de base de datos que bloquea la fila del jugador (`lockForUpdate`).
- **Los valores del juego viven en `config/stramers.php`:** precios de los sobres, monedas por repetida y saldo inicial.

## Consecuencias
- Las compras simultáneas se serializan por jugador.
- Se puede auditar y reconstruir el saldo.
- SQLite no bloquea filas sino toda la base de datos. Los tests de concurrencia (CAP05-F02-AC05) comprueban el resultado, no el mecanismo.

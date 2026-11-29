# ADR-0003: El catálogo vive en la base de datos, se siembra desde JSON y se identifica por slug

- **Estado:** aceptado (2026-11-29, por la persona responsable del proyecto, en sesión).
- **Fecha:** 2026-11-29

## Contexto
Hoy los datos de cartas están en tres sitios: el JSON de V1, el código del prototipo y, en V2, la tabla `cards`. Los efectos están programados por id de carta en el prototipo, y la administración (CAP03) debe poder cambiar estadísticas y textos.

## Decisión
- **`database/data/cartas.json`** contiene las 52 cartas con el equilibrio del prototipo v0.10. `CardSeeder` lo carga con un upsert por `slug`.
- **Después de la siembra, la base de datos es la fuente única.** La partida recibe el catálogo desde el servidor y no usa ninguna copia en el código del cliente.
- **El slug es inmutable.** Los efectos del motor se buscan por slug. Una carta sin efecto programado se comporta como un creador o un meme sin efecto.

## Consecuencias
- Un cambio de equilibrio puede hacerse desde administración sin desplegar código, salvo que cambie un efecto.
- Volver a ejecutar la siembra sobrescribe los cambios hechos desde administración en las cartas sembradas. Si la siembra solo crea las cartas que faltan o también actualiza las existentes se decide en OT-005.

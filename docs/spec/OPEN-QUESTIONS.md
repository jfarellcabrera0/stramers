# Preguntas abiertas

Tipos de pregunta:
- **OQ:** decisión de negocio o de producto.
- **OT:** tensión técnica.
- **OR:** petición a otro equipo o a terceros.

La numeración nunca se reutiliza. Cada pregunta propone una opción por defecto, pero el defecto **no es una decisión**: hasta que un humano marque la pregunta como resuelta, las unidades bloqueadas no la aplican. Cuando se resuelve, la decisión pasa al PRD o a un ADR y aquí queda el enlace.

---

## OQ-001: Nombre de la moneda de la cuenta
- **Contexto / ref:** CAP04-F02. En V2 se llamaba `money`. En el combate, el recurso es «bits» (el original usaba Ethereum).
- **Opciones:**
  - A) Monedas.
  - B) Subs.
  - C) Créditos.
  - D) Otro nombre temático.
- **Defecto propuesto:** A. Es neutro y no se confunde con los bits.
- **Bloquea:** solo los textos de la interfaz de v0.1/09 en adelante. El identificador en el código es `coins` en cualquier caso.
- **Decisión:** opción A, «Monedas». El identificador en el código es `coins`.
- **Estado:** resuelta (2026-11-29, por la persona responsable del proyecto, en sesión).

## OQ-002: Precio de los sobres y saldo inicial
- **Contexto / ref:** CAP05-F01-AC01, CAP04-F02. En V2 los sobres eran gratis (no se cobraban) y las repetidas daban 300/400/1000/2000.
- **Opciones:**
  - A) Normal 1000, Súper 2500, Mega 5000; saldo inicial 2000.
  - B) Otros valores.
- **Defecto propuesto:** A. Con él, un jugador nuevo puede abrir 2 sobres normales.
- **Bloquea:** v0.1/09 (saldo inicial) y v0.1/10 (precios).
- **Decisión:** opción A (Normal 1000, Súper 2500, Mega 5000; saldo inicial 2000). Los valores viven en la configuración del juego, no en el código.
- **Estado:** resuelta (2026-11-29, por la persona responsable del proyecto, en sesión).

## OQ-003: Contenido del kit inicial
- **Contexto / ref:** CAP04-F01-AC03. En V2 un jugador nuevo empezaba sin cartas y no podía crear ningún mazo.
- **Opciones:**
  - A) Las 16 comunes y 4 raras fijas (20 cartas).
  - B) 20 cartas al azar con la composición del mazo de la IA.
  - C) Un mazo de inicio ya montado y seleccionado.
- **Defecto propuesto:** C, usando las cartas de A, con el mazo ya creado y seleccionado para poder jugar desde el primer minuto.
- **Bloquea:** v0.1/08.
- **Decisión:** opción C, con las cartas de A: las 16 comunes y 4 raras fijas, con el mazo ya creado y seleccionado. Las 4 raras concretas las eligió la implementación (GAP-008) y siguen pendientes de confirmar.
- **Estado:** resuelta (2026-11-29, por la persona responsable del proyecto, en sesión).

## OQ-004: Probabilidades dentro de cada sobre
- **Contexto / ref:** CAP05-F02-AC02. V2 elegía 5 cartas al azar y de forma uniforme entre las cartas de las rarezas permitidas.
- **Opciones:**
  - A) Uniforme entre cartas (como V2).
  - B) Pesos por rareza; por ejemplo, Normal 75 % comun y 25 % rara.
- **Defecto propuesto:** A. Es lo que hacía V2 y los pesos se pueden añadir después sin romper nada.
- **Bloquea:** v0.1/11.
- **Decisión:** opción A: sorteo uniforme entre las cartas obtenibles que no son invocación, dentro de las rarezas permitidas de cada sobre. Los pesos por rareza se pueden añadir después.
- **Estado:** resuelta (2026-11-29, por la persona responsable del proyecto, en sesión).

## OQ-005: Reglas de construcción de mazos
- **Contexto / ref:** CAP06-F01. V2: 20 cartas distintas, sin límites de rareza. El prototipo usa para la IA 1 legendaria, 3 épicas, 9 raras y 7 comunes.
- **Opciones:**
  - A) Como V2.
  - B) Añadir límites de rareza.
- **Defecto propuesto:** A. Los límites de rareza están en `LATER.md`.
- **Bloquea:** nada. El PRD ya refleja A; esta pregunta sirve para confirmarlo.
- **Decisión:** opción A, como V2: 20 cartas distintas de la colección, sin límites de rareza. Implementado en v0.1/13.
- **Estado:** resuelta (2026-11-29, por la persona responsable del proyecto, en sesión).

## OQ-006: Recompensa por partida
- **Contexto / ref:** CAP08-F02. El resultado lo calcula el cliente (ver ADR-0002), así que una recompensa en monedas se podría falsificar.
- **Opciones:**
  - A) Sin recompensa en v0.1.
  - B) Recompensa por victoria con tope diario (por ejemplo, 100 monedas y 5 victorias al día).
  - C) Recompensa solo cuando el servidor pueda validar la partida (repetición por semilla y acciones).
- **Defecto propuesto:** A. Si se elige B o C, se añade CAP08-F02-AC03 y una unidad nueva.
- **Bloquea:** nada en v0.1 con el defecto A.
- **Decisión:** opción A: sin recompensa por partida en v0.1. El resultado lo envía el cliente y no se valida, así que solo se guarda en el historial. Si se quiere recompensa, hace falta otra decisión (B o C) y una unidad nueva.
- **Estado:** resuelta (2026-11-29, por la persona responsable del proyecto, en sesión).

## OQ-007: Efectos de las cartas creadas desde administración
- **Contexto / ref:** CAP03-F01, CAP08-F01-AC05. Los efectos están programados en el motor por slug. Una carta nueva creada desde administración no tiene efecto programado.
- **Opciones:**
  - A) Puede existir, pero no es obtenible mientras no tenga efecto programado (su texto es solo descriptivo).
  - B) Solo se pueden crear creadores sin efecto.
- **Defecto propuesto:** A, reforzado por CAP03-F01-AC04.
- **Bloquea:** nada. Afecta a qué se comunica al administrador.
- **Decisión:** opción A: una carta creada desde administración puede existir, pero no es obtenible mientras no tenga efecto programado; en la partida se avisa de las cartas sin efecto.
- **Estado:** resuelta (2026-11-29, por la persona responsable del proyecto, en sesión).

## OQ-008: Nombres e imágenes de personas reales
- **Contexto / ref:** todo el catálogo. Muchas cartas llevan nombres de creadores reales.
- **Opciones:**
  - A) Pedir permiso a cada creador.
  - B) Nombres de parodia.
  - C) Mantenerlos mientras el juego sea privado.
- **Defecto propuesto:** C, sin publicar nada en abierto hasta decidir.
- **Bloquea:** cualquier despliegue público (fuera de v0.1).
- **Decisión:** opción C: se mantienen los nombres reales mientras el juego sea privado, y no se publica nada en abierto hasta decidir otra cosa. Cualquier despliegue público vuelve a abrir esta pregunta.
- **Estado:** resuelta (2026-11-29, por la persona responsable del proyecto, en sesión).

## OQ-009: Funciones de cuenta de Jetstream
- **Contexto / ref:** CAP01. V3 trae activos el borrado de cuenta y la verificación en dos pasos.
- **Opciones:**
  - A) Mantener ambas.
  - B) Desactivar la verificación en dos pasos.
  - C) Desactivar ambas.
- **Defecto propuesto:** A.
- **Bloquea:** nada (no se toca la configuración).
- **Decisión:** opción A: se mantienen el borrado de cuenta y la verificación en dos pasos.
- **Estado:** resuelta (2026-11-29, por la persona responsable del proyecto, en sesión).

## OQ-010: ¿Se exige verificar el email?
- **Contexto / ref:** CAP01-F01-AC01. V3 tiene `emailVerification` desactivado y no hay servidor de correo configurado.
- **Opciones:**
  - A) No en v0.1.
  - B) Sí.
- **Defecto propuesto:** A.
- **Bloquea:** nada con el defecto A.
- **Decisión:** opción A: no se exige verificar el email en v0.1.
- **Estado:** resuelta (2026-11-29, por la persona responsable del proyecto, en sesión).

---

## OT-001: Motor de combate en el cliente o en el servidor
- **Contexto / ref:** CAP08, ADR-0002.
- **Tensión:** portar el motor JavaScript del prototipo es rápido, pero el cliente puede hacer trampas. Reescribirlo en PHP da autoridad al servidor, pero duplica el trabajo y empeora la respuesta de la partida.
- **Defecto propuesto:** motor en JavaScript puro, determinista y con semilla, ejecutado en el cliente (ADR-0002, propuesto). El servidor solo guarda el historial.
- **Decisión:** motor en JavaScript puro, determinista y con semilla, en el cliente; el servidor solo guarda el historial. ADR-0002 aceptado.
- **Estado:** resuelta (2026-11-29, por la persona responsable del proyecto, en sesión).

## OT-002: Notificaciones: consulta periódica o websockets
- **Contexto / ref:** CAP10-F01-AC04.
- **Defecto propuesto:** consulta periódica cada 20 s mientras la página está visible. Reverb y websockets quedan en `LATER.md`.
- **Decisión:** consulta periódica cada 20 s mientras la página está visible (`GET /notificaciones?count=1`, pausada con la pestaña oculta); websockets quedan en `LATER.md`. Implementado en v0.1/23 y en la conversación de v0.1/24.
- **Estado:** resuelta (2026-11-29, por la persona responsable del proyecto, en sesión).

## OT-003: Tests de JavaScript
- **Contexto / ref:** CAP08-F01-AC04. V3 no tiene ningún runner de tests de JavaScript.
- **Defecto propuesto:** añadir Vitest en v0.1/16 (cambia `package.json` y el lockfile).
- **Decisión:** Vitest, con `happy-dom` y `@vue/test-utils`, desde v0.1/16.
- **Estado:** resuelta (2026-11-29, por la persona responsable del proyecto, en sesión).

## OT-004: Base de datos de producción
- **Contexto / ref:** `.env.example` usa SQLite.
- **Defecto propuesto:** SQLite en desarrollo y tests. La base de producción se decide al desplegar (fuera de v0.1). Las migraciones no usan nada exclusivo de un motor de base de datos.
- **Decisión:** SQLite en desarrollo y tests. La base de producción se decide al desplegar (fuera de v0.1); las migraciones no usan nada exclusivo de un motor.
- **Estado:** resuelta (2026-11-29, por la persona responsable del proyecto, en sesión).

## OT-005: ¿La siembra actualiza las cartas que ya existen?
- **Contexto / ref:** CAP02-F01-AC04, ADR-0003. Si la siembra sobrescribe, se pierden los cambios hechos desde administración. Si solo crea las que faltan, un cambio de equilibrio en el JSON no llega a las bases de datos ya sembradas.
- **Defecto propuesto:** por defecto solo crea las que faltan. La opción `--force` (`php artisan db:seed --class=CardSeeder` con la variable `STRAMERS_SEED_FORCE=1`) también actualiza las existentes.
- **Bloquea:** v0.1/01 solo en el detalle de la opción. El defecto es seguro.
- **Decisión:** por defecto la siembra solo crea las cartas que faltan; no hay opción `--force`. Si más adelante hace falta actualizar las existentes, se plantea una OT nueva.
- **Estado:** resuelta (2026-11-29, por la persona responsable del proyecto, en sesión).

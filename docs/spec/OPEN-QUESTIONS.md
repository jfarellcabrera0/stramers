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
- **v0.2:** la persona responsable eligió para v0.2 el bloque de progresión, que aplica la opción C con el servidor dirigiendo la partida (CAP11, ADR-0006, que sustituye a ADR-0005). Las cantidades están en OQ-011.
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


## OQ-011: Recompensa por victoria y tope diario
- **Contexto / ref:** CAP11-F02.
- **Opciones:**
  - A) Fácil 50, Normal 100 y Difícil 200 monedas por victoria; 5 victorias recompensadas al día (día natural en Europe/Madrid).
  - B) Otros valores.
- **Defecto propuesto:** A. Con sobres de 1000, 2500 y 5000 monedas, un día completo en Normal da medio sobre Normal.
- **Bloquea:** v0.2/04 (los valores; el mecanismo no).
- **Decisión:** opción A: Fácil 50, Normal 100 y Difícil 200 monedas por victoria válida; 5 victorias recompensadas al día (día natural en Europe/Madrid). Los valores viven en `config/stramers.php`.
- **Estado:** resuelta (2026-11-29, por la persona responsable del proyecto, en sesión).

## OQ-012: Qué hace distinta a cada dificultad
- **Contexto / ref:** CAP12-F01-AC03. El AC fija que solo cambian las decisiones de la IA, no las reglas.
- **Opciones:**
  - A) Fácil elige al azar entre las acciones legales (con la semilla) la mitad de las veces y, si no, juega como Normal. Difícil prueba cada acción posible un paso por delante y elige la que deja mejor la mesa.
  - B) Fácil y Difícil cambian también reglas (bits extra, vida inicial).
- **Defecto propuesto:** A. B rompería «mismas reglas» y el equilibrio medido.
- **Bloquea:** v0.2/06.
- **Decisión:** opción A: solo cambian las decisiones de la IA. Fácil juega al azar (con la semilla) la mitad de las veces y, si no, como Normal. Difícil prueba cada acción un paso por delante y elige la que deja mejor la mesa. Normal es la IA de v0.1.
- **Estado:** resuelta (2026-11-29, por la persona responsable del proyecto, en sesión).

## OQ-013: Rangos de equilibrio y aprobación
- **Contexto / ref:** CAP12-F02-AC02. Los rangos del AC (50–56 % quien empieza; 44–56 % por carta) son una propuesta.
- **Opciones:**
  - A) Esos rangos. La unidad propone los cambios de cartas y un humano los aprueba en el PR, carta a carta.
  - B) Otros rangos.
  - C) No tocar cartas en v0.2: solo el informe.
- **Defecto propuesto:** A.
- **Bloquea:** v0.2/08.
- **Decisión:** opción A: rangos de 50–56 % para quien empieza y de 44–56 % por carta. La unidad v0.2/08 propone cambios mínimos de coste, daño o vida (sin tocar efectos) y la persona responsable aprueba cada carta en el PR.
- **Estado:** resuelta (2026-11-29, por la persona responsable del proyecto, en sesión).

## OQ-014: Experiencia, tabla de niveles y recompensa por nivel
- **Contexto / ref:** CAP13-F01.
- **Opciones:**
  - A) Victoria 30, empate 15 y derrota 10 XP, multiplicados por 1 (Fácil), 1,5 (Normal) o 2 (Difícil) y redondeados hacia abajo. Pasar del nivel N al N+1 cuesta 100·N XP, hasta el nivel 50. Cada nivel nuevo da 200 monedas.
  - B) Otra tabla.
- **Defecto propuesto:** A.
- **Bloquea:** v0.2/09 y v0.2/10 (los valores; el mecanismo no).
- **Decisión:** opción A: victoria 30, empate 15 y derrota 10 XP, multiplicados por 1 (Fácil), 1,5 (Normal) o 2 (Difícil) y redondeados hacia abajo. Pasar del nivel N al N+1 cuesta 100·N XP, hasta el nivel 50. Cada nivel nuevo da 200 monedas.
- **Estado:** resuelta (2026-11-29, por la persona responsable del proyecto, en sesión).

## OQ-015: Lista inicial de logros
- **Contexto / ref:** CAP14-F01-AC01.
- **Defecto propuesto:** 12 logros, con recompensa entre 100 y 500 monedas:
  - primera victoria;
  - 10 victorias;
  - 50 victorias;
  - ganar en Difícil;
  - ganar con el récord de TheGrefg;
  - hacer el combo de IlloJuan;
  - remontar: ganar tras ir 10 o más viewers por detrás;
  - abrir el primer sobre;
  - tener la mitad del catálogo;
  - tener el catálogo completo;
  - crear un mazo propio (no el inicial);
  - hacer el primer amigo.

  Las cantidades exactas las fija la persona responsable al revisar v0.2/11.
- **Bloquea:** v0.2/11 (la lista), v0.2/12 y v0.2/13 (las condiciones concretas).
- **Decisión:** la lista propuesta de 12 logros, con recompensa de 100 monedas para los fáciles, 250 para los medios y 500 para los difíciles. La unidad v0.2/11 asigna cada logro a su tramo y la persona responsable lo revisa en el PR.
- **Estado:** resuelta (2026-11-29, por la persona responsable del proyecto, en sesión).

## OQ-016: Quién puede ver el perfil de un jugador
- **Contexto / ref:** CAP15-F01-AC02.
- **Opciones:**
  - A) Cualquier jugador con sesión que conozca el nick.
  - B) Solo los amigos.
- **Defecto propuesto:** A. El perfil no muestra nada privado (CAP15-F01-AC03).
- **Bloquea:** v0.2/14 (la regla de acceso).
- **Decisión:** opción A: cualquier jugador con sesión que conozca el nick puede ver el perfil público, que nunca muestra datos privados (CAP15-F01-AC03).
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

## OT-006: Dónde se valida la partida en el servidor
- **Contexto / ref:** CAP11-F01, ADR-0005 y ADR-0006.
- **Opciones:**
  - A) Repetir la partida en Node al terminar (ADR-0005).
  - B) Que el servidor dirija la partida acción a acción por HTTP (ADR-0006).
  - C) Igual que B, pero por websocket.
- **Defecto propuesto:** B, elegida por la persona responsable el 2026-11-29 («para simplificar; el websocket, a futuro»). Está pendiente de que acepte ADR-0006.
- **Decisión:** opción B: el servidor dirige la partida acción a acción por HTTP (ADR-0006, aceptado). El websocket queda para las partidas entre jugadores (`LATER.md`).
- **Estado:** resuelta (2026-11-29, por la persona responsable del proyecto, en sesión).

## OT-007: Límites de las acciones de partida
- **Contexto / ref:** CAP11-F01-AC08, ADR-0006. Cada acción arranca Node en el servidor, así que hace falta acotar su coste.
- **Defecto propuesto:**
  - 3 segundos como máximo por ejecución del motor (incluido el turno de la IA);
  - 4 KB como máximo por acción;
  - 120 acciones por minuto y jugador;
  - una partida en curso por jugador (volver a «Jugar» la retoma, CAP11-F01-AC10).

  Si el motor falla o se pasa de tiempo, la acción devuelve un error, la partida no cambia y el jugador puede reintentar.
- **Decisión:** los límites propuestos: 3 s por ejecución del motor (incluido el turno de la IA), 4 KB por acción, 120 acciones por minuto y jugador, y una sola partida en curso por jugador.
- **Estado:** resuelta (2026-11-29, por la persona responsable del proyecto, en sesión).

## OT-008: Cómo se ejecuta el motor en el servidor
- **Contexto / ref:** ADR-0006.
- **Opciones:**
  - A) Node lanzado por Laravel en cada petición, con el estado guardado en la base de datos.
  - B) Un proceso de Node persistente al que Laravel llama por HTTP interno.
  - C) Portar el motor a PHP.
- **Defecto propuesto:** A. No añade servicios y hay una única copia del motor. Si el retraso medido en v0.2/01 supera los 300 ms por acción, se pasa a B sin cambiar el contrato con el navegador.
- **Decisión:** opción A: Node lanzado por Laravel en cada petición, con el estado en la base de datos. Si la unidad v0.2/01 mide más de 300 ms por acción, se pasa a un proceso de Node persistente sin cambiar el contrato con el navegador.
- **Estado:** resuelta (2026-11-29, por la persona responsable del proyecto, en sesión).

---

## OQ-017: Quién puede entrar en el despliegue privado
- **Contexto / ref:** CAP17-F01-AC03, OQ-008 (solo uso privado), ADR-0007.
- **Opciones:**
  - A) Cloudflare Access con una lista de emails autorizados, que mantiene la persona responsable en el panel de Cloudflare.
  - B) Sin Cloudflare Access: cualquiera con la URL puede registrarse.
  - C) Registro cerrado en la app, con invitación por código.
- **Defecto propuesto:** A. Cumple OQ-008 sin tocar la app, y el plan gratuito de Cloudflare Zero Trust cubre a un grupo de amigos.
- **Bloquea:** v0.3/01 (configuración del túnel).
- **Decisión:** opción A: Cloudflare Access con una lista de emails autorizados, que mantiene la persona responsable en el panel de Cloudflare.
- **Estado:** resuelta (2026-11-30, por la persona responsable del proyecto, en sesión).

## OQ-018: Caducidad de las invitaciones
- **Contexto / ref:** CAP18-F01-AC02, que fija 2 minutos como propuesta.
- **Defecto propuesto:** 2 minutos. La caducidad está en `config/stramers.php`.
- **Bloquea:** nada (el valor es configurable).
- **Decisión:** 2 minutos, como ya está implementado (valor en `config/stramers.php`).
- **Estado:** resuelta (2026-12-01, por la persona responsable del proyecto, en sesión).

## OQ-019: Turnos agotados seguidos antes de perder por abandono
- **Contexto / ref:** CAP18-F02-AC05.
- **Opciones:**
  - A) 3 turnos seguidos.
  - B) Nunca: los turnos solo pasan solos.
- **Defecto propuesto:** A. Evita partidas zombis cuando alguien se va sin cerrar la página.
- **Bloquea:** v0.3/08.
- **Decisión:** opción A: 3 turnos agotados seguidos hacen perder la partida por abandono (valor en `config/stramers.php`).
- **Estado:** resuelta (2026-11-30, por la persona responsable del proyecto, en sesión).

## OQ-020: Correo para recuperar la contraseña en el despliegue
- **Contexto / ref:** CAP01 (Jetstream), ADR-0007. Sin servidor de correo, «He olvidado mi contraseña» no envía nada.
- **Opciones:**
  - A) Un proveedor SMTP con plan gratuito (por ejemplo, Brevo o Resend) configurado por secreto.
  - B) Sin correo: un administrador cambia la contraseña con un comando de consola.
- **Defecto propuesto:** B al principio (menos piezas), y A cuando haya más de un puñado de jugadores.
- **Bloquea:** nada.
- **Decisión:** opción B por ahora: sin correo; un administrador cambia la contraseña con un comando de consola. El correo (opción A) se añade cuando haya más jugadores.
- **Estado:** resuelta (2026-12-01, por la persona responsable del proyecto, en sesión).

## OT-009: Base de datos y copias de seguridad en k3s
- **Contexto / ref:** CAP17-F01-AC04, ADR-0007.
- **Defecto propuesto:**
  - PostgreSQL 17 en un `StatefulSet` con volumen `local-path` (el de k3s);
  - `pg_dump` diario a las 04:00 en un segundo volumen, con 14 copias;
  - la guía explica cómo sacar las copias de casa (por ejemplo, rclone a un almacenamiento externo), que configura la persona responsable.
- **Decisión:** se acepta el defecto, al aceptar ADR-0007: PostgreSQL 17 en un `StatefulSet` y `pg_dump` diario con 14 copias.
- **Estado:** resuelta (2026-11-30, por la persona responsable del proyecto, en sesión).

## OT-010: Cómo se pasa el turno al agotarse el tiempo
- **Contexto / ref:** CAP18-F02-AC04, ADR-0008.
- **Defecto propuesto:** un trabajo en cola retrasado 75 s por turno, ligado al `seq`, con el trabajador de colas de la base de datos (`QUEUE_CONNECTION=database`). Margen de error aceptado: hasta 2 s.
- **Decisión:** se acepta el defecto, al aceptar ADR-0008: un trabajo en cola retrasado 75 s por turno, ligado al `seq`.
- **Estado:** resuelta (2026-11-30, por la persona responsable del proyecto, en sesión).

## OQ-021: Las repetidas del sobre Normal dan beneficio
- **Contexto / ref:** CAP05-F02-AC03 (v0.1), OQ-002 y OQ-004. Lo detectó QA el 2026-12-02. El sobre Normal cuesta 1000 (200 por carta), pero una común repetida devolvía 300 y una rara 400. Con la colección de comunes y raras completa (35 cartas, y el kit inicial ya trae 20), cada sobre Normal devolvía unas 1770 monedas: unas 770 de beneficio, sin límite. El Súper rondaba el equilibrio (−130) y el Mega perdía (−1000).
- **Opciones:**
  - A) Bajar las repetidas a comun 50, rara 100, epica 300 y legendaria 800.
  - B) A, y además que el sobre prefiera cartas que aún no se tienen.
  - C) Repetidas al 40 % del precio por carta del sobre.
  - D) Subir el precio del Normal a 2500.
- **Decisión:** opción A, con la regla de CAP05-F02-AC09 (ningún sobre puede devolver por repetidas tanto como su precio, ni en el peor caso). Con estos valores, el peor caso devuelve el 50 % del Normal (500), el 60 % del Súper (1500) y el 80 % del Mega (4000). Los saldos ya acumulados no se tocan: todavía no hay despliegue real.
- **Estado:** resuelta (2026-12-02, por la persona responsable del proyecto, en sesión).

---

## OQ-022: Los 5 escenarios del experimento
- **Contexto / ref:** CAP19-F02-AC02, CAP19-F01-AC05.
- **Defecto propuesto:**

  | Escenario | Rareza | Coste | Efecto | A quién favorece |
  |---|---|---|---|---|
  | Andorra | rara | 2 | Al empezar el turno de su dueño, cura 2 a un aliado herido al azar. | Dueño |
  | La caída de los influencers | rara | 2 | Al empezar cada turno, el creador con más daño del canal que empieza recibe 1 de daño (a igualdad, uno al azar). Los grandes caen y los pequeños aguantan. | Los dos |
  | Colaboración con gran marca | épica | 3 | Al empezar el turno de su dueño, gana 1 bit extra para ese turno: es el dinero del patrocinio. | Dueño |
  | La Velada del Año | rara | 2 | Los ataques entre creadores hacen +1 de daño a los dos que se pegan. Es noche de combates, no de golpes a los viewers. | Los dos |
  | Reddit | épica | 2 | La primera vez en cada turno que su dueño juega un meme, roba 1 carta: un meme lleva a otro. | Dueño |

  Nombres elegidos por la persona responsable (2026-12-02), y efectos ajustados a esos nombres a petición suya. Quedan 3 escenarios que favorecen a su dueño (Andorra, Colaboración y Reddit) y 2 que son regla para los dos (La caída y La Velada). «La Velada del Año» y «Reddit» son nombres de un evento y una marca reales: como el resto del catálogo, se mantienen mientras el juego sea privado (OQ-008, opción C), y habrá que revisarlos antes de cualquier publicación. Los valores se ajustan después con el informe de equilibrio, aprobando cada cambio en el PR.
- **Bloquea:** v0.5/02 (los valores; el mecanismo no).
- **Decisión:** los 5 escenarios de la tabla, con esos costes, rarezas y efectos. Cualquier ajuste posterior lo aprueba la persona responsable en el PR, a la vista del informe de equilibrio de v0.5/06.
- **Estado:** resuelta (2026-12-02, por la persona responsable del proyecto, en sesión).

## OQ-023: Cómo se enciende el experimento
- **Contexto / ref:** CAP19-F01-AC06.
- **Opciones:**
  - A) Un interruptor global en la configuración (`STRAMERS_ESCENARIOS=true`), para todas las partidas del despliegue.
  - B) Además, quien invita elige al invitar si la partida entre amigos lleva escenarios.
- **Defecto propuesto:** A. Es lo más simple para probar en casa; B solo si se quiere comparar en la misma noche.
- **Bloquea:** v0.5/01.
- **Decisión:** opción A: un interruptor global en la configuración (`STRAMERS_ESCENARIOS`) para todas las partidas del despliegue.
- **Estado:** resuelta (2026-12-02, por la persona responsable del proyecto, en sesión).

## OQ-024: Cuántos escenarios puede llevar un mazo
- **Contexto / ref:** CAP19-F02-AC02. Hoy un mazo son 20 cartas distintas (OQ-005), así que como mucho llevaría los 5 escenarios.
- **Opciones:**
  - A) Sin límite aparte (como máximo 5, por ser distintas).
  - B) Como mucho 2 escenarios por mazo.
- **Defecto propuesto:** A. El informe de equilibrio dirá si hace falta un límite.
- **Bloquea:** nada.
- **Decisión:** opción A: sin límite aparte; como las cartas de un mazo son distintas, como mucho 5 escenarios. Si el informe de equilibrio lo pide, se plantea un límite en una pregunta nueva.
- **Estado:** resuelta (2026-12-02, por la persona responsable del proyecto, en sesión).

## OQ-025: ¿El escenario de la partida es visible antes de jugarlo?
- **Contexto / ref:** CAP19-F01-AC01.
- **Defecto propuesto:** no. La zona empieza vacía y los escenarios están en el mazo como cualquier carta. Un escenario inicial al azar (como las ubicaciones de otros juegos de cartas) sería otra variante.
- **Bloquea:** nada.
- **Decisión:** la zona de escenario empieza vacía y los escenarios están en el mazo como cualquier otra carta.
- **Estado:** resuelta (2026-12-02, por la persona responsable del proyecto, en sesión).

## OQ-026: Cómo se decide si el experimento se queda
- **Contexto / ref:** objetivo de v0.5 (desarrollado en v0.6, GAP-091).
- **Defecto propuesto:** se queda si se cumplen las tres condiciones:
  1. con escenarios, el informe de equilibrio sigue dentro de los rangos de OQ-013;
  2. en al menos el 60 % de las partidas se juega algún escenario;
  3. tras al menos 10 partidas entre amigos, la persona responsable y quien juegue con ella prefieren jugar con escenarios.

  Si se queda, se escribe en el PRD como capacidad normal y se quita el interruptor; si no, se apaga y se retira en una versión posterior.
- **Decisión:** el experimento se queda si se cumplen las tres condiciones: equilibrio dentro de los rangos de OQ-013 con escenarios, algún escenario jugado en al menos el 60 % de las partidas, y preferencia por jugar con escenarios tras al menos 10 partidas entre amigos.
- **Estado:** resuelta (2026-12-02, por la persona responsable del proyecto, en sesión).
- **Resultado (2026-12-17):** el experimento se queda. Con escenarios, quien empieza gana el 52,1 % y se juega algún escenario en el 72,8 % de las partidas; la persona responsable da por bueno que ElMillor quede en el 56,1 % y decide que los escenarios se quedan. CAP19 pasa a capacidad normal y el interruptor se retira (v0.6/20).

---

## OQ-027: Cómo se reorganiza el menú principal para el móvil
- **Contexto / ref:** CAP20. El menú de v0.1–v0.3 son 10 botones iguales en columna (946 px de alto en un móvil de 664), con «Mi perfil» y «Perfil» casi iguales.
- **Opciones:**
  - A) Inicio con «Jugar» protagonista y una barra inferior de 5 pestañas.
  - B) Una cuadrícula de iconos sin barra fija.
- **Decisión:** opción A. Pestañas: Inicio, Colección (con catálogo y mazos), Tienda, Amigos y Más (logros, perfil, cuenta, sonido, tutorial y cerrar sesión).
- **Estado:** resuelta (2026-12-02, por la persona responsable del proyecto, en sesión).

## OQ-028: Formato y recompensa del tutorial
- **Contexto / ref:** CAP22.
- **Opciones:**
  - A) Partida guiada.
  - B) Diapositivas.
  - C) Ayuda contextual en partidas normales.
- **Decisión:** opción A, una partida guiada con mazos y azar fijos, que se puede saltar y repetir. Completarla por primera vez da **un sobre Normal gratis** (como mucho uno por cuenta).
- **Estado:** resuelta (2026-12-02, por la persona responsable del proyecto, en sesión).

## OQ-029: Orden de v0.4 y del experimento de escenarios
- **Contexto / ref:** CAP19, CAP20–CAP22.
- **Decisión:** v0.4 es «móvil más claro» (CAP20–CAP22) y el experimento de escenarios (CAP19) pasa a v0.5, para que la prueba con amigos se haga con el juego pulido y con tutorial.
- **Estado:** resuelta (2026-12-02, por la persona responsable del proyecto, en sesión).

## OQ-030: ¿El sobre gratis del tutorial cuenta para los logros?
- **Contexto / ref:** CAP22-F01-AC04 y AC05, CAP14-F01-AC03. El sobre se abre con `PackOpener`, que emite `PackOpened` y desbloquea «Abrir tu primer sobre» (100 monedas).
- **Decisión:** sí. El logro es por abrir un sobre, no por la partida. CAP22-F01-AC05 se retira y lo sustituye CAP22-F01-AC07, que lo deja explícito.
- **Estado:** resuelta (2026-12-02, por la persona responsable del proyecto, en sesión).

## OQ-031: «Inicio» y «Menú principal»
- **Contexto / ref:** CAP20, GLOSSARY.md. El glosario prohibía «home» en «Menú principal» y lo usaba como identificador de «Inicio».
- **Decisión:** «Inicio» es el nombre en la interfaz desde v0.4. «Menú principal» sigue siendo el término de la spec para la misma pantalla, sin renombrar ACs antiguos. El identificador de las dos es `menu` (ruta `/menu`, `Menu.vue`).
- **Estado:** resuelta (2026-12-02, por la persona responsable del proyecto, en sesión).

## OQ-032: ¿Navegador sin interfaz en la CI para los ACs visuales de v0.4?
- **Contexto / ref:** GAP-004, CAP20-F01-AC01, CAP21-F01-AC03 y CAP22-F01-AC06.
- **Decisión:** no. Se siguen adjuntando capturas manuales a 360 y 390 px en cada PR, como establece GAP-004.
- **Estado:** resuelta (2026-12-02, por la persona responsable del proyecto, en sesión).


## OQ-033: Cifras de los sobres por expansión
- **Contexto / ref:** GAP-099, CAP05-F01, CAP05-F02, v0.6/68.
- **Pregunta:** con los sobres por expansión (cada sobre puede dar cartas de cualquier rareza y se centra en su expansión), ¿cuánto cuesta un sobre en monedas, con qué probabilidad sale cada rareza, cuántas de sus 5 cartas son de su expansión y de qué expansión son los sobres que se regalan o se ganan (victoria y misiones)?
- **Propuesta provisional para decidir:** 1000 monedas; común 70 %, rara 22 %, épica 7 %, legendaria 1 %; 4 de 5 cartas de su expansión y 1 de cualquiera; los sobres regalados y ganados son de la expansión más reciente con cartas.
- **Estado:** abierta. Decide la persona responsable.

# Plan v0.3: jugar con amigos

Borrador para revisión humana, del 2026-11-30. Sale del PRD (CAP17 y CAP18) y de ADR-0007 y ADR-0008 (propuestos). La definición vive en estos ficheros; el estado vive en el tracker.

v0.3 empieza **después de v0.2.1**. Las unidades que dependen de ella:
- **v0.3/06** necesita los `steps` del turno de la IA (v0.2.1/02);
- **v0.3/01** conviene hacerla con la semilla nueva (v0.2.1/01).

**Ninguna unidad despliega.** La sesión prepara la imagen, los manifiestos y la guía; la persona responsable aplica los cambios en su k3s y anota el resultado en el PR (`CLAUDE.md`, ADR-0007).

| Unidad | Resultado | Tier | Dominios | ACs | Depende de |
|---|---|---|---|---|---|
| [v0.3/01](01-tracer-despliegue.md) | Tracer: la imagen se publica sola y la web responde en el dominio a través del túnel | L | PLT | CAP17-F01-AC01, CAP17-F01-AC03 | v0.2.1/01 (i) |
| [v0.3/02](02-servicios-de-fondo-y-salud.md) | Websocket, colas, tareas programadas y migraciones funcionan en el clúster con reinicio automático | M | PLT | CAP17-F01-AC02, CAP17-F01-AC05, CAP17-F01-AC06 | 01 (s) |
| [v0.3/03](03-copias-de-seguridad.md) | Copia diaria de la base de datos con 14 días de retención y restauración probada | M | PLT | CAP17-F01-AC04 | 01 (s) |
| [v0.3/04](04-invitacion-en-tiempo-real.md) | Tracer de tiempo real: invitar a un amigo le llega al momento por websocket | L | CMB, SOC, PLT | CAP18-F01-AC01 | 02 (i) |
| [v0.3/05](05-aceptar-invitacion.md) | Aceptar la invitación pone a los dos amigos en la misma partida | L | CMB, SOC | CAP18-F01-AC02, CAP18-F01-AC03, CAP18-F01-AC04 | 04 (s), 06 (s) |
| [v0.3/06](06-motor-con-dos-humanos.md) | El motor admite dos jugadores humanos y cada uno solo puede actuar en su turno | L | CMB | CAP18-F02-AC01, CAP18-F02-AC03 | v0.2.1/02 (s) |
| [v0.3/07](07-jugada-del-rival-en-tiempo-real.md) | Cada jugador ve la jugada del rival al momento, paso a paso | L | CMB, PLT | CAP18-F02-AC02, CAP18-F02-AC07 | 05 (s) |
| [v0.3/08](08-tiempo-de-turno.md) | Cada turno dura 75 segundos con cuenta atrás y el servidor lo pasa al agotarse | M | CMB, PLT | CAP18-F02-AC04, CAP18-F02-AC05 | 07 (s) |
| [v0.3/09](09-desconexion-y-vuelta.md) | Si un jugador se desconecta, tiene 2 minutos para volver o pierde | M | CMB, PLT | CAP18-F02-AC06 | 07 (s) |
| [v0.3/10](10-resultado-y-revancha.md) | Al terminar, los dos ven el resultado, queda en su historial y pueden pedir revancha | M | CMB, SOC, PRG | CAP18-F03-AC01, CAP18-F03-AC02, CAP18-F03-AC03 | 07 (s) |

## Orden y paralelismo

```
Despliegue:   01 tracer despliegue ─┬─ 02 servicios de fondo y salud
                                    └─ 03 copias de seguridad
Tiempo real:  04 invitación en tiempo real ─┐
Motor:        06 motor con dos humanos ─────┴─ 05 aceptar invitación ─ 07 jugada del rival ─┬─ 08 tiempo de turno
                                                                                           ├─ 09 desconexión
                                                                                           └─ 10 resultado y revancha
```

Hay tres líneas que pueden arrancar a la vez: **despliegue** (01), **tiempo real** (04, que en desarrollo usa Reverb local) y **motor** (06). Para jugar entre amigos en casa hacen falta 01, 02, 04, 05, 06 y 07; las demás completan la experiencia.

## Revisión
- El revisor A revisa todas las unidades.
- El revisor B revisa además la 01 (acceso y secretos), la 04 (autorización de canales), la 05 (concurrencia), la 06 y la 07 (información oculta por canal).

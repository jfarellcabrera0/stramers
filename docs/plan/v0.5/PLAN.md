# Plan v0.5: experimento del escenario compartido

Borrador para revisión humana, del 2026-12-02. Sale de CAP19 en el PRD. Todo va detrás del interruptor `STRAMERS_ESCENARIOS` (OQ-023): apagado, el juego es exactamente v0.3. La definición vive en estos ficheros; el estado vive en el Project. Faltan los issues, que crea la persona responsable.

v0.5 empieza después de terminar v0.4 (móvil más claro), para que la prueba con amigos se haga con el juego pulido y el tutorial.

| Unidad | Resultado | Tier | Dominios | ACs | Depende de |
|---|---|---|---|---|---|
| [v0.5/01](01-tracer-escenario.md) | Tracer: con el interruptor encendido, Andorra se juega en el escenario compartido y se ve entre las dos mesas | L | CMB, CAT, PLT | CAP19-F01-AC01, CAP19-F01-AC02, CAP19-F01-AC03, CAP19-F01-AC04, CAP19-F01-AC06, CAP19-F03-AC01 | — |
| [v0.5/02](02-lugares-y-escenarios-nuevos.md) | La categoría pasa a «Lugar» y se añaden 4 escenarios con su efecto | M | CAT, CMB, TND, MAZ | CAP19-F01-AC05, CAP19-F02-AC01, CAP19-F02-AC02, CAP19-F02-AC03 | 01 (s) |
| [v0.5/03](03-ia-juega-escenarios.md) | La IA juega escenarios y decide cuándo echar el del rival | M | CMB | CAP19-F04-AC01 | 02 (s) |
| [v0.5/04](04-animacion-y-chat-del-escenario.md) | Echar un escenario se anima, suena y el chat reacciona | S | CMB, PLT | CAP19-F03-AC02 | 01 (s) |
| [v0.5/05](05-escenario-entre-amigos.md) | El escenario funciona igual en las partidas entre amigos | M | CMB | CAP19-F01-AC07 | 02 (s) |
| [v0.5/06](06-informe-con-y-sin-escenarios.md) | El informe de equilibrio compara la partida con y sin escenarios | S | CMB, CAT | CAP19-F04-AC02 | 03 (s) |

## Orden
```
01 tracer escenario (Andorra) ─┬─ 02 lugares y escenarios nuevos ─┬─ 03 IA juega escenarios ─ 06 informe con y sin
                               │                                  └─ 05 escenario entre amigos
                               └─ 04 animación y chat
```

## Cómo se decide si se queda (OQ-026)
1. El informe de v0.5/06 con escenarios sigue dentro de los rangos de equilibrio.
2. En al menos el 60 % de las partidas se juega algún escenario.
3. Tras al menos 10 partidas entre amigos en el despliegue de casa, se prefiere jugar con escenarios.

Si se cumple, un PR de documentación convierte CAP19 en una capacidad normal y quita el interruptor. Si no, se apaga y se retira en una versión posterior.

## Revisión
- El revisor A revisa todas las unidades.
- El revisor B revisa además la 01 (cambia el estado guardado de las partidas) y la 05 (lo que ve cada canal).

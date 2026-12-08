# Plan v0.4: móvil más claro

Borrador para revisión humana, del 2026-12-02. Sale de CAP20 a CAP22 y de OQ-027 a OQ-029. La definición vive en estos ficheros; el estado vive en el Project. Faltan los issues, que crea la persona responsable.

v0.4 empieza después de cerrar v0.3.1. El experimento de escenarios pasa a v0.5 (`docs/plan/v0.5`).

| Unidad | Resultado | Tier | Dominios | ACs | Depende de |
|---|---|---|---|---|---|
| [v0.4/01](01-tracer-cabecera-y-barra.md) | Tracer: todas las pantallas tienen cabecera común y barra inferior de 5 pestañas | M | PLT | CAP20-F02-AC01, CAP20-F03-AC01 | — |
| [v0.4/02](02-inicio.md) | Inicio: resumen del jugador y tarjeta «Jugar» en una sola pantalla | M | PLT, CMB, PRG | CAP20-F01-AC01, CAP20-F01-AC02 | 01 (s) |
| [v0.4/03](03-coleccion-y-mas.md) | «Colección» agrupa cartas, catálogo y mazos, y «Más» reúne el resto con nombres claros | S | PLT, COL, MAZ, IDN | CAP20-F02-AC02, CAP20-F02-AC03, CAP20-F03-AC02 | 01 (s) |
| [v0.4/04](04-legibilidad-y-toque.md) | Textos legibles, contraste suficiente y zonas de toque de 44 px en todas las pantallas | M | PLT | CAP21-F01-AC01, CAP21-F01-AC02, CAP21-F01-AC03 | 01 (s) |
| [v0.4/05](05-partida-mas-clara.md) | La partida tiene menos ruido: cabecera mínima, pistas cortas e iconos únicos | M | CMB, PLT | CAP21-F02-AC01, CAP21-F02-AC02, CAP21-F02-AC04 | 04 (s) |
| [v0.4/06](06-palabras-clave-explicadas.md) | Tocar una palabra clave en una carta explica qué significa | S | CAT, PLT | CAP21-F02-AC03 | 05 (i) |
| [v0.4/07](07-tracer-tutorial.md) | Tracer del tutorial: una partida guiada con mazos y azar fijos, sin recompensas ni historial | L | CMB, PLT | CAP22-F01-AC02, CAP22-F01-AC06, CAP22-F01-AC07 | 05 (i) |
| [v0.4/08](08-ofrecer-saltar-y-repetir.md) | El tutorial se ofrece al empezar, se puede saltar y se repite desde «Más» | S | PLT, IDN | CAP22-F01-AC01, CAP22-F01-AC03 | 07 (s), 02 (s) |
| [v0.4/09](09-sobre-del-tutorial.md) | Completar el tutorial por primera vez regala un sobre Normal | M | TND, COL, CMB | CAP22-F01-AC04 | 07 (s) |
| [v0.4/10](10-rediseno-de-cartas.md) | Las cartas tienen retrato propio, marco por rareza y menos ruido (diseño de Design) | M | CAT, PLT | sin AC de spec (GAP-086) | 04 (s) |
| [v0.4/11](11-reiniciar-cartas.md) | Reiniciar las cartas de un jugador por su nick, o de todos, con confirmación y simulacro | M | COL, MAZ, PLT | sin AC de spec (GAP-089) | — |

## Orden
```
Navegación:  01 cabecera y barra ─┬─ 02 Inicio ─────────────┐
                                  ├─ 03 Colección y Más     │
                                  └─ 04 legibilidad ─ 05 partida más clara ─ 06 palabras clave
Tutorial:    07 tracer tutorial ─┬─ 08 ofrecer, saltar y repetir ◄┘
                                 └─ 09 sobre del tutorial
```

Las líneas de **navegación** (01–06) y de **tutorial** (07–09) pueden ir en paralelo. Las dos tocan la pantalla de partida (05 y 07), así que conviene fusionar la 05 antes de cerrar la 07.

## Revisión
- El revisor A revisa todas las unidades.
- El revisor B revisa además la 07 (modo de partida nuevo, impuesto en el servidor) y la 09 (monedas y concurrencia).

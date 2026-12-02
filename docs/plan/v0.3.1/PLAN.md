# Plan v0.3.1: cierre de v0.3

Borrador para revisión humana, del 2026-12-01. Recoge las decisiones de la persona responsable sobre los huecos de v0.3 (GAP-034, GAP-052 y GAP-061). La definición vive en estos ficheros; el estado vive en el Project.

| Unidad | Resultado | Tier | Dominios | ACs | Depende de |
|---|---|---|---|---|---|
| [v0.3.1/01](01-rival-eliminado.md) | Si un amigo borra su cuenta, sus partidas siguen en tu historial como «Jugador eliminado» | L | CMB, SOC, IDN | CAP18-F03-AC04 | — |
| [v0.3.1/02](02-consulta-de-respaldo.md) | Si se pierde un aviso del rival, el navegador se pone al día solo en 10 segundos | M | CMB, PLT | CAP18-F02-AC08 | — |
| [v0.3.1/03](03-primer-turno-ia-animado.md) | Si empieza la IA, su primer turno también se ve paso a paso | M | CMB | CAP11-F01-AC16 | — |
| [v0.3.1/04](04-economia-de-repetidas.md) | Abrir sobres ya no da beneficio: las repetidas valen menos que lo que cuesta el sobre | M | TND, COL | CAP05-F02-AC08, CAP05-F02-AC09 | — |

Las cuatro unidades son independientes y pueden ir en paralelo. Ojo a `resources/js/Game/`, que tocan la 02 y la 03. La 04 la pidió QA (OQ-021) después de planificar las otras tres.

Además: [`PRIMER-DESPLIEGUE.md`](PRIMER-DESPLIEGUE.md) es la lista de comprobación de la persona responsable para el primer despliegue en casa. Cierra GAP-044 y GAP-045 y los ACs de CAP17 que solo se pueden confirmar en el clúster. **No es una unidad para agentes.**

## Revisión
- El revisor A revisa todas las unidades.
- El revisor B revisa además la 01 (borrado de cuentas y datos de otro jugador).

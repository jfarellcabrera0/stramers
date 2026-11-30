# Plan v0.2.1: cierre de v0.2

Borrador para revisión humana, del 2026-11-30. Recoge las decisiones de la persona responsable sobre los huecos de v0.2 (`docs/spec/SPEC-GAPS.md`). La definición vive en estos ficheros; el estado vive en el tracker.

Antes de empezar, hay que fusionar el PR jfarellcabrera0/stramers#52 (documentación técnica alineada con el código; GAP-016). La CI de `main` ya está en verde tras jfarellcabrera0/stramers#53.

| Unidad | Resultado | Tier | Dominios | ACs | Depende de |
|---|---|---|---|---|---|
| [v0.2.1/01](01-semilla-128-bits.md) | La semilla y el azar de la partida tienen 128 bits y no se pueden adivinar | L | CMB | CAP11-F01-AC14 | — |
| [v0.2.1/02](02-turno-ia-paso-a-paso.md) | El turno de la IA se ve acción a acción, como en v0.1 | M | CMB, PLT | CAP11-F01-AC15 | 01 (i) |
| [v0.2.1/03](03-nick-unico-sin-mayusculas.md) | La base de datos impide dos nicks que solo cambian en mayúsculas | M | IDN | — | — |
| [v0.2.1/04](04-test-estable-y-vuelta-epica.md) | El test del récord de TheGrefg deja de fallar a veces y el logro de remontar se llama «Vuelta épica» | S | PRG | — | 01 (i) |

## Orden
- Las unidades **01**, **03** y **04** pueden empezar a la vez.
- La **02** puede empezar en paralelo, pero se fusiona después de la 01, porque las partidas grabadas cambian con el generador nuevo.
- Las unidades **03** y **04** no tienen ACs propios: refuerzan CAP01-F01-AC02 (v0.1) y cierran GAP-012 y la estabilidad de un test.

## Revisión
- El revisor A revisa todas las unidades.
- El revisor B revisa además la 01 (información oculta) y la 03 (registro).

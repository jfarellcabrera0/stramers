# Plan v0.6: Noche de directo (game feel, sobres, menú y sonido) y escenarios

Borrador para revisión humana, del 2026-12-16. Sale del diseño «Stramers · Rediseño de cartas», página «Rediseño total» (Design, https://claude.ai/code/artifact/af5c2e0d-dd76-45ae-b950-8eb7d22655b4), que la persona responsable pidió preparar como issues. No hay capacidad en el PRD: las unidades usan criterios locales (GAP-090). La definición vive en estos ficheros; el estado vive en el Project. Los issues los crea la persona responsable (borradores en [ISSUES.md](ISSUES.md) y `scripts/crear-issues-v0.6.sh`).

La página «Cartas» del mismo diseño ya se aplicó en v0.4/10. Esta versión cubre la página «Rediseño total».

| Unidad | Resultado | Tier | Dominios | Depende de |
|---|---|---|---|---|
| [v0.6/01](01-tracer-cola-de-animaciones.md) | Tracer: el ataque se siente (tres tiempos, hit-stop, números de daño, muerte en píxeles) y se salta con un clic | L | CMB, PLT | — |
| [v0.6/02](02-jugable-y-zona-de-soltado.md) | Se ve qué carta se puede jugar, dónde soltarla y cuándo acabar el turno | S | CMB | 01 (s) |
| [v0.6/03](03-feedback-por-rareza-en-partida.md) | Jugar una carta responde más fuerte cuanto más rara es | S | CMB, CAT | 01 (s) |
| [v0.6/04](04-sobre-por-datos.md) | El sobre es un componente que se dibuja a partir de un archivo de datos | M | TND, PLT | — |
| [v0.6/05](05-apertura-de-sobre.md) | Abrir un sobre es un momento: se agita, se rompe y las cartas se giran con fuerza según su rareza | M | TND, PLT | 01 (s), 04 (s) |
| [v0.6/06](06-audio-sintetizado.md) | Stramers suena: efectos y música sintetizados en el navegador | M | PLT, CMB | 01 (i) |
| [v0.6/07](07-menu-principal.md) | Menú principal nuevo: JUGAR grande, sobres sin abrir a la vista y pestañas abajo en el móvil | M | PLT, TND | 04 (s), 05 (i) |
| [v0.6/08](08-partida-movil-pulgar.md) | La partida en el móvil se juega con una mano: tocar y tocar | M | CMB, PLT | 02 (s) |
| [v0.6/09](09-ajustes-de-comodidad.md) | Ajustes de comodidad: vibración, animaciones rápidas, reducir movimiento, sonido, mano izquierda y texto grande | M | PLT | 01 (s), 06 (s) |
| [v0.6/10](10-paleta-y-tipografia.md) | Paleta «Noche de directo» y tamaños mínimos de tipografía | S | PLT | — |
| [v0.6/17](17-sobres-regalados.md) | Sobres regalados que se guardan sin abrir y se abren cuando quiere el jugador | L | TND, COL | — |
| [v0.6/18](18-barra-de-4-pestanas.md) | La barra inferior pasa a 4 pestañas: Sobres, Colección, Mazos y Ajustes | M | PLT | 07, 09 |
| [v0.6/19](19-hueco-proximamente.md) | Una expansión anunciada se ve como «Próximamente» en el menú y al final del carrusel | S | TND, PLT | 04, 07 |
| [v0.6/20](20-escenarios-sin-interruptor.md) | Los escenarios se quedan: se retira el interruptor STRAMERS_ESCENARIOS | M | CMB, CAT, TND, PLT | 16 |
| [v0.6/21](21-vida-texto-blanco.md) | La vida de la carta vuelve a texto blanco sobre un rojo más oscuro | S | PLT | — |
| [v0.6/11](11-tracer-escenario.md) | Tracer: con el interruptor encendido, Andorra se juega en el escenario compartido y se ve entre las dos mesas | L | CMB, CAT, PLT | — |
| [v0.6/12](12-lugares-y-escenarios-nuevos.md) | La categoría pasa a «Lugar» y se añaden 4 escenarios con su efecto | M | CAT, CMB, TND, MAZ | 11 (s) |
| [v0.6/13](13-ia-juega-escenarios.md) | La IA juega escenarios y decide cuándo echar el del rival | M | CMB | 12 (s) |
| [v0.6/14](14-animacion-y-chat-del-escenario.md) | Echar un escenario se anima, suena y el chat reacciona | S | CMB, PLT | 11 (s) |
| [v0.6/15](15-escenario-entre-amigos.md) | El escenario funciona igual en las partidas entre amigos | M | CMB | 12 (s) |
| [v0.6/16](16-informe-con-y-sin-escenarios.md) | El informe de equilibrio compara la partida con y sin escenarios | S | CMB, CAT | 13 (s) |

## Orden
```
01 cola de animaciones ─┬─ 02 jugable y soltado ─ 08 partida móvil
                        ├─ 03 rareza en partida
                        ├─ 06 audio (i) ─ 09 ajustes de comodidad
                        └─ 05 apertura ─┐
04 sobre por datos ─────┴───────────────┴─ 07 menú principal
17 sobres regalados ──────────────────────┘
10 paleta y tipografía

Escenarios (antes v0.5, CAP19, detrás de STRAMERS_ESCENARIOS):
11 tracer escenario ─┬─ 12 lugares y escenarios ─┬─ 13 IA juega escenarios ─ 16 informe con y sin
                     │                           └─ 15 escenario entre amigos
                     └─ 14 animación y chat
```

## Escenarios: cómo se decide si se quedan (OQ-026)
1. El informe de v0.6/16 con escenarios sigue dentro de los rangos de equilibrio.
2. En al menos el 60 % de las partidas se juega algún escenario.
3. Tras al menos 10 partidas entre amigos en el despliegue de casa, se prefiere jugar con escenarios.

Si se cumple, un PR de documentación convierte CAP19 en una capacidad normal y quita el interruptor. Si no, se apaga y se retira en una versión posterior.

## Decisiones de la persona responsable (2026-12-16)
- **P1 · Paleta:** la violeta «Noche de directo» (opción A), también en el móvil. v0.6/10 deja de estar aparcada.
- **P2 · Expansiones:** habrá expansiones en el futuro; al salir una nueva se regalan 2 sobres. No hay unidad todavía: el regalo se planifica con la primera expansión.
- **Sobres sin abrir (2026-12-16):** existe un inventario de sobres sin abrir y solo se llenan con regalos; comprar sigue abriendo al momento. Lo crea v0.6/17 y lo usa v0.6/07. La barra inferior del móvil sigue con 5 pestañas mientras no se decidan las 4 del diseño (GAP-092).
- **Barra y «Próximamente» (2026-12-17):** se hacen la barra de 4 pestañas (v0.6/18) y el hueco «Próximamente» (v0.6/19). El reparto de pestañas es el defecto de GAP-094.
- **Cierre (2026-12-17):** los escenarios se quedan (OQ-026) y se quita el interruptor (v0.6/20). Los valores de los escenarios nuevos (GAP-093) y los retratos (GAP-086) son provisionales. ElMillor al 56,1 % se da por bueno. La vida vuelve a texto blanco sobre un rojo más oscuro (v0.6/21, GAP-087). El reinicio de cartas conserva lo de hoy (GAP-089). El kit inicial (OQ-003) se queda como está.
- **P3 · Música:** solo «C · lo-fi» y «D · sombría» (v0.6/06).
- **P4 · Versión:** se desarrolla v0.6 ya. Las unidades de v0.5 (escenarios, CAP19) pasan a v0.6 como v0.6/11 a v0.6/16; `docs/plan/v0.5` desaparece. La spec sigue llamando v0.5 a CAP19 hasta un PR de documentación (GAP-091).

## Revisión
- El revisor A revisa todas las unidades.
- El revisor B revisa además la 01 (contrato compartido), la 04 (formato de datos de expansión), la 11 (cambia el estado guardado de las partidas) y la 15 (lo que ve cada canal).

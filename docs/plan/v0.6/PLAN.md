# Plan v0.6: Noche de directo (game feel, sobres, menú y sonido)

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

## Orden
```
01 cola de animaciones ─┬─ 02 jugable y soltado ─ 08 partida móvil
                        ├─ 03 rareza en partida
                        ├─ 06 audio (i) ─ 09 ajustes de comodidad
                        └─ 05 apertura ─┐
04 sobre por datos ─────┴───────────────┴─ 07 menú principal
10 paleta y tipografía (aparcada, P1)
```

## Preguntas para la persona responsable (no se inventan respuestas)
- **P1 · Paleta:** ¿violeta «Noche de directo» (Dirección §02) o la estética clásica azul marino y turquesa de los artboards «Partida · estética clásica» y móviles? Bloquea v0.6/10.
- **P2 · Expansiones:** «Maratón nocturno», «Subs en llamas», «Glitch» y la 05 «Próximamente» traen cartas nuevas, sobres gratis y un sobre de bienvenida por entrar. Son decisiones de producto: no hay unidad hasta que se decidan. v0.6/04 deja el sobre listo solo con el set base.
- **P3 · Música:** ¿qué pistas de partida se quedan? v0.6/06 porta solo «A · épica».
- **P4 · Versión:** ¿va como v0.6 tras v0.5, o adelantas algo (por ejemplo 01–03) antes?

## Revisión
- El revisor A revisa todas las unidades.
- El revisor B revisa además la 01 (contrato compartido) y la 04 (formato de datos de expansión).

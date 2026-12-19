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
| [v0.6/22](22-barra-de-5-pestanas.md) | La barra vuelve a 5 pestañas: Inicio, Colección, Tienda, Amigos y Perfil, con Ajustes dentro de Perfil | M | PLT | — |
| [v0.6/23](23-escritorio-barra-lateral.md) | En escritorio, la navegación es una barra lateral con JUGAR, las 5 secciones, las monedas y Ajustes | M | PLT | 22 |
| [v0.6/24](24-sobre-como-el-diseno.md) | El sobre se dibuja como en el diseño: emblema de la expansión, medallón, grapado y pie | M | TND, PLT | — |
| [v0.6/25](25-inicio-como-el-diseno.md) | La pantalla de Inicio sigue el diseño: logo en neón, sobre destacado con foco y JUGAR «Partida rápida» | M | PLT | 22, 24 |
| [v0.6/26](26-cartas-con-fondo-vivo.md) | Las cartas fuera de la partida usan los fondos vivos del diseño en lugar del tono apagado | S | COL, PLT | — |
| [v0.6/27](27-partida-como-el-diseno.md) | La mesa de la partida sigue el diseño: retratos de canal, cartas compactas, bits en gemas y mano en abanico | L | CMB, PLT | — |
| [v0.6/28](28-apertura-movil.md) | La apertura del sobre en el móvil sigue la pantalla vertical del diseño | M | TND, PLT | 24 |
| [v0.6/29](29-ajustes-con-interruptores.md) | Los ajustes usan interruptores como en el diseño | S | PLT | 22 |
| [v0.6/30](30-coleccion-con-progreso-y-ficha.md) | Colección con progreso por expansión, filtros, siluetas y ficha de carta | L | COL, PLT | 22, 26 |
| [v0.6/31](31-mazos-y-constructor.md) | Mazos con icono y progreso, y un constructor con curva de coste | L | COL, PLT | 22 |
| [v0.6/32](32-resultado-de-partida.md) | Pantalla de resultado de partida: victoria o derrota con estadísticas y recompensas | M | CMB, PRG, PLT | — |
| [v0.6/33](33-perfil-tarjeta.md) | Perfil como tarjeta de jugador: estadísticas, cartas favoritas e insignias | M | PRG, COL, PLT | 22 |
| [v0.6/34](34-amigos-y-chat.md) | Amigos y chat como en el diseño: retar en un toque, respuestas rápidas y cartas compartidas | L | SOC, PLT | 22 |
| [v0.6/35](35-conectar-musica-y-sonidos.md) | Conectar la música y los sonidos que ya existen: música de partida, interfaz, sobres y resultado | M | PLT, CMB, TND | — |
| [v0.6/36](36-mesa-fiel-al-diseno.md) | La mesa de la partida se parece a la imagen y no se sale de la pantalla | M | CMB, PLT | — |
| [v0.6/37](37-inicio-fiel-al-diseno.md) | Inicio se parece a la imagen: lista de secciones con icono, sobre bajo el foco y JUGAR con subtítulo | M | PLT, TND | — |
| [v0.6/38](38-emblema-pixel-art.md) | El sobre se parece a la imagen: emblema en pixel art a color, bordes dentados y degradado con escaneo | M | TND, PLT | — |
| [v0.6/39](39-coleccion-fiel-al-diseno.md) | La colección se parece a la imagen: rejilla alineada con siluetas del tamaño de una carta | M | COL, PLT | 30 |
| [v0.6/40](40-mazos-fiel-al-diseno.md) | Mazos y constructor se parecen a la imagen | M | COL, PLT | 31 |
| [v0.6/41](41-resultado-fiel-al-diseno.md) | El resultado de la partida se parece a la imagen | S | CMB, PRG, PLT | 32 |
| [v0.6/42](42-navegacion-sin-restos.md) | Sin restos de la navegación antigua: botones «Volver al menú» y Sonido duplicado | S | PLT | — |
| [v0.6/43](43-copias-por-carta.md) | Se pueden tener y llevar en el mazo hasta 2 copias de cada carta (1 si es legendaria) | L | COL, TND, MAZ | — |
| [v0.6/44](44-sobre-ganado.md) | Ganar una partida da un sobre Normal sin abrir | S | PRG, TND, CMB | — |
| [v0.6/45](45-misiones.md) | Misiones diarias y semanales con RECOGER | L | PRG, COL | — |
| [v0.6/46](46-tienda-de-cosmeticos.md) | Tienda de cosméticos: reversos, marcos y avatares | L | TND, COL, PRG, SOC | — |
| [v0.6/47](47-amigos-por-codigo.md) | Añadir amigos por código, además de por nick | S | SOC, IDN | — |
| [v0.6/48](48-estado-en-linea.md) | La lista de amigos muestra quién está en línea y qué hace | M | SOC, PLT | 34 |
| [v0.6/49](49-inicio-rehecho.md) | Inicio rehecho desde cero con la composición del diseño, sin perder ninguna opción | L | PLT, TND, PRG | 50 (s), 52 (s) |
| [v0.6/50](50-fondo-cielo-nocturno.md) | Fondo de cielo nocturno con estrellas y ciudad en las pantallas del juego | S | PLT | — |
| [v0.6/51](51-tienda-fiel-al-diseno.md) | La tienda se parece a la imagen: pestañas, destacado con reloj y estados claros | M | TND, PLT | 52 (s) |
| [v0.6/52](52-sobres-por-expansion.md) | Cada expansión tiene su sobre: colores, patrón, partículas y animación propios, y carrusel | M | TND, PLT | — |
| [v0.6/53](53-partida-movil-fiel.md) | La partida en móvil se parece a la imagen: cartas en la mesa, retratos, gemas y FIN DE TURNO | L | CMB, PLT | — |
| [v0.6/54](54-misiones-maqueta.md) | Las misiones se ven bien en móvil: título en una línea, progreso y RECOGER sin solaparse | S | PRG, PLT | — |
| [v0.6/55](55-inicio-expansion-real.md) | Inicio anuncia solo expansiones que existen, con su panel, el foco y la fila de sobres | M | CAT, PLT | — |
| [v0.6/56](56-fondo-ciudad-detallada.md) | El fondo de ciudad tiene la profundidad de la maqueta: capas, siluetas y ventanas de colores | S | PLT | — |
| [v0.6/57](57-amigos-maqueta.md) | Amigos sigue la maqueta social: lista con estado, chat y ficha del amigo, en violeta y lima | M | SOC, PLT | — |
| [v0.6/58](58-restos-estilo-antiguo.md) | Quedan fuera los rojos y estilos de la versión anterior en Mensajes, Mazos, ficha de carta y avisos | S | PLT | — |
| [v0.6/59](59-colores-con-transparencia.md) | Las clases de color con transparencia (bg-panel/90 y similares) pintan su fondo | S | PLT | — |
| [v0.6/60](60-partida-suave.md) | La partida se mueve con suavidad: respuesta inmediata, cartas que se deslizan y números que cuentan | M | CMB, PLT | — |
| [v0.6/61](61-ia-mas-lenta.md) | La IA juega más despacio: pausas más largas, ataque anunciado y aviso de que está pensando | S | CMB, PLT | — |
| [v0.6/62](62-mesa-pc-a-pantalla.md) | La mesa de PC cabe en pantalla, la vista previa de carta flota encima y FIN DE TURNO va a la derecha | M | CMB, PLT | — |
| [v0.6/63](63-jugada-del-rival-visible.md) | Cada carta que juega el rival se muestra en grande antes de resolverse, con su texto y sus objetivos | M | CMB, PLT | — |
| [v0.6/64](64-toque-abre-carta-movil.md) | En el móvil, tocar una carta la abre en grande con JUGAR y CANCELAR | S | CMB, PLT | — |
| [v0.6/65](65-animaciones-fluidas.md) | Las animaciones de la partida son fluidas: sin pasos, con anticipación y a 60 fps | M | CMB, PLT | — |
| [v0.6/66](66-cartas-de-partida-nuevas.md) | Las cartas de la partida usan el diseño nuevo: retrato grande, nombre, efecto y daño y vida, sin fila de categoría | M | CMB, PLT | — |
| [v0.6/67](67-sin-chat-del-directo.md) | La partida no muestra el chat del directo: ni columna en escritorio ni cinta en el móvil | M | CMB, PLT | — |
| [v0.6/68](68-sobres-por-expansion-en-tienda.md) | La tienda vende un sobre por expansión, que puede dar cartas de cualquier rareza | L | TND, COL, CAT, PRG | 73 (i), OQ-033 |
| [v0.6/69](69-mesa-con-retratos-y-gemas.md) | La mesa sigue el diseño: retrato de cada canal, bits en gemas, pastilla de turno y cartas compactas en la mesa | L | CMB, PLT | 66 (i), 67 |
| [v0.6/70](70-navegacion-sin-rojo-y-titulos.md) | La navegación usa el color de acción y cada pantalla lleva su título grande; en escritorio no hay barra superior | S | PLT | — |
| [v0.6/71](71-perfil-como-pestana.md) | La pestaña Perfil abre la tarjeta de jugador, con EDITAR PERFIL y AJUSTES abajo | M | PRG, COL, PLT | — |
| [v0.6/72](72-amigos-con-chat-dentro.md) | Amigos lleva el chat dentro: conversación en burbujas, respuestas rápidas en chips y ficha del amigo con su perfil | L | SOC, PLT | — |
| [v0.6/73](73-tienda-destacado-y-articulos.md) | La tienda muestra el destacado con su precio, la rejilla de artículos con sus cuatro estados y «Tu equipo» | M | TND, PLT | — |
| [v0.6/74](74-coleccion-filtros-y-ficha.md) | Colección con CARTAS y MAZOS, filtros desplegables en una fila, progreso fino por expansión y ficha siempre llena | M | COL, PLT | — |
| [v0.6/75](75-mazos-lista-y-constructor.md) | Mazos en filas con icono y récord, y constructor de escritorio con la colección a la izquierda y el mazo a la derecha | M | COL, PLT | 74 (i) |
| [v0.6/76](76-misiones-con-pestanas.md) | Misiones con pestañas DIARIAS y SEMANAL, cuenta atrás y sus tres estados | S | PRG, PLT | — |
| [v0.6/77](77-inicio-movil-sin-solapes.md) | En Inicio nada queda tapado por JUGAR en el móvil y la columna de escritorio cabe en pantalla | S | PLT, TND | 71 (i) |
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
- **Rediseño, segunda pasada (2026-12-17):** el diseño creció a 26 pantallas. Se vuelve a 5 pestañas (v0.6/22, deshace el reparto de v0.6/18) y se añaden 23 a 34 para que el aspecto siga el diseño. Lo que depende de decisiones queda en GAP-095.
- **P3 · Música:** solo «C · lo-fi» y «D · sombría» (v0.6/06).
- **P4 · Versión:** se desarrolla v0.6 ya. Las unidades de v0.5 (escenarios, CAP19) pasan a v0.6 como v0.6/11 a v0.6/16; `docs/plan/v0.5` desaparece. La spec sigue llamando v0.5 a CAP19 hasta un PR de documentación (GAP-091).

## Revisión
- El revisor A revisa todas las unidades.
- El revisor B revisa además la 01 (contrato compartido), la 04 (formato de datos de expansión), la 11 (cambia el estado guardado de las partidas) y la 15 (lo que ve cada canal).
- **Fidelidad al diseño (2026-12-17):** las artboards se exportan a `docs/design/rediseno/` porque los agentes no pueden abrir el lienzo; cada unidad cita sus imágenes y el PR adjunta capturas junto a ellas. Se añaden 36 a 42 para ajustar las pantallas a las imágenes. Paleta: violeta mientras GAP-096 siga abierto.
- **Revisión del front-end (2026-12-18):** Inicio no se parece al diseño; se rehace su apartado visual desde cero conservando todas las opciones (49), con fondo de cielo nocturno común (50), sobres por expansión (52), tienda (51), partida móvil (53) y maqueta de misiones (54).
- **Revisión en producción (2026-12-18):** Glitch se anunciaba en Inicio sin tener cartas, el fondo y Amigos no siguen la maqueta y quedan rojos de la versión anterior: se añaden 55 a 58.
- **Revisión frente al diseño (2026-12-19):** se compararon capturas de `main` (61daada) a 390 y 1280 px con las 26 imágenes. La persona responsable decidió quitar el chat del directo de la partida (GAP-098), pasar las cartas de la partida al diseño nuevo (GAP-097) y que la Tienda venda un sobre por expansión, que puede dar cualquier rareza, en lugar de Normal, Súper y Mega (GAP-099; cifras en OQ-033). Se añaden 66 a 77; la 68 no empieza hasta cerrar OQ-033.
- **Decisiones de GAP-095 y GAP-096 (2026-12-17):** entran en v0.6 sobre ganado, misiones, cosméticos, copias, código de amigo y estado en línea (43 a 48), con las cifras de ejemplo del diseño como provisionales; la clasificatoria pasa a `LATER.md`; manda la paleta violeta.

# Preparación: v0.2 (CAP11 a CAP16), 2026-11-29

## Veredicto: listo con reservas
- Se pueden planificar y empezar ya las unidades 07, 11 y 15, que no dependen de ninguna decisión pendiente.
- La línea de partidas validadas (01 y todo lo que cuelga de ella) necesita que se acepte **ADR-0005 / OT-006**.
- Los valores de recompensas, experiencia, logros y visibilidad del perfil dependen de OQ abiertas. Todas tienen un defecto seguro configurable, que se anotaría como GAP.

## ACs en alcance

| Ref | ¿Verificable? |
|---|---|
| CAP11-F01-AC01…AC06 | Sí. AC02, AC03 y AC06 con Node real en la CI (partidas grabadas como fixtures). |
| CAP11-F02-AC01…AC03 | Sí. Los valores se leen de la configuración (OQ-011). |
| CAP12-F01-AC01, AC02, AC04 | Sí. AC02 con partidas grabadas de v0.1. |
| CAP12-F01-AC03 | Sí, con una simulación de semilla fija (Vitest). |
| CAP12-F02-AC01 | Sí |
| CAP12-F02-AC02 | Sí, pero puede tardar en la CI (4000 partidas). La unidad 08 prevé un job aparte. |
| CAP13-F01-AC01…AC04 | Sí. Los valores salen de la configuración (OQ-014). |
| CAP14-F01-AC01…AC04 | Sí. La lista concreta de logros está en OQ-015. |
| CAP15-F01-AC01, AC03 | Sí |
| CAP15-F01-AC02 | Sí. La regla de visibilidad está en OQ-016. |
| CAP16-F01-AC01, AC03 | Sí |
| CAP16-F01-AC02 | Sí, con la prueba manual de Playwright (GAP-004) |

## Falta una decisión
- **ADR-0005 / OT-006:** validar repitiendo la partida en Node. Afecta a las unidades 01 a 04, 09, 10, 13 y 14.
- **OT-007:** límites de la repetición. Afecta a la 02.
- **OQ-011:** recompensa por victoria y tope diario. Afecta a la 04.
- **OQ-012:** qué cambia en cada dificultad. Afecta a la 06.
- **OQ-013:** rangos de equilibrio, o no tocar cartas. Afecta a la 08.
- **OQ-014:** experiencia, niveles y recompensa por nivel. Afecta a la 09 y la 10.
- **OQ-015:** lista de logros. Afecta a la 11, la 12 y la 13.
- **OQ-016:** visibilidad del perfil. Afecta a la 14.

## Definido pero pendiente de entrega
- **Node en el servidor de producción.** Ya hace falta para compilar; no hay servidor desplegado todavía (OQ-008: solo uso privado).
- **Partidas grabadas como fixtures.** Las genera la unidad 01 jugando con semilla fija.

## Contradicciones o puntos a vigilar
- **CAP08-F02-AC01** (v0.1) dice que «una partida terminada» se registra y cuenta en V/D. Con CAP11-F01-AC03 y AC05, solo cuentan las `valid`. No hay contradicción si se entiende «terminada» como «validada», pero la unidad 01 lo deja explícito en su test (`test_menu_cuenta_solo_partidas_validas`).
- **El botón «Otra partida»** de v0.1 crea la semilla en el navegador. En v0.2 tiene que pedir una partida al servidor (unidad 01).
- **POST /partidas de v0.1** se sustituye por el cierre de la unidad 01; sus tests se reemplazan, no se borran sin más.

## Términos fuera del glosario
Ninguno: los términos de v0.2 se añadieron al `GLOSSARY.md` (partida válida, repetición, dificultad, recompensa, experiencia, nivel, logro, perfil público e informe de equilibrio).

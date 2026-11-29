# Preparación: v0.2 (CAP11 a CAP16), 2026-11-29

## Veredicto: listo
Actualizado el 2026-11-29: la persona responsable resolvió en sesión todas las preguntas de v0.2 (OQ-011 a OQ-016, OT-006 a OT-008) y aceptó ADR-0006. Se puede empezar cualquier unidad cuyas dependencias estén cumplidas: 01, 07, 11 y 15 ya pueden arrancar.

## ACs en alcance

| Ref | ¿Verificable? |
|---|---|
| CAP11-F01-AC01, AC05, AC07…AC13 | Sí, con Node real en la CI y semillas fijas. AC07 comprueba las claves exactas de las props y de las respuestas. AC02, AC03, AC04 y AC06 están retirados (ADR-0006). |
| CAP11-F02-AC01…AC03 | Sí. Los valores se leen de la configuración (OQ-011). |
| CAP12-F01-AC01, AC02, AC04 | Sí. AC02 con partidas grabadas de v0.1. |
| CAP12-F01-AC03 | Sí, con una simulación de semilla fija (Vitest). |
| CAP12-F02-AC01 | Sí |
| CAP12-F02-AC02 | Sí, pero puede tardar en la CI (4000 partidas). La unidad 08 prevé un job aparte. |
| CAP13-F01-AC01…AC04 | Sí. Los valores salen de la configuración (OQ-014). |
| CAP14-F01-AC01…AC03, AC05 | Sí. La lista concreta de logros está en OQ-015. AC04 está retirado (lo sustituye AC05). |
| CAP15-F01-AC01, AC03 | Sí |
| CAP15-F01-AC02 | Sí. La regla de visibilidad está en OQ-016. |
| CAP16-F01-AC01, AC03 | Sí |
| CAP16-F01-AC02 | Sí, con la prueba manual de Playwright (GAP-004) |

## Falta una decisión
Ninguna. Decisiones tomadas, con su detalle en `docs/spec/OPEN-QUESTIONS.md`:
- **ADR-0006 / OT-006 / OT-008:** el servidor dirige la partida por HTTP, con Node lanzado en cada petición.
- **OT-007:** 3 s por acción, 4 KB, 120 acciones por minuto y una partida en curso por jugador.
- **OQ-011:** 50/100/200 monedas por victoria y 5 victorias recompensadas al día.
- **OQ-012:** solo cambian las decisiones de la IA.
- **OQ-013:** rangos de 50–56 % y 44–56 %, con aprobación carta a carta.
- **OQ-014:** 30/15/10 XP por resultado, multiplicados por la dificultad; 100·N XP por nivel hasta el 50; 200 monedas por nivel.
- **OQ-015:** 12 logros, con recompensas de 100, 250 y 500 monedas.
- **OQ-016:** el perfil lo ve cualquier jugador con sesión.

Lo que sigue necesitando a un humano durante la implementación: la aprobación carta a carta del PR de v0.2/08 y la revisión de los tramos de logros del PR de v0.2/11.

## Definido pero pendiente de entrega
- **Node en el servidor de producción.** Ya hace falta para compilar; no hay servidor desplegado todavía (OQ-008: solo uso privado).
- **Partidas de prueba con semilla fija.** Las prepara la unidad 01.
- **Medir el tiempo por acción** con Node lanzado en cada petición (OT-008). Lo mide la unidad 01.

## Contradicciones o puntos a vigilar
- **CAP08-F02-AC01** (v0.1) dice que «una partida terminada» se registra y cuenta en V/D. Con CAP11-F01-AC12 y AC05, solo cuentan las que el servidor lleva hasta el final (`finished`). No hay contradicción si se entiende «terminada» como «terminada en el servidor»; la unidad 02 lo fija en `test_CAP11_F01_AC12_…`.
- **El botón «Otra partida»** de v0.1 crea la semilla en el navegador. En v0.2 llama a `POST /partidas` (unidad 01).
- **`POST /partidas` de v0.1** (el navegador envía el resultado) se sustituye por el flujo de ADR-0006. Sus tests se reemplazan, no se borran sin más.
- **Entre la unidad 01 y la 02 no se pueden jugar cartas.** Por eso esas dos unidades deberían fusionarse seguidas, o la 01 quedarse en su rama hasta que la 02 esté lista.

## Términos fuera del glosario
Ninguno: los términos de v0.2 se añadieron al `GLOSSARY.md` (partida válida, estado visible, acción, dificultad, recompensa, experiencia, nivel, logro, perfil público e informe de equilibrio).

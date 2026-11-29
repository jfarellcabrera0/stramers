# Preparación: v0.1 (CAP01 a CAP10), 2026-11-29

## Veredicto: listo con reservas
Se puede planificar y empezar por las unidades 00 a 07, 12 a 15 y 19 a 24. Hay algunas reservas:
- Las unidades 08, 09, 10 y 11 dependen de OQ abiertas. Tienen un defecto seguro y anotado como GAP, pero los valores (kit, precios y saldo) los tiene que decidir un humano.
- Las unidades 16, 17 y 18 no deben empezar hasta que se acepte ADR-0002 (motor en el cliente).
- Los ADR 0001 a 0004 están **propuestos**, no aceptados.

## ACs en alcance

| Ref | ¿Verificable? |
|---|---|
| CAP01-F01-AC01…AC04 | Sí (tests Feature de Fortify y Jetstream) |
| CAP01-F02-AC01, AC02 | Sí |
| CAP01-F03-AC01…AC03 | Sí. AC03 se verifica enviando `is_admin` en el registro y en el perfil. |
| CAP02-F01-AC01…AC04 | Sí. AC01 compara con valores concretos del prototipo. |
| CAP02-F02-AC01…AC04 | Sí |
| CAP02-F02-AC05 | Sí, con un navegador sin interfaz a 390 px (Playwright ya está en el entorno de agentes) |
| CAP03-F01-AC01…AC04, CAP03-F02-AC01…AC04 | Sí |
| CAP04-F01-AC01, AC02 | Sí |
| CAP04-F01-AC03 | Sí, como propiedad (el kit permite un mazo válido), aunque no se sepa el contenido (OQ-003) |
| CAP04-F02-AC01…AC03 | Sí |
| CAP05-F01-AC01, AC02 | Sí. Los valores de precio dependen de OQ-002; el test los lee de la configuración. |
| CAP05-F02-AC01…AC04, AC06, AC07 | Sí |
| CAP05-F02-AC05 | Sí, con reservas: SQLite serializa toda la escritura, así que el test comprueba el resultado y no el bloqueo de fila (ADR-0004) |
| CAP06-F01…F03 (9 ACs) | Sí |
| CAP07-F01-AC01, AC02 | Sí |
| CAP07-F01-AC03 | Sí, con un navegador sin interfaz. No hay herramienta en la CI hasta que una unidad la añada; el defecto es una prueba manual documentada y un GAP. |
| CAP08-F01-AC01…AC06 | Sí. AC04 se prueba con Vitest (OT-003). |
| CAP08-F01-AC07 | Sí, con Playwright como en el prototipo |
| CAP08-F02-AC01, AC02 | Sí |
| CAP09-F01-AC01…AC04, CAP09-F02-AC01, AC02 | Sí |
| CAP10-F01-AC01…AC04, CAP10-F02-AC01…AC03 | Sí. AC04 usa temporizadores simulados y queda pendiente de integración en el navegador. |

## Falta una decisión (bloquea planificar o fijar valores)
- **OQ-002:** precio de los sobres y saldo inicial. Afecta a las unidades 09 y 10.
- **OQ-003:** contenido del kit inicial. Afecta a la unidad 08 (y a la 13 si se elige C).
- **OQ-004:** probabilidades de los sobres. Afecta a la unidad 11.
- **OT-001 / ADR-0002:** motor de combate en el cliente. Afecta a las unidades 16, 17 y 18.
- **ADR-0001:** confirmar V3 como base. Afecta a todas.

Preguntas nuevas propuestas (sin numerar; las numera un humano si las acepta):
- ¿Hay un límite de mazos por jugador? El defecto es que no.
- ¿Se puede borrar la cuenta si tiene monedas o cartas? El defecto es que sí, con borrado en cascada (Jetstream ya lo permite, OQ-009).

## Definido pero pendiente de entrega (no bloquea planificar)
- La CI no existe todavía; la crea v0.1/00.
- Los comandos del perfil no se han verificado en esta sesión (no se pudo descargar dependencias); los verifica v0.1/00.
- No hay imágenes de cartas: se usan los sprites del prototipo.
- OQ-008 (nombres de personas reales) bloquea solo la publicación, no el desarrollo.

## Contradicciones o duplicados en la spec
- **CAP03-F02-AC02** exige que el slug sea único al editar, pero ADR-0003 lo hace inmutable. No hay contradicción real (se cumple siempre); v0.1/07 lo explica.
- **CAP04-F02-AC01** pide el saldo en el menú y en la tienda. Se reparte entre v0.1/09 (menú) y v0.1/10 (tienda); está asignado a la 09 y la 10 lo usa.
- **CAP06-F02-AC03** (quedarse sin mazo seleccionado al borrar) depende de una columna que crea v0.1/15. Por eso la 14 tiene una dependencia `integration` y la 15 cierra la comprobación.

## Términos fuera del glosario
Ninguno en el PRD. «Kit inicial» se añadió al glosario.

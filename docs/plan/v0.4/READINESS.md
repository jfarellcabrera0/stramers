# Preparación: v0.4 «móvil más claro» (CAP20, CAP21 y CAP22), 2026-12-02

## Veredicto: listo
Actualizado el 2026-12-02, tras la fase 2. La persona responsable resolvió las dos reservas y la herramienta de pruebas visuales:
- **OQ-030:** el sobre gratis del tutorial sí cuenta para los logros de sobres. CAP22-F01-AC05 se retira y lo sustituye CAP22-F01-AC07.
- **OQ-031:** «Inicio» es el nombre en la interfaz del menú principal, con el identificador `menu`. El glosario está corregido.
- **OQ-032:** sin navegador en la CI. Los ACs visuales se comprueban con capturas manuales a 360 y 390 px en cada PR.

El plan (`PLAN.md` y 9 unidades) se ha revisado contra estas decisiones. Lo que sigue en este informe es la versión inicial de la fase 1, para dejar constancia.

## ACs en alcance

| Ref | ¿Verificable? |
|---|---|
| CAP20-F01-AC01 | Sí en parte. El contenido (resumen y tarjeta «Jugar») se comprueba con tests de componente; «cabe sin desplazarse en 390×664» necesita navegador (Playwright o prueba manual, GAP-004). |
| CAP20-F01-AC02 | Sí (props de Inicio y de «Mi perfil»; «Continuar partida» con test de componente). |
| CAP20-F02-AC01 | Sí en parte. El layout por página y la pestaña activa se prueban automáticamente. «Mide al menos 44 px» y «respeta la zona segura» necesitan navegador; la zona segura solo se ve en un dispositivo real o con un emulador que la simule. |
| CAP20-F02-AC02, AC03 | Sí (tests de componente). |
| CAP20-F03-AC01 | Sí (tests de componente). |
| CAP20-F03-AC02 | Sí (búsqueda de rótulos en las páginas y test de componente). |
| CAP21-F01-AC01 | Sí para el contraste: se calcula sobre los pares de tokens. El tamaño mínimo de 16 px se ve en los estilos, pero confirmarlo en cada pantalla necesita navegador. En los iconos, 4,5:1 es más estricto que la norma habitual (3:1 para elementos no textuales); se puede cumplir, pero conviene saberlo. |
| CAP21-F01-AC02 | Sí en parte: componentes compartidos con test; cualquier otro elemento tocable, con navegador. |
| CAP21-F01-AC03 | Solo con navegador a 360 y 390 px (GAP-004). |
| CAP21-F02-AC01, AC02, AC04 | Sí (tests de componente; las 8 palabras como máximo, sobre los textos de las pistas). |
| CAP21-F02-AC03 | Sí: la lista de palabras clave está cerrada en el AC. |
| CAP22-F01-AC01, AC03 | Sí (Feature y componente). |
| CAP22-F01-AC02 | Sí, con Node real (servidor que impone el paso, semilla y mazos fijos). |
| CAP22-F01-AC04 | Sí (Feature, con la concurrencia de dos fines). |
| CAP22-F01-AC05 | Sí, con una reserva sobre los logros (ver abajo). |
| CAP22-F01-AC06 | Solo con navegador a 390 px (GAP-004). |

## Falta una decisión (bloquea cortar dos unidades)
Preguntas nuevas propuestas, sin numerar (las numera el humano):
- **¿El sobre gratis del tutorial desbloquea el logro «Abrir tu primer sobre»?** CAP22-F01-AC05 dice que la partida de tutorial no da logros, pero el sobre de CAP22-F01-AC04 se abre con `PackOpener`, que emite `PackOpened`, y eso desbloquea ese logro (CAP14-F01-AC03) con 100 monedas.
  - Defecto propuesto: **sí lo desbloquea**. El logro es por abrir un sobre, no por la partida, y enseña los logros desde el principio.
  - Afecta a la unidad que entregue el sobre del tutorial.
- **¿«Inicio» sustituye al término «Menú principal»?** El glosario tiene los dos. «Menú principal» prohíbe «home», mientras que «Inicio» usa `home` en el código, y 23 ACs del PRD hablan de «menú principal».
  - Defecto propuesto: «Inicio» es el nombre nuevo en la interfaz y «Menú principal» queda en el glosario como término de la spec para la misma pantalla, sin renombrar ACs antiguos.
  - Hay que corregir las columnas de código y de sinónimos para que no se contradigan: `menu` sigue siendo el identificador de la ruta `/menu` y se quita «home» de los prohibidos de «Menú principal».
  - Afecta a todas las unidades de navegación (terminología y nombres de componentes).

## Definido pero pendiente de entrega (no bloquea planificar)
- **Juego de iconos pixelados** (CAP21-F02-AC04, `docs/design/estilo.md`): está definida la lista, pero no hay dibujos. Lo puede hacer la unidad que lo necesite o una persona.
- **Navegador en la CI** (GAP-004): sin él, CAP20-F01-AC01, CAP21-F01-AC03 y CAP22-F01-AC06 se comprueban a mano con capturas en cada PR. Añadir Playwright a la CI es opcional y una unidad lo puede asumir.
- **Issues de v0.4 en el Project:** los crea la persona responsable.
- **v0.3.1:** GAP-066 (vista previa del primer turno de la IA) sigue pendiente de confirmar. No bloquea v0.4, pero el tutorial reutiliza la partida contra la IA. Si su semilla fija hace que empiece la IA, el primer paso del tutorial depende de ese comportamiento. Conviene elegir una semilla en la que empiece el jugador.

## Contradicciones o duplicados en la spec
- **Glosario:** «Inicio» frente a «Menú principal» (ver arriba).
- **CAP22-F01-AC05 frente a CAP14-F01-AC03:** los logros del sobre gratis (ver arriba).
- **CAP20 frente a CAP07-F01:** CAP20 dice que los ACs de CAP07 siguen cumpliéndose.
  - CAP07-F01-AC01 («llega al menú principal… que muestra su nick y los accesos a las funciones disponibles») y AC02 se cumplen con Inicio y la barra inferior.
  - CAP07-F01-AC03 («botones de al menos 44 px») coincide con CAP21-F01-AC02.
  - No hay contradicción.
- **CAP21-F01-AC01:** exige 4,5:1 también a los iconos, que es más que la norma habitual. No es una contradicción, pero sí una exigencia alta para el juego de iconos.

## Términos fuera del glosario
- «Zona segura» (CAP20-F02-AC01) y «palabra clave» (CAP21-F02-AC03) no están en el glosario. Son términos técnicos o de interfaz, sin sinónimos que prohibir; se pueden añadir si se quiere.
- «Pestaña» y «cabecera» se usan como términos de interfaz genéricos, sin entrada propia.

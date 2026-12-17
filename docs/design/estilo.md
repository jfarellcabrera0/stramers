# Estilo visual

La referencia es el prototipo (`prototipo/index.html`, v0.10): un estilo retro de píxel, con colores planos, bordes duros y sombras en escalón. Todas las pantallas de v0.1 (menú, catálogo, tienda, mazos y amigos) usan el mismo lenguaje visual que la partida.

## Fundamentos
- **Fuentes:** «Press Start 2P» para títulos, botones y números, y «VT323» para el texto (Google Fonts).
- **Colores:** tokens de `resources/css/app.css`: `--ink`, `--panel`, `--panel-2`, `--line`, `--text`, `--muted`, `--live`, `--ok`, `--coin`, `--shadow`.
  - **Paleta «Noche de directo» (v0.6/10, GAP-090):** violeta profundo para suelo (`--ink`), panel, elevado (`--panel-2`), línea, texto y texto suave (`--muted`); acción lima `--action` (`#9BFF5B`, con texto `--ink`) y neón magenta `--neon` (`#FF4FD8`). Se usa en todas las pantallas, también en el móvil (decisión P1). Los colores semánticos de carta no cambian.
  - Colores por categoría: `--c-streamer`, `--c-youtuber`, `--c-meme` y `--c-lugar` (lugar).
  - Rombo y marco de rareza: tokens `--r-comun` (`#7a82a6`), `--r-rara` (`#4a9be8`), `--r-epica` (`#b56cff`) y `--r-legendaria` (`#ffa62b`). Ver «Cartas».
- **Formas:** radio de borde 0, bordes de 3 px y sombras `3px 3px 0 var(--shadow)`. Los botones se hunden 2 px al pulsarse.
- **Imágenes:** `image-rendering: pixelated`. Cada carta del catálogo lleva su retrato de píxel (ver «Cartas»). Si no tiene retrato, se usa `image_url` y, si tampoco hay, el sprite que el prototipo genera por slug (`sprite(id, cat)`), portado a un componente compartido.
- **Movimiento:** animaciones en pasos (`steps()`). Con `prefers-reduced-motion` se desactivan.
- **Tema:** un único tema oscuro, elegido a propósito; no hay tema claro.

## Componentes compartidos previstos
- **`Card`:** la carta completa, como en la mano y el catálogo del prototipo.
- **`CardMini`:** la carta de la mesa, con nombre, daño y vida.
- **`CardSheet`:** la carta en grande en una hoja inferior en el móvil, con botones de acción.
- **`PixelButton`**, **`Chip`** y **`Panel`.**

## Cartas
El rediseño de v0.4/10 (GAP-086) vale para `Card.vue` y para la carta de la mesa (`UnitCard.vue`). La carta de la partida (`MatchCard.vue`) queda con el diseño anterior (GAP-088).
- **Retrato:** dibujo de píxel de 24×24 por slug en `resources/js/Components/Card/portraits.js` (paleta propia y 24 filas por carta). Se pinta como SVG con `shape-rendering="crispEdges"`, con sombra proyectada y un foco radial del color de la categoría (`--g-<streamer|youtuber|meme|lugar>-1..3`). Ocupa más de la mitad de la carta. Los rasgos de las caricaturas de creadores son provisionales.
- **Contenido:** coste en bits sobre el retrato (turquesa, biselado), nombre con el rombo de rareza, texto del efecto y, si es creador o lugar, daño y vida con biselado. No hay fila de categoría, ni sellos DIRECTO o VÍDEO, ni emblema pequeño.
- **Marco por rareza:** común y rara, borde liso; épica, doble filo y remaches; legendaria, filo dorado, remaches y brillo.
- **Invocación:** borde discontinuo y sello INVOCACIÓN.
- **Texto:** color `--card-effect` (no `--muted`) y palabras clave resaltadas en `--card-key` («Al entrar:», «Inmune»…). Texto de daño y vida en `--card-ink` sobre `--card-atk` y `--card-hp` (GAP-087).
- **Tokens:** los de la carta (`--card-*`, `--r-*`, `--g-*`) están en el bloque `:root` de `resources/css/app.css`; el contraste de 4,5:1 de sus pares se comprueba en `resources/css/__tests__/contrast.test.js`.
- **Respaldo:** precedencia `image_url`, luego retrato y, si no hay ninguno, el sprite.
- **Nombre:** hasta dos líneas a 18 px (20 px en `large`), con ruptura de palabras largas.

## Móvil
- Diseño pensado primero para pantallas de 600 px o menos.
- Sin desplazamiento horizontal de la página y con un margen lateral de 10 a 16 px.
- Botones de al menos 44 px de alto.
- `touch-action: manipulation`.
- Las cartas no se pueden seleccionar ni arrastrar como imagen.
- Las reglas de la partida en el móvil están en CAP08-F01-AC07 y se implementan como en el prototipo v0.10.

## Textos
- Interfaz en español, con los términos del `GLOSSARY.md`.
- Los textos fijos de los ACs (por ejemplo, «Te faltan X monedas» o «Elige un mazo») se usan literalmente.

## v0.4: móvil más claro
Concreta CAP20 a CAP22. Mantiene el estilo retro; lo que cambia es el orden, los tamaños y la consistencia.

### Navegación
- **Cabecera fija:** el título a la izquierda («Press Start 2P», 12 px); a la derecha, el saldo de monedas (icono + número) y la campana con globo. Las pantallas de segundo nivel tienen «‹ Atrás» a la izquierda del título.
- **Barra inferior fija:** 5 pestañas con icono pixelado de 24 px y rótulo de 14 px: Inicio, Colección, Tienda, Amigos y Perfil (v0.6/22). La pestaña activa lleva fondo `--panel-2` y una línea superior de 3 px. Cada pestaña mide al menos 78×64 px, más la zona segura. En escritorio (1024 px o más), barra lateral con JUGAR, las 5 secciones, el saldo y Ajustes (v0.6/23).
- **Inicio:**
  - resumen en una sola tarjeta: avatar pixelado del nick, nick, «Nv. N» con barra de 10 segmentos, monedas y mazo seleccionado;
  - tarjeta «Jugar» grande: selector de dificultad en tres segmentos, botón rojo «Jugar» de 56 px y enlace «Jugar contra un amigo».

### Tamaños y contraste
- VT323 a un mínimo de 18 px (20 px en las cartas del móvil); Press Start 2P a un mínimo de 10 px, con interlineado 1,4 y en mayúsculas solo en títulos y botones (v0.6/10). Lo comprueba `resources/css/__tests__/palette.test.js`.
- Zona de toque mínima de 44×44 px (CAP21-F01-AC02). Los chips que se pueden tocar crecen con relleno, no con fuente más grande.
- Contraste mínimo de 4,5:1. `--muted` sobre `--panel` debe comprobarse y oscurecer el fondo si no llega.

### Iconos
Juego único de iconos pixelados (SVG de 16×16 escalados ×1,5 o ×2): bits (moneda cuadrada turquesa), viewers (persona), daño (espada), vida (corazón), monedas (moneda amarilla), sobre, mazo, amigos, campana, sonido y salir. Se usan siempre los mismos (CAP21-F02-AC04).

### Partida
- Cabecera: «Salir» a la izquierda y el icono de sonido a la derecha. Sin «Nueva» ni «Sonido: no» como texto.
- Pista del turno de 8 palabras como máximo («Juega una carta o ataca»).
- Palabras clave subrayadas en la hoja de carta; al tocarlas se abre una burbuja con su explicación.

### Tutorial
- **Avisos tipo «foco»:** se oscurece la pantalla salvo el elemento señalado, con una burbuja de texto corta (2 líneas como máximo) y una flecha.
- **Ubicación de la burbuja:** arriba o abajo según quede sitio, para no tapar lo señalado (CAP22-F01-AC06).
- **Controles:** «Saltar tutorial» siempre visible en la esquina; «Siguiente» solo en los pasos que no piden una acción.

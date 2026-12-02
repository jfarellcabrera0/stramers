# Estilo visual

La referencia es el prototipo (`prototipo/index.html`, v0.10): un estilo retro de píxel, con colores planos, bordes duros y sombras en escalón. Todas las pantallas de v0.1 (menú, catálogo, tienda, mazos y amigos) usan el mismo lenguaje visual que la partida.

## Fundamentos
- **Fuentes:** «Press Start 2P» para títulos, botones y números, y «VT323» para el texto (Google Fonts).
- **Colores:** los tokens del bloque «Tema retro pixel» del prototipo (`--ink`, `--panel`, `--panel-2`, `--line`, `--text`, `--muted`, `--live`, `--ok`, `--coin`, `--shadow`).
  - Colores por categoría: `--c-streamer`, `--c-youtuber`, `--c-meme` y `--c-lugar` (construcción).
  - Rombo de rareza: gris comun, azul rara, morado epica y naranja legendaria.
- **Formas:** radio de borde 0, bordes de 3 px y sombras `3px 3px 0 var(--shadow)`. Los botones se hunden 2 px al pulsarse.
- **Imágenes:** `image-rendering: pixelated`. Si una carta no tiene imagen, se usa el sprite que el prototipo genera por slug (`sprite(id, cat)`), portado a un componente compartido.
- **Movimiento:** animaciones en pasos (`steps()`). Con `prefers-reduced-motion` se desactivan.
- **Tema:** un único tema oscuro, elegido a propósito; no hay tema claro.

## Componentes compartidos previstos
- **`Card`:** la carta completa, como en la mano y el catálogo del prototipo.
- **`CardMini`:** la carta de la mesa, con nombre, daño y vida.
- **`CardSheet`:** la carta en grande en una hoja inferior en el móvil, con botones de acción.
- **`PixelButton`**, **`Chip`** y **`Panel`.**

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
- **Barra inferior fija:** 5 pestañas con icono pixelado de 24 px y rótulo de 14 px: Inicio, Colección, Tienda, Amigos y Más. La pestaña activa lleva fondo `--panel-2` y una línea superior de 3 px en `--live`. Altura mínima de 56 px más la zona segura (`env(safe-area-inset-bottom)`).
- **Inicio:**
  - resumen en una sola tarjeta: avatar pixelado del nick, nick, «Nv. N» con barra de 10 segmentos, monedas y mazo seleccionado;
  - tarjeta «Jugar» grande: selector de dificultad en tres segmentos, botón rojo «Jugar» de 56 px y enlace «Jugar contra un amigo».

### Tamaños y contraste
- Texto de lectura con VT323 a un mínimo de 16 px en móvil (18 px recomendado); rótulos con Press Start 2P a un mínimo de 9 px y solo en mayúsculas cortas.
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

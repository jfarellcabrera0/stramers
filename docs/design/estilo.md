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

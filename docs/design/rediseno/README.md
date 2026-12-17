# Rediseño v0.6: artboards exportadas

Copia de las 26 artboards del lienzo «Stramers · Rediseño de cartas», página «Rediseño total» (https://claude.ai/code/artifact/af5c2e0d-dd76-45ae-b950-8eb7d22655b4), exportadas el 2026-12-17. Los agentes no pueden abrir el lienzo: **estas imágenes son la referencia visual de las unidades de `docs/plan/v0.6`**. Son capturas a ~920 px de ancho; las cifras, nombres y textos son de ejemplo.

| Imagen | Qué muestra |
|---|---|
| `sistema-de-carta.png` | Sistema de carta: qué cambia y marcos por rareza |
| `comunes.png`, `raras.png`, `epicas.png`, `legendarias.png`, `invocaciones.png` | Las cartas por rareza |
| `direccion-1.png` a `direccion-3.png` | Dirección «Noche de directo»: pilares, paleta, tipografía, movimiento, rareza, reglas, expansiones |
| `menu.png` | Menú principal (escritorio) |
| `menu-movil.png` | Menú móvil: Inicio, Sobres, Ajustes |
| `sobres.png`, `apertura.png`, `apertura-movil.png` | Sobres y su apertura |
| `partida.png`, `partida-clasica.png`, `partida-movil.png` | Mesa de partida |
| `sonido.png` | Banco de sonido |
| `mapa.png` | Mapa de navegación (5 pestañas) |
| `economia.png` | Tienda, Colección y detalle de carta (móvil) |
| `mazos.png` | Mazos, constructor y búsqueda (móvil) |
| `resultado.png` | Victoria, derrota y misiones (móvil) |
| `social.png` | Perfil, amigos y chat (móvil) |
| `tienda-pc.png`, `coleccion-pc.png`, `mazos-pc.png`, `resultado-pc.png`, `social-pc.png` | Las mismas pantallas en escritorio |

## Cómo se usa
- Cada unidad de rediseño cita en «Diseño» sus imágenes de aquí.
- El PR adjunta capturas de la app a 390 px y 1280 px de la misma pantalla y las compara con la imagen: composición, tamaños, jerarquía y componentes.
- Lo que la imagen muestra y depende de una decisión pendiente (GAP-095) no se construye.
- Paleta: el lienzo mezcla violeta con lima (Dirección, Menú, Sobres) y azul marino con turquesa (las pantallas móviles y de escritorio). Mientras GAP-096 esté abierto, manda la paleta violeta de `docs/design/estilo.md`: de las imágenes se copia la composición, no los colores.

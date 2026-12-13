---
{"scheduling": {"version": 1, "id": "v0.4/10", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 10, "tier": "M", "dependencies": [{"task": "v0.4/04", "gate": "start"}], "domains": ["CAT", "PLT"], "paths": ["resources/js/Components/Card/Card.vue", "resources/js/Components/Card/portraits.js", "resources/js/Components/Card/labels.js", "resources/js/Components/Match/UnitCard.vue", "docs/design/estilo.md"], "hotspots": []}}
---
# Unidad v0.4/10: Rediseño de las cartas (retrato por carta, marco por rareza)

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.4-10-rediseno-de-cartas`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.4/04](04-legibilidad-y-toque.md) (start, ya en `main`).
- **Origen:** el diseño «Stramers · Rediseño de cartas» (Design, https://claude.ai/artifact/NewmDq6fRfABPS1yx1J9aK), que la persona responsable pidió aplicar dentro de v0.4 el 2026-12-07 (GAP-086). Cubre las 52 cartas del catálogo: 5 legendarias, 8 épicas, 19 raras, 16 comunes y 4 invocaciones.

## Qué construir
`Card.vue` (catálogo, colección, mazos, tienda, sobres y hoja de carta) y la carta de la mesa (`UnitCard.vue`) pasan al diseño nuevo. La mano, el inspector y la hoja de la partida usan `MatchCard.vue` y quedan fuera (GAP-088):
1. **Retrato por carta:** un dibujo de píxel de 24×24 hecho a mano por slug (los 52 del diseño), en lugar del sprite aleatorio de 8×8. Ocupa más de la mitad de la carta, con sombra proyectada y fondo con foco radial del color de la categoría.
2. **Menos elementos:** coste sobre el retrato (turquesa de los bits, biselado), nombre con el rombo de rareza, texto del efecto y estadísticas (daño y vida con biselado). Se quitan la fila de categoría, los sellos DIRECTO y VÍDEO y el emblema pequeño.
3. **Marco por rareza:** común `#7a82a6` y rara `#4a9be8` con borde liso; épica `#b56cff` con doble filo y remaches; legendaria `#ffa62b` con filo dorado, remaches y brillo.
4. **Invocaciones:** conservan el borde discontinuo y llevan el sello INVOCACIÓN.
5. **Texto legible:** el texto del efecto deja el gris `--muted` (el contraste de CAP21-F01-AC01 se comprueba sobre los pares de tokens) y se resaltan las palabras clave del texto («Al entrar:», «Inmune»…).
6. **Respaldo:** una carta sin retrato en `portraits.js` (por ejemplo, una carta nueva creada por el administrador) sigue usando `image_url` y, si no hay, el sprite de siempre.

## Alcance y camino
Interfaz. Sin cambios de servidor, de catálogo ni de motor.

## Dominios afectados
CAT (Catálogo), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Components/Card/Card.vue`: diseño nuevo (existente)
- `resources/js/Components/Card/portraits.js`: retratos 24×24 por slug, con su paleta (planificada)
- `resources/js/Components/Card/labels.js`: colores de rareza si hace falta (existente)
- `resources/js/Components/Match/UnitCard.vue`: retrato en la mesa (existente)
- `docs/design/estilo.md`: sección «Cartas» (existente)

## Criterios de aceptación
La spec no tiene ACs para el aspecto de la carta. Esta unidad usa criterios locales (GAP-086), sin referencia `CAP`:
- **Retrato:** dada cualquier carta del catálogo, cuando se dibuja, entonces muestra su retrato propio de `portraits.js`, y los 52 slugs del catálogo tienen uno.
- **Marco:** dada una carta de cada rareza, cuando se dibuja, entonces lleva la clase y el borde de su rareza; épica y legendaria llevan remaches y la legendaria, brillo.
- **Contenido:** dada una carta, cuando se dibuja, entonces muestra coste, nombre, rombo de rareza, texto y, si es creador o lugar, daño y vida; no muestra fila de categoría ni sellos DIRECTO o VÍDEO.
- **Invocación:** dada una carta `is_token`, entonces lleva el borde discontinuo y el sello INVOCACIÓN.
- **Respaldo:** dada una carta sin retrato, entonces usa `image_url` o el sprite.
- **Contraste:** los pares de color de texto y fondo de la carta llegan a 4,5:1.

## Contratos de implementación
- Los retratos se extraen del diseño (los `<svg viewBox="0 0 24 24">` de las carteras de `Legendarias`, `Epicas`, `Raras`, `Comunes` e `Invocaciones`) a una forma compacta (paleta + filas), sin copiar el HTML del diseño. El mapeo es por el nombre de la carta, que coincide uno a uno con `database/data/cartas.json`.
- Los colores del diseño se mapean a los tokens existentes cuando coinciden; los nuevos van como tokens, no sueltos en los componentes.
- Un único `Card.vue`; los tamaños de la mano, el catálogo y la hoja de carta se mantienen (`large`).

## Ajustes y glosario
Términos del glosario: rareza (`rarity`), categoría (`category`), invocación (`token`). Sin sinónimos prohibidos.

## Diseño
El diseño de Design de arriba y `docs/design/estilo.md`. Los rasgos de las caricaturas de creadores son provisionales: se confirman carta a carta por la persona responsable (GAP-086).

## Relaciones y prerrequisitos
—

## Primer checkpoint
Falla primero el Vitest que recorre el catálogo y espera un retrato por slug.

## Definition of Done
- [ ] Vitest de `Card.vue`: marco por rareza, contenido, invocación y respaldo
- [ ] Vitest: los 52 slugs de `database/data/cartas.json` tienen retrato
- [ ] Vitest: contraste 4,5:1 de los pares de texto de la carta
- [ ] Sección «Cartas» en `docs/design/estilo.md`
- [ ] Capturas manuales a 360 y 390 px de una carta de cada rareza y una invocación (la persona responsable, GAP-004)
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M: un componente y un fichero de datos grande; sin servidor.

## Fuera de alcance
Cartas nuevas, cambios de texto o de estadísticas de las cartas, animaciones nuevas y el emblema de efecto del diseño propuesto para las invocaciones y los memes si no cabe sin tocar el motor.

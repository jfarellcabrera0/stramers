# Huecos de la spec

Los anota quien implementa cuando la spec no dice algo que el código necesita. En ese caso aplica el defecto más estrecho y reversible que no contradiga ningún AC, y el código que lo aplica cita el `GAP-NNN` en un comentario.

Formato:

```markdown
## GAP-001: <título corto>
- Ref: CAP01-F02-AC03
- Detectado en: <unidad> / <ruta:línea>
- Hueco: <qué no dice la spec>
- Defecto aplicado: <el más estrecho, reversible, sin contradecir ningún AC>
- Estado: abierto | convertido en OQ-NNN | resuelto en PRD
```

## GAP-001: Coste de las invocaciones
- Ref: CAP02-F01-AC02
- Detectado en: v0.1/01 / `database/data/cartas.json`
- Hueco: el AC pide que toda carta tenga coste en bits, pero el prototipo da `cost: null` a las 4 invocaciones (IlloJuan, Golem NFT, Roedor y Espectador).
- Defecto aplicado: coste 0 en la base de datos. No afecta al juego: una invocación no es obtenible ni va en mazos (CAP02-F01-AC03), y el motor no la juega desde la mano.
- Estado: abierto

## GAP-002: Sin navegador en la CI para comprobar el diseño móvil
- Ref: CAP07-F01-AC03 (y la parte visual de CAP07-F01-AC02)
- Detectado en: v0.1/02 / `tests/Feature/Menu/MenuTest.php`
- Hueco: la CI no tiene navegador sin interfaz, así que ninguna prueba automática comprueba el ancho, el desplazamiento ni la altura de los botones.
- Defecto aplicado: prueba manual con Playwright a 390 px, documentada en el PR de v0.1/02 (scrollWidth 390 de 390 y botones de 44 px). Un test PHP comprueba que las rutas de funciones futuras no existen.
- Estado: abierto

## GAP-003: Dirección del orden por coste en el catálogo
- Ref: CAP02-F02-AC01
- Detectado en: v0.1/03 / `app/Http/Controllers/CatalogController.php`
- Hueco: el AC dice «por rareza (legendaria primero) y después por coste», sin indicar si el coste va de menor a mayor.
- Defecto aplicado: coste ascendente dentro de cada rareza y, a igualdad, por nombre.
- Estado: abierto

## GAP-004: Sin ejecutor de tests de JavaScript hasta v0.1/16
- Ref: CAP02-F02-AC03, CAP02-F02-AC04, CAP02-F02-AC05
- Detectado en: v0.1/03 / `resources/js/Components/Card/`
- Hueco: la unidad pide pruebas de filtros, sprite determinista y vista grande, pero Vitest no existe hasta v0.1/16 y la CI no tiene navegador.
- Defecto aplicado: la lógica pura está separada (`labels.js` y `spriteGrid` en `sprite.js`) para probarla con Vitest cuando llegue; mientras tanto se comprobó a mano con Playwright a 390 px y en escritorio, y el resultado está en el PR de v0.1/03.
- Estado: abierto

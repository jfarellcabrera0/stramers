// Set base «DIRECTO» (v0.6/04). Datos de presentación: no tocan precios, probabilidades ni catálogo.
export default {
    id: 'directo',
    nombre: 'DIRECTO',
    numero: 1,
    // Turquesa, azul y marino, como en `docs/design/rediseno/sobres.png` (v0.6/49).
    colores: ['#18234a', '#2d6fc0', '#3fd3c6'],
    acento: '#7df3e6',
    // Pixel art a color de 24×24 (el monitor del diseño): una cadena por fila, «.» es transparente y cada letra
    // es una clave de `paleta`. También se admite `{ imagen: 'url' }` o, como antes, un trazado SVG de una tinta.
    emblema: {
        paleta: { k: '#1b1030', w: '#e8e4ff', c: '#7be0ff', b: '#2b6fd6', l: '#9bff5b', n: '#ff4f8b' },
        rejilla: [
        '........................',
        '........................',
        '.kkkkkkkkkkkkkkkkkkkkkk.',
        '.kwwwwwwwwwwwwwwwwwwwwk.',
        '.kwkkkkkkkkkkkkkkkkkkwk.',
        '.kwkcccccccccccccccckwk.',
        '.kwkcccccccccccccccckwk.',
        '.kwkbbbbbllbbbbbbbbbkwk.',
        '.kwkbbbbbllllbbbbbbbkwk.',
        '.kwkbbbbbllllllbbbbbkwk.',
        '.kwkbbbbbllllllbbbbbkwk.',
        '.kwkbbbbbllllbbbbbbbkwk.',
        '.kwkbnnbbllbbbbbbbbbkwk.',
        '.kwkbnnbbbbbbbbbbbbbkwk.',
        '.kwkbbbbbbbbbbbbbbbbkwk.',
        '.kwkkkkkkkkkkkkkkkkkkwk.',
        '.kwwwwwwwwwwwwwwwwwwwwk.',
        '.kkkkkkkkkkkkkkkkkkkkkk.',
        '........kwwwwwwk........',
        '.......kkwwwwwwkk.......',
        '......kwwwwwwwwwwk......',
        '......kwwwwwwwwwwk......',
        '.......kkkkkkkkkk.......',
        '........................',
        ],
    },
    patron: 'scan',
    particulas: 'estrellas',
    explosion: '#3fd3c6',
};

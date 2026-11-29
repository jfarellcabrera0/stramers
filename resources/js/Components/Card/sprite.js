// Sprite pixelado por carta, portado de sprite() de prototipo/index.html (v0.10).
// Es determinista: el mismo slug y la misma categoría dan siempre el mismo sprite.

const PALETTES = {
    streamer: ['#8a5cc7', '#5b3a8c', '#c9a8f0'],
    youtuber: ['#c94b4b', '#8a2e33', '#f2a0a0'],
    meme: ['#d9a43a', '#9a6a1f', '#f5dc8a'],
    lugar: ['#5a9a4a', '#3a6a2e', '#b4e09a'],
};

const W = 8;
const H = 8;

// El prototipo llama «lugar» a lo que el catálogo llama «construccion».
const paletteKey = (category) => (category === 'construccion' ? 'lugar' : category);

/** Cuadrícula 8x8 de valores 0 (vacío), 1 a 3 (colores) y 4 (ojos). Pura y sin DOM. */
export function spriteGrid(slug, category) {
    const key = paletteKey(category);
    let seed = 0;
    for (const ch of slug + key) seed = (seed * 31 + ch.charCodeAt(0)) >>> 0;
    const rand = () => {
        seed = (seed * 1664525 + 1013904223) >>> 0;
        return seed / 4294967296;
    };

    const grid = [];
    for (let y = 0; y < H; y++) {
        grid[y] = [];
        for (let x = 0; x < W / 2; x++) {
            const v = rand();
            grid[y][x] = v < 0.42 + (x >= 2 ? 0.15 : 0) ? (v < 0.12 ? 3 : v < 0.24 ? 2 : 1) : 0;
        }
        for (let x = W / 2; x < W; x++) grid[y][x] = grid[y][W - 1 - x];
    }
    grid[2][2] = grid[2][5] = 4;

    return grid;
}

const cache = new Map();

/** Data URL PNG del sprite. Solo en navegador (usa canvas). */
export function sprite(slug, category) {
    const key = `${slug}|${category}`;
    if (cache.has(key)) return cache.get(key);

    const grid = spriteGrid(slug, category);
    const canvas = document.createElement('canvas');
    canvas.width = W + 2;
    canvas.height = H + 2;
    const g = canvas.getContext('2d');
    const pal = PALETTES[paletteKey(category)];
    const filled = (x, y) => y >= 0 && y < H && x >= 0 && x < W && grid[y][x] > 0;

    g.fillStyle = '#100d16';
    for (let y = -1; y <= H; y++) {
        for (let x = -1; x <= W; x++) {
            if (!filled(x, y) && (filled(x - 1, y) || filled(x + 1, y) || filled(x, y - 1) || filled(x, y + 1))) {
                g.fillRect(x + 1, y + 1, 1, 1);
            }
        }
    }
    for (let y = 0; y < H; y++) {
        for (let x = 0; x < W; x++) {
            const v = grid[y][x];
            if (!v) continue;
            g.fillStyle = v === 4 ? '#100d16' : v === 1 ? pal[0] : v === 2 ? pal[1] : pal[2];
            g.fillRect(x + 1, y + 1, 1, 1);
        }
    }

    const url = canvas.toDataURL();
    cache.set(key, url);
    return url;
}

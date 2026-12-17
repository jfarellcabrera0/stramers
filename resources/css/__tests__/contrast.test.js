import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import tailwind from '../../../tailwind.config.js';
import { describe, expect, it } from 'vitest';

// Contraste WCAG 2.x de los pares texto/fondo de los tokens de `resources/css/app.css` (CAP21-F01-AC01).
const css = readFileSync(fileURLToPath(new URL('../app.css', import.meta.url)), 'utf8');

const tokens = Object.fromEntries([...css.matchAll(/--([a-z0-9-]+):\s*(#[0-9a-fA-F]{6})\s*;/g)].map((m) => [m[1], m[2]]));
tokens.white = '#ffffff';

const channel = (v) => {
    const c = v / 255;
    return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
};
const luminance = (hex) => {
    const [r, g, b] = [1, 3, 5].map((i) => channel(parseInt(hex.slice(i, i + 2), 16)));
    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
};
const contrast = (a, b) => {
    const [hi, lo] = [luminance(a), luminance(b)].sort((x, y) => y - x);
    return (hi + 0.05) / (lo + 0.05);
};

// Pares que la interfaz usa de verdad: texto (y iconos) sobre cada fondo donde aparece.
const backgrounds = ['ink', 'panel', 'panel-2'];
const pairs = [
    ...['text', 'muted', 'live-text', 'ok', 'coin'].flatMap((fg) => backgrounds.map((bg) => [fg, bg])),
    ['white', 'live'], // botón primario «Jugar»
];

// Pares de la carta (v0.4/10, GAP-086): nombre, texto, palabra clave, coste, daño, vida y sello sobre sus fondos.
const cardPairs = [
    ['card-text', 'card-bg'],
    ['card-effect', 'card-bg'],
    ['card-key', 'card-bg'],
    ['card-ink', 'card-bits'],
    ['card-ink', 'card-atk'],
    ['white', 'card-hp'], // vida: texto blanco (GAP-087)
    ['card-ink', 'card-text'], // sello INVOCACIÓN
];

describe('contraste de los tokens', () => {
    it('V0_4_10 contraste de los pares de texto de la carta, 4,5:1', () => {
        const fails = cardPairs
            .map(([fg, bg]) => ({ fg, bg, ratio: contrast(tokens[fg], tokens[bg]) }))
            .filter((p) => !(p.ratio >= 4.5))
            .map((p) => `${p.fg} sobre ${p.bg}: ${p.ratio.toFixed(2)}`);

        expect(fails).toEqual([]);
    });

    it('CAP21_F01_AC01 contraste de los pares de tokens', () => {
        const fails = pairs
            .map(([fg, bg]) => ({ fg, bg, ratio: contrast(tokens[fg], tokens[bg]) }))
            .filter((p) => !(p.ratio >= 4.5))
            .map((p) => `${p.fg} sobre ${p.bg}: ${p.ratio.toFixed(2)}`);

        expect(fails).toEqual([]);
    });

    it('CAP21_F01_AC01 text-live de Tailwind usa el token claro --live-text', () => {
        expect(tailwind.theme.extend.textColor.live).toBe('var(--live-text)');
    });

    it('CAP21_F01_AC01 el texto de lectura del juego mide al menos 16 px', () => {
        const size = css.match(/\.game-root\s*{[^}]*font-size:\s*(\d+)px/s);
        expect(Number(size[1])).toBeGreaterThanOrEqual(16);
    });
});

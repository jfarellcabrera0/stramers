import { readFileSync, readdirSync, statSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { join } from 'node:path';
import { describe, expect, it } from 'vitest';

// Paleta «Noche de directo» y mínimos de tipografía (v0.6/10, GAP-090).
const css = readFileSync(fileURLToPath(new URL('../app.css', import.meta.url)), 'utf8');
const tokens = Object.fromEntries([...css.matchAll(/--([a-z0-9-]+):\s*(#[0-9a-fA-F]{6})\s*;/g)].map((m) => [m[1], m[2]]));

const channel = (v) => ((v /= 255) <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4);
const lum = (h) => [1, 3, 5].map((i) => channel(parseInt(h.slice(i, i + 2), 16))).reduce((s, c, i) => s + c * [0.2126, 0.7152, 0.0722][i], 0);
const contrast = (a, b) => {
    const [hi, lo] = [lum(a), lum(b)].sort((x, y) => y - x);
    return (hi + 0.05) / (lo + 0.05);
};

const walk = (dir) =>
    readdirSync(dir).flatMap((f) => {
        const p = join(dir, f);
        if (f === '__tests__') return [];
        return statSync(p).isDirectory() ? walk(p) : p.endsWith('.vue') ? [p] : [];
    });

describe('paleta Noche de directo', () => {
    it('V0_6_10 define los tokens nuevos de la paleta violeta', () => {
        expect(tokens.action).toBe('#9bff5b');
        expect([tokens.shadow, tokens.ink, tokens.panel, tokens['panel-2'], tokens.line, tokens.text, tokens.muted]).toEqual(['#0c0820', '#150f33', '#211850', '#31256f', '#4a3a99', '#f6f2ff', '#b3a9e0']);
        expect(tokens.neon).toBe('#ff4fd8');
        for (const t of ['ink', 'panel', 'panel-2', 'line', 'text', 'muted']) expect(tokens[t]).toBeDefined();
        // violeta profundo: el azul domina sobre el verde en el suelo y el panel
        for (const t of ['ink', 'panel', 'panel-2']) {
            const [r, g, b] = [1, 3, 5].map((i) => parseInt(tokens[t].slice(i, i + 2), 16));
            expect(b).toBeGreaterThan(g);
            expect(r).toBeGreaterThan(g);
        }
    });

    it('V0_6_10 CAP21_F01_AC01 contraste de los tokens nuevos, 4,5:1', () => {
        const fails = [];
        for (const bg of ['ink', 'panel', 'panel-2']) {
            for (const fg of ['text', 'muted', 'action', 'neon', 'live-text', 'ok', 'coin']) {
                const r = contrast(tokens[fg], tokens[bg]);
                if (!(r >= 4.5)) fails.push(`${fg} sobre ${bg}: ${r.toFixed(2)}`);
            }
        }
        // texto oscuro sobre el botón de acción lima
        const r = contrast(tokens.ink, tokens.action);
        if (!(r >= 4.5)) fails.push(`ink sobre action: ${r.toFixed(2)}`);
        expect(fails).toEqual([]);
    });
});

describe('mínimos de tipografía', () => {
    const files = walk(fileURLToPath(new URL('../../js', import.meta.url)));

    it('V0_6_10 ningún texto en Press Start 2P baja de 10 px ni en VT323 de 18 px (clases de Tailwind)', () => {
        const fails = [];
        for (const f of files) {
            const src = readFileSync(f, 'utf8');
            for (const m of src.matchAll(/class="([^"]*)"|'([^']*\btext-\[\d+(?:\.\d+)?px\][^']*)'/g)) {
                const cls = m[1] ?? m[2];
                const size = cls.match(/\btext-\[(\d+(?:\.\d+)?)px\]/);
                if (!size) continue;
                const min = /\bfont-display\b/.test(cls) ? 10 : 18;
                if (Number(size[1]) < min) fails.push(`${f.split('/js/')[1]}: ${size[0]} (mín. ${min})`);
            }
        }
        expect(fails).toEqual([]);
    });

    it('V0_6_10 ningún font-size de CSS propio de los componentes baja de 10 px en Press Start 2P ni de 18 px en VT323', () => {
        const fails = [];
        for (const f of files) {
            const src = readFileSync(f, 'utf8');
            for (const m of src.matchAll(/([^{}]*)\{([^{}]*font-size:\s*(\d+(?:\.\d+)?)px[^{}]*)\}/g)) {
                const press = /Press Start 2P/.test(m[2]);
                const min = press ? 10 : 18;
                if (Number(m[3]) < min) fails.push(`${f.split('/js/')[1]}: ${m[1].trim().slice(-40)} ${m[3]}px (mín. ${min})`);
            }
        }
        expect(fails).toEqual([]);
    });

    it('V0_6_10 Press Start 2P lleva interlineado 1,4 y no fuerza mayúsculas globales', () => {
        const rule = css.match(/\.font-display\s*{[^}]*}/)?.[0] ?? '';
        expect(rule).toMatch(/line-height:\s*1\.4/);
        expect(rule).not.toMatch(/text-transform:\s*uppercase/);
    });

    it('V0_6_10 la acción principal va en lima con texto ink', () => {
        const btn = readFileSync(fileURLToPath(new URL('../../js/Components/Pixel/PixelButton.vue', import.meta.url)), 'utf8');
        expect(btn).toContain('bg-action text-ink');
    });
});

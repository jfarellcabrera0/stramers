import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { describe, expect, it } from 'vitest';

const read = (f) => readFileSync(fileURLToPath(new URL(`../${f}`, import.meta.url)), 'utf8');
const app = read('app.css');
const match = read('match.css');
const design = read('match-design.css');
const token = (css, name) => [...css.matchAll(new RegExp(`--${name}:\\s*(#[0-9a-f]{6})`, 'gi'))].map((m) => m[1].toLowerCase());

describe('v0.6/53 la partida usa la paleta violeta', () => {
    it('V06_53 el tema de la mesa toma suelo, panel y línea de estilo.md (el último valor es el que manda)', () => {
        for (const name of ['ink', 'panel', 'panel-2', 'line']) {
            expect(token(match, name).at(-1)).toBe(token(app, name)[0]);
        }
    });

    it('V06_53 en móvil las mesas tienen altura propia y las píldoras Mano/Mazo no se pintan', () => {
        expect(design).toMatch(/\.match \.board \{ min-height: 92px; flex: 0 0 auto; \}/);
        expect(design).toMatch(/\.match \.meta \.chip:not\(\.bits\) \{ display: none; \}/);
    });
});

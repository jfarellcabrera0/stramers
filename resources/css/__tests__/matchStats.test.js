import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { describe, expect, it } from 'vitest';

const css = readFileSync(fileURLToPath(new URL('../match.css', import.meta.url)), 'utf8');

describe('daño y vida de la carta en combate', () => {
    it('FIX_estadisticas el icono y el número van en fila: la regla base de .stat es flex y no grid', () => {
        const rule = css.match(/\.match \.card \.stat \{[^}]*font-family[^}]*\}/)?.[0] ?? '';

        expect(rule).toMatch(/display:\s*flex/);
        expect(rule).not.toMatch(/display:\s*grid/); // en grid el icono y el número se apilan y el número se sale de la caja
        expect(rule).toMatch(/align-items:\s*center/);
        expect(rule).toMatch(/white-space:\s*nowrap/);
    });
});

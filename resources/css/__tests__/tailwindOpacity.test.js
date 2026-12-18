import postcss from 'postcss';
import tailwind from 'tailwindcss';
import { describe, expect, it } from 'vitest';
import config from '../../../tailwind.config.js';

// v0.6/59: los colores son variables CSS; los modificadores de opacidad deben generar regla.
const compile = async (classes) => {
    const { css } = await postcss([tailwind({ ...config, content: [{ raw: classes }], corePlugins: { preflight: false } })]).process(
        '@tailwind utilities;',
        { from: undefined },
    );
    return css;
};

describe('colores con transparencia (GAP-096)', () => {
    it('CAP21_F01_AC01 bg-panel/90, bg-ink/70 y from-neon/40 generan regla con su variable y transparencia', async () => {
        const css = await compile('bg-panel/90 bg-ink/70 from-neon/40');
        expect(css).toMatch(/\.bg-panel\\\/90\s*\{[^}]*var\(--panel\)[^}]*calc\(0\.9 \*/s);
        expect(css).toMatch(/\.bg-ink\\\/70\s*\{[^}]*var\(--ink\)[^}]*calc\(0\.7 \*/s);
        expect(css).toMatch(/\.from-neon\\\/40\s*\{[^}]*var\(--neon\)[^}]*calc\(0\.4 \*/s);
    });

    it('CAP21_F01_AC01 sin modificador, bg-panel y text-text siguen opacos con su variable', async () => {
        const css = await compile('bg-panel text-text');
        expect(css).toMatch(/\.bg-panel\s*\{[^}]*--tw-bg-opacity: 1[^}]*var\(--panel\)[^}]*--tw-(bg|text)-opacity, 1\) \* 100%/s);
        expect(css).toMatch(/\.text-text\s*\{[^}]*var\(--text\)[^}]*--tw-(bg|text)-opacity, 1\) \* 100%/s);
    });
});

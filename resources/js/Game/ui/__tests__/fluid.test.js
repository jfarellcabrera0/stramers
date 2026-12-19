// @vitest-environment happy-dom
// v0.6/65: animaciones fluidas, sin pasos y solo con transform, opacity y filter.
import { readFileSync, readdirSync } from 'node:fs';
import { join } from 'node:path';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { useAnimations } from '../useAnimations.js';
import { lunge, playVisuals } from '../effects.js';

const UI = join(__dirname, '..');
const CSS = join(__dirname, '../../../../css');
const read = (p) => readFileSync(p, 'utf8');
const uiFiles = readdirSync(UI).filter((f) => f.endsWith('.js')).map((f) => join(UI, f));
const cssFiles = readdirSync(CSS).filter((f) => /^match.*\.css$/.test(f)).map((f) => join(CSS, f));

describe('v0.6/65 estático', () => {
    it('CAP11_F01_AC15 no queda steps( en Game/ui/*.js ni en match*.css salvo comentarios', () => {
        for (const file of [...uiFiles, ...cssFiles]) {
            const code = read(file).replace(/\/\*[\s\S]*?\*\//g, '').split('\n').filter((l) => !l.trim().startsWith('//')).join('\n');
            expect(code.replace(/\/\/.*$/gm, ''), file).not.toMatch(/steps\(/);
        }
    });

    it('CAP11_F01_AC15 los @keyframes de la partida solo tocan transform, opacity y filter', () => {
        const allowed = new Set(['transform', 'opacity', 'filter', 'animation-timing-function']);
        let count = 0;
        for (const file of cssFiles) {
            const css = read(file).replace(/\/\*[\s\S]*?\*\//g, '');
            for (const m of css.matchAll(/@keyframes\s+([\w-]+)\s*\{((?:[^{}]*\{[^{}]*\})*)\s*\}/g)) {
                count++;
                for (const block of m[2].matchAll(/\{([^{}]*)\}/g)) {
                    for (const decl of block[1].split(';').map((d) => d.trim()).filter(Boolean)) {
                        expect(allowed.has(decl.split(':')[0].trim()), `${m[1]}: ${decl}`).toBe(true);
                    }
                }
            }
        }
        expect(count).toBeGreaterThan(5);
    });
});

describe('v0.6/65 dinámico', () => {
    let calls;
    let reduced;
    beforeEach(() => {
        reduced = false;
        calls = [];
        vi.useFakeTimers();
        window.matchMedia = (q) => ({ matches: reduced && q.includes('reduced-motion'), addEventListener() {}, removeEventListener() {} });
        Element.prototype.animate = function animate(frames, opts) {
            calls.push({ el: this, frames, opts });

            return { finish() {}, onfinish: null };
        };
    });
    afterEach(() => { useAnimations().skip(); vi.useRealTimers(); });

    const board = () => {
        document.body.innerHTML = '<div id="root"><div class="table"><div data-key="1"></div><div data-key="2"></div></div></div>';
        const root = document.getElementById('root');
        const rect = (l) => ({ left: l, top: 0, width: 50, height: 70, right: l + 50, bottom: 70 });
        root.querySelector('[data-key="1"]').getBoundingClientRect = () => rect(0);
        root.querySelector('[data-key="2"]').getBoundingClientRect = () => rect(200);

        return root;
    };

    it('CAP11_F01_AC15 el ataque tiene anticipación, impacto y retorno con curvas continuas', async () => {
        const root = board();
        const p = lunge(root, '1', '2');
        await vi.runAllTimersAsync();
        await p;
        await vi.runAllTimersAsync();
        const atk = calls.filter((c) => c.el.dataset.key === '1');
        expect(atk.length).toBe(3);
        const [antic, impact, ret] = atk;
        // anticipación: retrocede (hacia -x, el objetivo está a la derecha)
        expect(antic.frames.at(-1).transform).toMatch(/translate\(-\d/);
        // impacto: llega más allá del retroceso, con rebote
        expect(impact.frames.length).toBeGreaterThanOrEqual(3);
        expect(impact.frames[0].transform).toBe(antic.frames.at(-1).transform);
        expect(ret.frames.at(-1).transform).toBe('translate(0,0)');
        for (const c of atk) {
            for (const e of [c.opts.easing, ...c.frames.map((f) => f.easing)].filter(Boolean)) expect(e).not.toMatch(/steps|linear/);
        }
        expect(impact.opts.easing).toMatch(/ease-in|cubic-bezier/);
    });

    it('CAP11_F01_AC15 la muerte en píxeles se funde por celda sin saltos', () => {
        const root = board();
        const layer = document.createElement('div');
        document.body.appendChild(layer);
        playVisuals(root, layer, { floats: [], dying: ['u1'], played: [], shake: false }, { u1: { left: 0, top: 0, width: 40, height: 40 } });
        expect(calls.length).toBe(16);
        expect(new Set(calls.map((c) => c.opts.delay)).size).toBeGreaterThan(1);
        for (const c of calls) expect(c.opts.easing).not.toMatch(/steps/);
    });

    it('CAP11_F01_AC15 con movimiento reducido no se arranca ninguna animación', async () => {
        reduced = true;
        const root = board();
        const layer = document.createElement('div');
        await lunge(root, '1', '2');
        playVisuals(root, layer, { floats: [{ key: '2', text: '-3', kind: 'dmg' }], dying: ['u1'], played: [{ key: '1', rarity: 'epica' }], shake: true, stageSwap: true }, { u1: { left: 0, top: 0, width: 40, height: 40 } });
        expect(calls.length).toBe(0);
    });
});

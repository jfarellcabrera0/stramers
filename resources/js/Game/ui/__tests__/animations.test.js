// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { readFileSync } from 'node:fs';
import { GESTURES, useAnimations } from '../useAnimations.js';
import { lunge, playVisuals } from '../effects.js';

let reduced = false;
let calls;
beforeEach(() => {
    vi.useFakeTimers();
    reduced = false;
    calls = [];
    window.matchMedia = (q) => ({ matches: reduced && q.includes('reduced-motion'), addEventListener() {}, removeEventListener() {} });
    Element.prototype.animate = function animate(frames, opts) {
        calls.push({ el: this, frames, duration: opts.duration, at: Date.now() });

        return { finish() {}, onfinish: null };
    };
});
afterEach(() => {
    useAnimations().skip();
    vi.useRealTimers();
});

function table() {
    document.body.innerHTML = '<div id="root"><section class="table"><div data-key="1"></div><div data-key="2"></div></section></div><div id="fxLayer"></div>';

    return document.getElementById('root');
}

describe('cola de animaciones (v0.6/01)', () => {
    it('V06_01_AC01 los gestos tienen las duraciones de la dirección', () => {
        expect(GESTURES).toEqual({ pop: 140, slide: 220, shake: 350, flip: 450, hitstop: 70 });
    });

    it('V06_01_AC01 el ataque son anticipación 80, golpe con hit-stop 70 y retroceso 200, en ese orden', async () => {
        const root = table();
        const done = vi.fn();
        lunge(root, '1', '2').then(done);
        await vi.advanceTimersByTimeAsync(0);
        const a = root.querySelector('[data-key="1"]');
        expect(calls.map((c) => c.duration)).toEqual([80]);
        expect(root.querySelector('.aim-arrow, #fxLayer .aim-arrow') ?? document.querySelector('.aim-arrow')).not.toBeNull();
        await vi.advanceTimersByTimeAsync(80);
        const victim = root.querySelector('[data-key="2"]');
        expect(calls.slice(1).map((c) => [c.el === a ? 'a' : c.el === victim ? 'b' : 't', c.duration]).sort()).toEqual([['a', 70], ['b', 70], ['t', 70]]);
        expect(calls.find((c) => c.el.classList.contains('table')).frames[1].transform).toContain('-4px');
        expect(done).not.toHaveBeenCalled();
        await vi.advanceTimersByTimeAsync(70);
        expect(done).toHaveBeenCalled();
        expect(calls.at(-1).duration).toBe(200);
        expect(calls.at(-1).el).toBe(a);
    });

    it('V06_01_AC02 el golpe de N pinta «-N» en naranja y se quita solo', async () => {
        const root = table();
        const layer = document.getElementById('fxLayer');
        playVisuals(root, layer, { floats: [{ key: '2', text: '-3', kind: 'dmg' }], dying: [], shake: false }, {});
        const el = layer.querySelector('.float.dmg');
        expect(el.textContent).toBe('-3');
        expect(readFileSync('resources/css/match.css', 'utf8')).toMatch(/\.float\.dmg \{ color: #FF8A3D/);
        // crece en dos fotogramas antes de subir
        const frames = calls.at(-1).frames;
        expect(frames[0].transform).toContain('scale(.6)');
        expect(frames[1].transform).toContain('scale(1.3)');
    });

    it('V06_01_AC03 un clic salta la animación y el ataque termina al instante', async () => {
        const root = table();
        const done = vi.fn();
        lunge(root, '1', '2').then(done);
        await vi.advanceTimersByTimeAsync(10);
        useAnimations().skip();
        await vi.advanceTimersByTimeAsync(0);
        expect(done).toHaveBeenCalled();
        expect(root.querySelector('[data-key="1"]').style.zIndex).toBe('');
    });

    it('V06_01_AC04 el jugador nunca queda bloqueado más de 250 ms', async () => {
        const root = table();
        const done = vi.fn();
        lunge(root, '1', '2').then(done);
        await vi.advanceTimersByTimeAsync(250);
        expect(done).toHaveBeenCalled();
    });

    it('V06_01_AC05 con prefers-reduced-motion no hay sacudida ni destello', async () => {
        reduced = true;
        const root = table();
        expect(useAnimations().reducedMotion).toBe(true);
        await lunge(root, '1', '2');
        expect(calls).toHaveLength(0);
        await useAnimations().play('shake', root, {});
        expect(calls).toHaveLength(0);
    });
});

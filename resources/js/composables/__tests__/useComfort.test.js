// @vitest-environment happy-dom
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';

// Doble de test: el audio real no existe en happy-dom; queda pendiente de integración.
vi.mock('@/Game/ui/sound.js', () => {
    const sound = { on: false, toggle: () => (sound.on = !sound.on) };

    return { sound };
});

const fresh = async () => {
    vi.resetModules();

    return import('../useComfort.js');
};

describe('useComfort (v0.6/09, GAP-090)', () => {
    beforeEach(() => {
        localStorage.clear();
        document.documentElement.className = '';
    });

    it('v0.6_09 Persistencia: un ajuste cambiado se conserva al recargar', async () => {
        const a = await fresh();
        a.setComfort('fastAnimations', true);
        a.setComfort('leftHanded', true);
        await nextTick();
        const b = await fresh();
        expect(b.comfort.fastAnimations).toBe(true);
        expect(b.comfort.leftHanded).toBe(true);
        expect(b.comfort.largeText).toBe(false);
    });

    it('v0.6_09 Efecto: animaciones rápidas dan ataques de 0,3 s', async () => {
        const c = await fresh();
        expect(c.attackMs()).toBe(360);
        c.setComfort('fastAnimations', true);
        expect(c.attackMs()).toBe(300);
    });

    it('v0.6_09 Efecto: reducir movimiento sigue a prefers-reduced-motion y se puede cambiar', async () => {
        vi.stubGlobal('matchMedia', () => ({ matches: true }));
        const c = await fresh();
        expect(c.reducedMotion()).toBe(true);
        c.setComfort('reduceMotion', false);
        expect(c.reducedMotion()).toBe(false);
        vi.unstubAllGlobals();
    });

    it('v0.6_09 Efecto: vibración solo si está activa y existe navigator.vibrate', async () => {
        const spy = vi.fn(() => true);
        Object.defineProperty(navigator, 'vibrate', { value: spy, configurable: true });
        const c = await fresh();
        expect(c.vibrate(50)).toBe(true);
        c.setComfort('vibration', false);
        expect(c.vibrate(50)).toBe(false);
        expect(spy).toHaveBeenCalledTimes(1);
    });

    it('v0.6_09 Efecto: texto grande, mano izquierda y reducir movimiento ponen su clase', async () => {
        const c = await fresh();
        c.setComfort('largeText', true);
        c.setComfort('leftHanded', true);
        c.setComfort('reduceMotion', true);
        await nextTick();
        const cl = document.documentElement.classList;
        expect(cl.contains('comfort-large-text') && cl.contains('comfort-left-handed') && cl.contains('comfort-reduce-motion')).toBe(true);
    });

    it('v0.6_09 Efecto: sonido se delega en sound.js', async () => {
        const c = await fresh();
        c.setComfort('sound', true);
        expect(c.comfort.sound).toBe(true);
    });
});

// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import PackReveal from '../PackReveal.vue';
import { EFFECTS, flipDuration, visibleEffect } from '../revealEffects.js';

const card = (rarity, n) => ({ id: n, name: `Carta ${n}`, category: 'streamer', rarity, cost: 1, attack: 1, health: 1, text: '' });
const item = (rarity, n) => ({ card: card(rarity, n), isNew: true, coins: 0 });
const RARITIES = ['comun', 'rara', 'epica', 'legendaria', 'comun'];
const mountReveal = (props = {}) => mount(PackReveal, {
    props: { pack: 'Normal', cards: RARITIES.map((r, i) => item(r, i)), balance: 40, ...props },
    global: { stubs: { Card: { props: ['card'], template: '<div class="card-stub">{{ card.name }}</div>' } } },
});
const open = async (w) => {
    await w.get('[data-testid=sealed]').trigger('click');
    vi.advanceTimersByTime(700); // rasgado
    await w.vm.$nextTick();
    return w;
};

beforeEach(() => vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout'] }));
afterEach(() => vi.useRealTimers());

describe('PackReveal (v0.6/05)', () => {
    it('Apertura: muestra «PULSA PARA ABRIR» y al pulsar deja 5 cartas boca abajo', async () => {
        const w = mountReveal();
        expect(w.text()).toContain('PULSA PARA ABRIR');
        await open(w);
        expect(w.findAll('[data-testid=face-down]')).toHaveLength(5);
        expect(w.text()).toContain('Pulsa cada carta para darle la vuelta');
    });

    it('Revelado: pulsar una carta la gira y muestra la que dio el servidor', async () => {
        const w = await open(mountReveal());
        await w.findAll('[data-testid=face-down]')[2].trigger('click');
        const up = w.get('[data-testid=slot-2] [data-testid=face-up]');
        expect(up.text()).toContain('Carta 2');
        expect(w.findAll('[data-testid=face-down]')).toHaveLength(4);
    });

    it('Revelar todas: gira las restantes y ofrece abrir otro sobre si quedan', async () => {
        const w = await open(mountReveal({ canOpenAnother: true }));
        await w.findAll('[data-testid=face-down]')[0].trigger('click');
        await w.get('[data-testid=reveal-all]').trigger('click');
        expect(w.findAll('[data-testid=face-up]')).toHaveLength(5);
        expect(w.find('[data-testid=reveal-all]').exists()).toBe(false);
        await w.get('[data-testid=open-another]').trigger('click');
        expect(w.emitted('again')).toHaveLength(1);
    });

    it('Revelar todas: sin saldo no ofrece «ABRIR OTRO SOBRE»', async () => {
        const w = await open(mountReveal());
        await w.get('[data-testid=reveal-all]').trigger('click');
        expect(w.find('[data-testid=open-another]').exists()).toBe(false);
    });

    it('Rareza: cada rareza dispara su efecto de la tabla', async () => {
        const w = await open(mountReveal());
        const faces = () => w.findAll('[data-testid=face-down]');
        await faces()[0].trigger('click'); // común
        expect(w.find('[data-testid=slot-0] [data-testid^=fx-]').exists()).toBe(false);
        expect(w.get('[data-testid=slot-0] [data-testid=face-up]').classes()).toContain('pop');

        await faces()[0].trigger('click'); // rara (siguiente boca abajo)
        expect(w.find('[data-testid=slot-1] [data-testid=fx-halo]').exists()).toBe(true);
        expect(w.find('[data-testid=slot-1] [data-testid=fx-ring]').exists()).toBe(true);

        await faces()[0].trigger('click'); // épica
        expect(w.findAll('[data-testid=slot-2] [data-testid=fx-particle]')).toHaveLength(12);
        expect(w.find('[data-testid=slot-2] [data-testid=fx-wave]').exists()).toBe(true);

        await faces()[0].trigger('click'); // legendaria
        expect(w.find('[data-testid=slot-3] [data-testid=fx-rays]').exists()).toBe(true);
        expect(w.find('[data-testid=flash]').exists()).toBe(true);
    });

    it('CAP05_F02_AC07 las cartas se giran solas a los 600 ms de la anterior', async () => {
        const w = await open(mountReveal());
        vi.advanceTimersByTime(600);
        await w.vm.$nextTick();
        expect(w.findAll('[data-testid=face-up]')).toHaveLength(1);
        vi.advanceTimersByTime(1800);
        await w.vm.$nextTick();
        expect(w.findAll('[data-testid=face-up]')).toHaveLength(4);
    });

    it('Rareza: tabla de sacudidas, hit-stop y cámara lenta', () => {
        expect([EFFECTS.comun.shake, EFFECTS.rara.shake, EFFECTS.epica.shake, EFFECTS.legendaria.shake]).toEqual([0, 2, 4, 8]);
        expect(EFFECTS.epica.hitstop).toBe(60);
        expect(flipDuration('comun')).toBe(450);
        expect(flipDuration('legendaria')).toBe(700);
    });

    it('Movimiento reducido: sin sacudida, destello ni rayos', () => {
        const fx = visibleEffect('legendaria', true);
        expect(fx).toMatchObject({ shake: 0, flash: false, rays: false, particles: 0, hitstop: 0 });
    });

    it('Un clic salta la animación en curso: la capa de efectos desaparece', async () => {
        const w = await open(mountReveal());
        await w.get('[data-testid=reveal-all]').trigger('click');
        expect(w.find('[data-testid=flash]').exists()).toBe(true);
        await w.get('[data-testid=reveal]').trigger('click');
        expect(w.find('[data-testid=flash]').exists()).toBe(false);
        expect(w.find('[data-testid=fx-rays]').exists()).toBe(false);
    });

    it('CAP22_F01_AC04 cerrado por el anfitrión: sin «Continuar» ni «ABRIR OTRO SOBRE»', async () => {
        const w = await open(mountReveal({ closable: false, canOpenAnother: true }));
        await w.get('[data-testid=reveal-all]').trigger('click');
        expect(w.text()).not.toContain('Continuar');
        expect(w.find('[data-testid=open-another]').exists()).toBe(false);
    });

    it('CAP23 Tres vías: tocar el sobre, deslizar hacia arriba o el botón lo abren', async () => {
        const opened = async (act) => {
            const w = mountReveal();
            await act(w);
            vi.advanceTimersByTime(700);
            await w.vm.$nextTick();
            return w.findAll('[data-testid=face-down]').length;
        };
        expect(await opened((w) => w.get('[data-testid=sealed]').trigger('click'))).toBe(5);
        expect(await opened((w) => w.get('[data-testid=open-pack]').trigger('click'))).toBe(5);
        expect(await opened(async (w) => {
            const s = w.get('[data-testid=sealed]');
            await s.trigger('pointerdown', { clientY: 300 });
            await s.trigger('pointerup', { clientY: 200 });
        })).toBe(5);
        const w = mountReveal();
        const s = w.get('[data-testid=sealed]');
        await s.trigger('pointerdown', { clientY: 300 });
        await s.trigger('pointerup', { clientY: 290 });
        expect(w.find('[data-testid=sealed]').classes()).not.toContain('tearing');
    });

    it('CAP23 Voltear: cada carta se revela al tocarla y el progreso marca cuántas van', async () => {
        const w = await open(mountReveal());
        const done = () => w.findAll('[data-testid=progress-mark].done').length;
        expect(w.findAll('[data-testid=progress-mark]')).toHaveLength(5);
        expect(done()).toBe(0);
        await w.findAll('[data-testid=face-down]')[3].trigger('click');
        expect(done()).toBe(1);
        await w.findAll('[data-testid=face-down]')[0].trigger('click');
        expect(done()).toBe(2);
    });

    it('CAP23 Otro sobre: dice cuántos quedan y ofrece ir a la colección', async () => {
        const w = await open(mountReveal({ canOpenAnother: true, remaining: 3 }));
        await w.get('[data-testid=reveal-all]').trigger('click');
        expect(w.get('[data-testid=open-another]').text()).toContain('te quedan 3');
        await w.get('[data-testid=to-collection]').trigger('click');
        expect(w.emitted('collection')).toHaveLength(1);
    });
});

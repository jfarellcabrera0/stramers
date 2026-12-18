// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { h } from 'vue';
import Shop from '@/Pages/Shop/Index.vue';
import PlayerChip from '../../Home/PlayerChip.vue';
import EndOverlay from '../../Match/EndOverlay.vue';
import StreamChat from '../../Match/StreamChat.vue';

vi.mock('@inertiajs/vue3', () => ({ Link: { props: ['href'], render() { return null; } }, router: { reload: vi.fn() }, usePage: () => ({ props: {} }) }));

const icons = (wrapper) => wrapper.findAll('[data-icon]').map((n) => n.attributes('data-icon'));
const slot = { setup: (_, { slots }) => () => h('div', slots.default?.()) };

// Quitar el icono de cualquiera de estas pantallas pone rojo su test.
describe('iconos exigidos en cada pantalla', () => {
    it('CAP21_F02_AC04 la tienda muestra el icono de monedas en el saldo y en el precio de cada sobre', async () => {
        const wrapper = mount(Shop, {
            props: { coins: 50, packs: [{ type: 'basic', name: 'Básico', price: 100, missing: 50, rarities: ['comun'] }] },
            global: { stubs: { AppShell: slot }, mocks: { route: (name) => `/${name}` } },
        });

        expect(icons(wrapper.get('[data-testid=coins]'))).toEqual(['coins']);
        await wrapper.get('[data-testid=tab-packs]').trigger('click');
        expect(icons(wrapper.get('[data-testid=price]'))).toEqual(['coins']);
    });

    it('CAP21_F02_AC04 el resumen de Inicio muestra el icono de monedas', () => {
        const wrapper = mount(PlayerChip, { props: { nick: 'ana', coins: 120 }, global: { stubs: { Bell: true } } });

        expect(icons(wrapper.get('[data-testid=coins]'))).toEqual(['coins']);
    });

    it('CAP21_F02_AC04 el fin de partida muestra el icono de monedas en la recompensa y en la subida de nivel', () => {
        const wrapper = mount(EndOverlay, { props: { result: 'win', reward: { coins: 100, dailyCapReached: false }, levelUp: { from: 1, level: 2, levels: [2], coins: 200 } } });

        expect(icons(wrapper.get('[data-testid=reward-coins]'))).toEqual(['coins']);
        expect(icons(wrapper.get('[data-testid=level-up-coins]'))).toEqual(['coins']);
    });

    it('CAP21_F02_AC04 el chat del directo muestra el icono de viewers', () => {
        const wrapper = mount(StreamChat, { props: { messages: [], viewers: 12 } });

        expect(icons(wrapper)).toEqual(['viewers']);
    });
});

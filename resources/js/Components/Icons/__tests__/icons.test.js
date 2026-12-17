// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import PixelIcon from '../PixelIcon.vue';
import Card from '../../Card/Card.vue';
import MatchCard from '../../Match/MatchCard.vue';
import UnitCard from '../../Match/UnitCard.vue';
import ChannelSide from '../../Match/ChannelSide.vue';
import TopBar from '../../Nav/TopBar.vue';

vi.mock('@inertiajs/vue3', () => ({ Link: { render() { return null; } }, usePage: () => ({ props: {} }) }));
vi.mock('@/Components/Notifications/Bell.vue', () => ({ default: { render: () => null } }));
HTMLCanvasElement.prototype.getContext = () => new Proxy({}, { get: () => () => ({}), set: () => true });

const icons = (wrapper) => wrapper.findAll('[data-icon]').map((n) => n.attributes('data-icon'));
const engineCard = { id: 'x', name: 'X', category: 'streamer', rarity: 'common', cost: 2, atk: 3, hp: 4, text: '', isUnit: true };

describe('iconos pixelados únicos', () => {
    it('CAP21_F02_AC04 cada concepto (bits, viewers, daño, vida, monedas) tiene un icono propio y distinto', () => {
        const paths = ['bits', 'viewers', 'atk', 'hp', 'coins'].map((name) => mount(PixelIcon, { props: { name } }).get('path').attributes('d'));

        for (const d of paths) expect(d.length).toBeGreaterThan(0);
        expect(new Set(paths).size).toBe(5);
    });

    it('CAP21_F02_AC04 la carta de colección usa los iconos de daño y vida', () => {
        const wrapper = mount(Card, { props: { card: { slug: 'x', name: 'X', category: 'streamer', rarity: 'common', cost: 2, atk: 3, hp: 4, text: '' } } });

        expect(icons(wrapper)).toEqual(['atk', 'hp']);
    });

    it('CAP21_F02_AC04 la carta de la partida y la de la mesa usan los mismos iconos de daño y vida', () => {
        const hand = mount(MatchCard, { props: { card: engineCard } });
        const unit = mount(UnitCard, { props: { card: engineCard, unit: { uid: 1, id: 'x', name: 'X', category: 'streamer', rarity: 'common', atk: 3, hp: 4, maxHp: 4, baseAtk: 3, baseHp: 4 } } });

        expect(icons(hand)).toEqual(['atk', 'hp']);
        expect(icons(unit)).toEqual(['atk', 'hp']);
    });

    it('CAP21_F02_AC04 la mesa usa viewers y bits, y la cabecera usa monedas', () => {
        const channel = { index: 0, bits: 2, maxBits: 3, handCount: 1, deckCount: 5, fallen: [], hand: [], board: [], ai: false };
        const side = mount(ChannelSide, { props: { channel, cards: {}, viewers: 20, prevViewers: 20, canAttack: () => false, mine: true } });
        const top = mount(TopBar, { props: { title: 'Inicio', coins: 5 }, global: { mocks: { route: (n) => `/${n}` } } });

        expect(icons(side)).toEqual(expect.arrayContaining(['viewers', 'bits']));
        expect(icons(top)).toEqual(['coins']);
    });
});

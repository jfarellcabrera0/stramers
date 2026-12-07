// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import TutorialDone from '../TutorialDone.vue';

const card = { id: 'streamer', name: 'Streamer', cost: 1, rarity: 'comun', category: 'streamer', text: '', isUnit: true, atk: 1, hp: 1 };
const pack = { pack: 'Normal', balance: 1050, cards: [{ slug: 'streamer', name: 'Streamer', rarity: 'comun', isNew: false, coins: 50, card }] };

describe('fin del tutorial', () => {
    it('CAP22_F01_AC04 con sobre del servidor lo anuncia y lo revela como en la tienda', () => {
        const wrapper = mount(TutorialDone, { props: { pack } });

        expect(wrapper.get('[data-testid=tutorial-gift]').text()).toBe('Tu regalo: un sobre Normal gratis.');
        expect(wrapper.find('[data-testid=reveal]').exists()).toBe(true);
        expect(wrapper.findAll('[data-testid^=slot-]')).toHaveLength(1);
        expect(wrapper.find('[data-testid=tutorial-back]').exists()).toBe(true);
    });

    it('CAP22_F01_AC04 sin sobre (repetir el tutorial) no muestra ni anuncia nada', () => {
        const wrapper = mount(TutorialDone, { props: { pack: null } });

        expect(wrapper.find('[data-testid=tutorial-gift]').exists()).toBe(false);
        expect(wrapper.find('[data-testid=reveal]').exists()).toBe(false);
        expect(wrapper.get('[data-testid=tutorial-back]').text()).toBe('Volver al inicio');
    });
});

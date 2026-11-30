// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import EndOverlay from '../EndOverlay.vue';

const show = (props) => mount(EndOverlay, { props });

describe('fin de la partida', () => {
    it.each([
        ['win', '¡Has ganado!', 'El canal rival se ha quedado sin viewers.'],
        ['lose', 'Has perdido', 'Tu canal se ha quedado sin viewers.'],
        ['draw', 'Empate', 'Los dos canales se han quedado sin viewers a la vez.'],
    ])('CAP08_F01_AC06 %s muestra el resultado, «Otra partida» y «Volver al menú»', (result, title, message) => {
        const wrapper = show({ result });

        expect(wrapper.get('[data-testid=end-title]').text()).toBe(title);
        expect(wrapper.get('[data-testid=end-message]').text()).toBe(message);
        expect(wrapper.findAll('button').map((b) => b.text())).toEqual(['Otra partida', 'Volver al menú']);
    });

    it('CAP08_F01_AC06 TheGrefg: el motivo cambia el mensaje', () => {
        expect(show({ result: 'win', reason: 'grefg' }).get('[data-testid=end-message]').text()).toBe('Tu TheGrefg ha batido el récord.');
        expect(show({ result: 'lose', reason: 'grefg' }).get('[data-testid=end-message]').text()).toBe('El TheGrefg del rival ha batido el récord.');
    });

    it('CAP11_F02_AC01 una victoria con monedas muestra «+N monedas»', () => {
        const wrapper = show({ result: 'win', reward: { coins: 100, dailyCapReached: false } });

        expect(wrapper.get('[data-testid=reward-coins]').text()).toBe('+100 monedas');
        expect(wrapper.find('[data-testid=reward-cap]').exists()).toBe(false);
    });

    it('CAP11_F02_AC02 una victoria sin monedas por el tope avisa de que ya llegó al máximo de hoy', () => {
        const wrapper = show({ result: 'win', reward: { coins: 0, dailyCapReached: true } });

        expect(wrapper.find('[data-testid=reward-coins]').exists()).toBe(false);
        expect(wrapper.get('[data-testid=reward-cap]').text()).toBe('Ya has llegado al máximo de monedas de hoy');
    });

    it.each(['lose', 'draw'])('CAP11_F02_AC03 %s no muestra monedas ni aviso', (result) => {
        const wrapper = show({ result, reward: { coins: 0, dailyCapReached: false } });

        expect(wrapper.find('[data-testid=reward-coins]').exists()).toBe(false);
        expect(wrapper.find('[data-testid=reward-cap]').exists()).toBe(false);
    });

    it.each(['win', 'lose', 'draw'])('CAP13_F01_AC01 %s muestra «+N XP»', (result) => {
        expect(show({ result, xp: 45 }).get('[data-testid=reward-xp]').text()).toBe('+45 XP');
        expect(show({ result }).find('[data-testid=reward-xp]').exists()).toBe(false);
    });

    it('CAP08_F01_AC06 los botones avisan al pulsarlos', async () => {
        const wrapper = show({ result: 'win' });

        await wrapper.get('[data-testid=again]').trigger('click');
        await wrapper.get('[data-testid=back]').trigger('click');

        expect(wrapper.emitted('again')).toHaveLength(1);
        expect(wrapper.emitted('back')).toHaveLength(1);
    });
});

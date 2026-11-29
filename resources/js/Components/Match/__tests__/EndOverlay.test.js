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

    it('CAP08_F01_AC06 los botones avisan al pulsarlos', async () => {
        const wrapper = show({ result: 'win' });

        await wrapper.get('[data-testid=again]').trigger('click');
        await wrapper.get('[data-testid=back]').trigger('click');

        expect(wrapper.emitted('again')).toHaveLength(1);
        expect(wrapper.emitted('back')).toHaveLength(1);
    });
});

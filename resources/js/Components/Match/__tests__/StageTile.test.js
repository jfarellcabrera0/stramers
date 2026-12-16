// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import StageTile from '../StageTile.vue';

const card = { id: 'andorra', name: 'Andorra', category: 'construccion' };
const show = (props) => mount(StageTile, { props: { me: 0, art: '/andorra.png', ...props } });

describe('ficha del escenario', () => {
    it('CAP19_F03_AC01 sin escenario dice «Sin escenario»', () => {
        expect(show({ stage: null }).get('[data-testid=stage-empty]').text()).toBe('Sin escenario');
    });

    it('CAP19_F03_AC01 un escenario propio dice «tuyo» y uno del rival «del rival»', () => {
        expect(show({ stage: { slug: 'andorra', owner: 0 }, card }).get('[data-testid=stage-owner]').text()).toBe('tuyo');
        const rival = show({ stage: { slug: 'andorra', owner: 1 }, card });

        expect(rival.get('[data-testid=stage-owner]').text()).toBe('del rival');
        expect(rival.classes()).toContain('is-rival');
    });

    it('CAP19_F03_AC01 al tocarlo pide abrirlo en grande', async () => {
        const wrapper = show({ stage: { slug: 'andorra', owner: 0 }, card });
        await wrapper.get('[data-testid=stage]').trigger('click');

        expect(wrapper.emitted('open')).toHaveLength(1);
    });
});

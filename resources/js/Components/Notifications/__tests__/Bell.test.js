// @vitest-environment happy-dom
import { flushPromises, mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import Bell from '../Bell.vue';

const items = [
    { id: 'a', kind: 'friend_request', text: 'reciente quiere ser tu amigo', url: '/amigos', read_at: null, created_at: '2026-11-29T10:00:00Z' },
    { id: 'b', kind: 'friend_request', text: 'antigua quiere ser tu amigo', url: '/amigos', read_at: null, created_at: '2026-11-29T09:00:00Z' },
];

const mountBell = (unread, load = vi.fn().mockResolvedValue({ unread, items })) => ({
    load,
    wrapper: mount(Bell, { props: { unread, load } }),
});

describe('campana de notificaciones', () => {
    it('CAP10_F01_AC01 muestra cuántas no leídas hay', () => {
        const { wrapper } = mountBell(3);

        expect(wrapper.get('[data-testid=bell-count]').text()).toBe('3');
    });

    it('CAP10_F01_AC01 con 0 no muestra ningún número', () => {
        const { wrapper } = mountBell(0);

        expect(wrapper.find('[data-testid=bell-count]').exists()).toBe(false);
        expect(wrapper.text()).not.toMatch(/\d/);
    });

    it('CAP10_F01_AC02 abrir el panel pide las notificaciones y las muestra de la más reciente a la más antigua', async () => {
        const { wrapper, load } = mountBell(2);

        await wrapper.get('[data-testid=bell]').trigger('click');
        await flushPromises();

        expect(load).toHaveBeenCalledTimes(1);
        expect(wrapper.findAll('[data-testid=bell-item]').map((li) => li.text())).toEqual([
            'reciente quiere ser tu amigo',
            'antigua quiere ser tu amigo',
        ]);
    });

    it('CAP10_F01_AC02 al abrir el panel todas pasan a leídas y el contador desaparece', async () => {
        const { wrapper } = mountBell(2);

        await wrapper.get('[data-testid=bell]').trigger('click');
        await flushPromises();

        expect(wrapper.find('[data-testid=bell-count]').exists()).toBe(false);
    });

    it('un panel sin notificaciones lo dice', async () => {
        const { wrapper } = mountBell(0, vi.fn().mockResolvedValue({ unread: 0, items: [] }));

        await wrapper.get('[data-testid=bell]').trigger('click');
        await flushPromises();

        expect(wrapper.get('[data-testid=bell-empty]').text()).toBe('No tienes notificaciones');
    });

    it('cerrar y volver a abrir el panel vuelve a pedirlas', async () => {
        const { wrapper, load } = mountBell(1);

        await wrapper.get('[data-testid=bell]').trigger('click');
        await flushPromises();
        await wrapper.get('[data-testid=bell]').trigger('click'); // cierra
        await wrapper.get('[data-testid=bell]').trigger('click'); // abre
        await flushPromises();

        expect(load).toHaveBeenCalledTimes(2);
    });

    it('un fallo al cargar no rompe la campana', async () => {
        const { wrapper } = mountBell(1, vi.fn().mockRejectedValue(new Error('sin red')));

        await wrapper.get('[data-testid=bell]').trigger('click');
        await flushPromises();

        expect(wrapper.get('[data-testid=bell-error]').text()).toBe('No se han podido cargar las notificaciones');
    });
});

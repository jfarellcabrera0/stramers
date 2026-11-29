// @vitest-environment happy-dom
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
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
        expect(wrapper.findAll('[data-testid=bell-item] a').map((a) => a.text())).toEqual([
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

describe('borrar notificaciones', () => {
    const open = async (wrapper) => {
        await wrapper.get('[data-testid=bell]').trigger('click');
        await flushPromises();
    };

    it('CAP10_F01_AC03 el botón × borra esa notificación y desaparece del panel', async () => {
        const destroy = vi.fn().mockResolvedValue();
        const wrapper = mount(Bell, { props: { unread: 2, load: vi.fn().mockResolvedValue({ unread: 2, items }), destroy } });
        await open(wrapper);

        await wrapper.findAll('[data-testid=bell-delete]')[0].trigger('click');
        await flushPromises();

        expect(destroy).toHaveBeenCalledWith('a');
        expect(wrapper.findAll('[data-testid=bell-item] a').map((a) => a.text())).toEqual(['antigua quiere ser tu amigo']);
    });

    it('CAP10_F01_AC03 el botón × tiene nombre accesible y tamaño táctil', async () => {
        const wrapper = mount(Bell, { props: { unread: 2, load: vi.fn().mockResolvedValue({ unread: 2, items }) } });
        await open(wrapper);

        const button = wrapper.get('[data-testid=bell-delete]');
        expect(button.attributes('aria-label')).toBe('Borrar notificación');
        expect(button.classes()).toContain('min-h-[44px]');
    });

    it('si el servidor no la borra, la notificación se queda y avisa', async () => {
        const destroy = vi.fn().mockRejectedValue(new Error('500'));
        const wrapper = mount(Bell, { props: { unread: 2, load: vi.fn().mockResolvedValue({ unread: 2, items }), destroy } });
        await open(wrapper);

        await wrapper.findAll('[data-testid=bell-delete]')[0].trigger('click');
        await flushPromises();

        expect(wrapper.findAll('[data-testid=bell-item]')).toHaveLength(2);
        expect(wrapper.get('[data-testid=bell-error]').text()).toBe('No se ha podido borrar la notificación');
    });

    it('al borrar la última, el panel dice que no hay notificaciones', async () => {
        const wrapper = mount(Bell, { props: { unread: 1, load: vi.fn().mockResolvedValue({ unread: 1, items: [items[0]] }), destroy: vi.fn().mockResolvedValue() } });
        await open(wrapper);

        await wrapper.get('[data-testid=bell-delete]').trigger('click');
        await flushPromises();

        expect(wrapper.get('[data-testid=bell-empty]').exists()).toBe(true);
    });
});

describe('CAP10_F01_AC04 sondeo del contador', () => {
    let hidden = false;
    beforeEach(() => {
        vi.useFakeTimers();
        hidden = false;
        Object.defineProperty(document, 'hidden', { configurable: true, get: () => hidden });
    });
    afterEach(() => {
        vi.useRealTimers();
    });

    const mountPolling = (poll, extra = {}) => mount(Bell, { props: { unread: 0, poll, ...extra } });

    it('CAP10_F01_AC04 consulta el contador cada 20 s y lo actualiza sin recargar', async () => {
        const poll = vi.fn().mockResolvedValue({ unread: 3 });
        const wrapper = mountPolling(poll);
        expect(wrapper.find('[data-testid=bell-count]').exists()).toBe(false);

        await vi.advanceTimersByTimeAsync(19_999);
        expect(poll).not.toHaveBeenCalled();
        await vi.advanceTimersByTimeAsync(1);

        expect(poll).toHaveBeenCalledTimes(1);
        expect(wrapper.get('[data-testid=bell-count]').text()).toBe('3');
        await vi.advanceTimersByTimeAsync(20_000);
        expect(poll).toHaveBeenCalledTimes(2);
        wrapper.unmount();
    });

    it('CAP10_F01_AC04 el contador se actualiza en 30 s como máximo', async () => {
        const poll = vi.fn().mockResolvedValue({ unread: 1 });
        const wrapper = mountPolling(poll);

        await vi.advanceTimersByTimeAsync(30_000);

        expect(wrapper.get('[data-testid=bell-count]').text()).toBe('1');
        wrapper.unmount();
    });

    it('con la pestaña oculta no consulta', async () => {
        const poll = vi.fn().mockResolvedValue({ unread: 1 });
        const wrapper = mountPolling(poll);
        hidden = true;

        await vi.advanceTimersByTimeAsync(60_000);

        expect(poll).not.toHaveBeenCalled();
        wrapper.unmount();
    });

    it('al volver a mostrar la pestaña consulta enseguida', async () => {
        const poll = vi.fn().mockResolvedValue({ unread: 2 });
        const wrapper = mountPolling(poll);
        hidden = true;
        await vi.advanceTimersByTimeAsync(60_000);

        hidden = false;
        document.dispatchEvent(new Event('visibilitychange'));
        await flushPromises();

        expect(poll).toHaveBeenCalledTimes(1);
        expect(wrapper.get('[data-testid=bell-count]').text()).toBe('2');
        wrapper.unmount();
    });

    it('un fallo de red no rompe el sondeo ni borra el contador', async () => {
        const poll = vi.fn().mockRejectedValueOnce(new Error('sin red')).mockResolvedValue({ unread: 4 });
        const wrapper = mount(Bell, { props: { unread: 2, poll } });

        await vi.advanceTimersByTimeAsync(20_000);
        expect(wrapper.get('[data-testid=bell-count]').text()).toBe('2');
        await vi.advanceTimersByTimeAsync(20_000);

        expect(wrapper.get('[data-testid=bell-count]').text()).toBe('4');
        wrapper.unmount();
    });

    it('al desmontar deja de consultar', async () => {
        const poll = vi.fn().mockResolvedValue({ unread: 1 });
        const wrapper = mountPolling(poll);
        wrapper.unmount();

        await vi.advanceTimersByTimeAsync(60_000);
        document.dispatchEvent(new Event('visibilitychange'));

        expect(poll).not.toHaveBeenCalled();
    });
});

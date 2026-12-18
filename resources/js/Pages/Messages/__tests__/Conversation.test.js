// @vitest-environment happy-dom
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h } from 'vue';

const reload = vi.fn();
const post = vi.fn();
const routerPost = vi.fn();
const acceptMock = vi.fn(() => Promise.resolve());
vi.mock('@/Components/Invitations/useInvitations', async (orig) => ({ ...(await orig()), accept: (...a) => acceptMock(...a) }));
let formState;

vi.mock('@inertiajs/vue3', async () => {
    const { reactive } = await import('vue');
    return {
        router: { reload: (...a) => reload(...a), post: (...a) => routerPost(...a) },
        usePage: () => ({ props: {} }),
        useForm: (data) => {
            formState = reactive({ ...data, errors: {}, processing: false, post: (...a) => post(...a), reset: (k) => (formState[k] = '') });
            return formState;
        },
        Link: defineComponent({ props: ['href'], setup: (p, { slots }) => () => h('a', { href: p.href }, slots.default?.()) }),
        Head: defineComponent({ setup: () => () => null }),
    };
});

import Conversation from '../Conversation.vue';

const messages = [
    { id: 1, mine: true, body: 'hola <b>Luis</b>', created_at: '2026-11-29T10:00:00Z' },
    { id: 2, mine: false, body: '<script>alert(1)</script>', created_at: '2026-11-29T10:01:00Z' },
];

const route = (name, arg) => `/${name}/${arg ?? ''}`;
const mounted = [];
const mountPage = (props = {}) => {
    const wrapper = mount(Conversation, { props: { friend: { nick: 'luis99' }, messages, ...props }, global: { mocks: { route } } });
    mounted.push(wrapper);
    return wrapper;
};

describe('conversación privada', () => {
    let hidden = false;
    beforeEach(() => {
        vi.useFakeTimers();
        hidden = false;
        Object.defineProperty(document, 'hidden', { configurable: true, get: () => hidden });
        globalThis.route = route;
        reload.mockClear();
        post.mockClear();
    });
    afterEach(() => {
        mounted.splice(0).forEach((w) => w.unmount());
        vi.useRealTimers();
    });

    it('GAP-096 el botón Enviar usa el lima de la acción principal, no bg-live', () => {
        const btn = mountPage().find('[data-testid=message-send]');
        expect(btn.classes()).toContain('bg-action');
        expect(btn.classes()).not.toContain('bg-live');
    });

    it('CAP10_F02_AC03 muestra los mensajes en el orden recibido y marca los propios', () => {
        const wrapper = mountPage();

        const items = wrapper.findAll('[data-testid=message]');
        expect(items.map((i) => i.attributes('data-mine'))).toEqual(['true', 'false']);
        expect(items[0].classes()).toContain('justify-end');
        expect(items[1].classes()).toContain('justify-start');
    });

    it('el texto se escapa: el HTML del mensaje se ve como texto y no se interpreta', () => {
        const wrapper = mountPage();

        expect(wrapper.find('[data-testid=messages] script').exists()).toBe(false);
        expect(wrapper.find('[data-testid=messages] b').exists()).toBe(false);
        expect(wrapper.findAll('[data-testid=message-body]').map((p) => p.text())).toEqual(['hola <b>Luis</b>', '<script>alert(1)</script>']);
    });

    it('una conversación vacía invita a saludar', () => {
        const wrapper = mountPage({ messages: [] });

        expect(wrapper.get('[data-testid=messages-empty]').exists()).toBe(true);
    });

    it('enviar publica en POST /mensajes/{nick} con el cuerpo', async () => {
        const wrapper = mountPage();
        await wrapper.get('[data-testid=message-input]').setValue('hola de nuevo');

        await wrapper.get('form').trigger('submit');

        expect(post).toHaveBeenCalledTimes(1);
        expect(post.mock.calls[0][0]).toBe('/messages.store/luis99');
        expect(formState.body).toBe('hola de nuevo');
    });

    it('no deja enviar un mensaje vacío o solo con espacios', async () => {
        const wrapper = mountPage();
        const button = wrapper.get('[data-testid=message-send]');

        expect(button.attributes('disabled')).toBeDefined();
        await wrapper.get('[data-testid=message-input]').setValue('   ');
        expect(button.attributes('disabled')).toBeDefined();
        await wrapper.get('[data-testid=message-input]').setValue('hola');
        expect(button.attributes('disabled')).toBeUndefined();
    });

    it('limita el texto a 500 caracteres y muestra el contador', async () => {
        const wrapper = mountPage();

        expect(wrapper.get('[data-testid=message-input]').attributes('maxlength')).toBe('500');
        await wrapper.get('[data-testid=message-input]').setValue('hola');
        expect(wrapper.get('[data-testid=message-count]').text()).toBe('4/500');
    });

    it('muestra el error de validación del servidor', async () => {
        const wrapper = mountPage();
        formState.errors = { body: 'Un mensaje tiene como máximo 500 caracteres' };
        await flushPromises();

        expect(wrapper.get('[data-error=body]').text()).toBe('Un mensaje tiene como máximo 500 caracteres');
    });

    describe('sondeo', () => {
        it('refresca solo los mensajes cada 20 s (≤ 30 s) mientras la pestaña está visible', async () => {
            const wrapper = mountPage();

            await vi.advanceTimersByTimeAsync(19_999);
            expect(reload).not.toHaveBeenCalled();
            await vi.advanceTimersByTimeAsync(1);

            expect(reload).toHaveBeenCalledTimes(1);
            expect(reload.mock.calls[0][0]).toMatchObject({ only: ['messages'] });
            wrapper.unmount();
        });

        it('con la pestaña oculta no refresca', async () => {
            const wrapper = mountPage();
            hidden = true;

            await vi.advanceTimersByTimeAsync(60_000);

            expect(reload).not.toHaveBeenCalled();
            wrapper.unmount();
        });

        it('al volver a mostrar la pestaña refresca enseguida', async () => {
            const wrapper = mountPage();
            hidden = true;
            await vi.advanceTimersByTimeAsync(60_000);

            hidden = false;
            document.dispatchEvent(new Event('visibilitychange'));

            expect(reload).toHaveBeenCalledTimes(1);
            wrapper.unmount();
        });

        it('al desmontar deja de refrescar', async () => {
            const wrapper = mountPage();
            wrapper.unmount();

            await vi.advanceTimersByTimeAsync(60_000);
            document.dispatchEvent(new Event('visibilitychange'));

            expect(reload).not.toHaveBeenCalled();
        });
    });
});

describe('v0.6/34 chat como el diseño', () => {
    it('CAP23 tocar una respuesta rápida la envía', async () => {
        globalThis.route = route;
        const w = mountPage();
        const quicks = w.findAll('[data-testid=quick]');
        expect(quicks.map((q) => q.text())).toEqual(['¡GG!', '¿Revancha?', 'Buen mazo']);
        await quicks[0].trigger('click');
        expect(routerPost).toHaveBeenCalledWith('/messages.store/luis99', { body: '¡GG!' }, expect.anything());
    });

    it('CAP23 la carta compartida se ve como carta y compartir envía solo el slug', async () => {
        globalThis.route = route;
        const card = { slug: 'ibai', name: 'Ibai', category: 'streamer', rarity: 'rara', cost: 3, atk: 2, hp: 3, text: '' };
        const w = mountPage({ messages: [{ id: 3, mine: false, kind: 'card', body: 'Ibai', card, challenge: null, created_at: '2026-11-29T10:00:00Z' }], myCards: [card] });
        expect(w.find('[data-testid=message-card] .pcard').exists()).toBe(true);
        await w.get('[data-testid=share-card]').trigger('click');
        await w.get('[data-testid=pick-card]').trigger('click');
        expect(routerPost).toHaveBeenCalledWith('/messages.card/luis99', { card: 'ibai' }, expect.anything());
    });

    it('CAP23 el reto en el chat se acepta con ACEPTAR', async () => {
        globalThis.route = route;
        const w = mountPage({ messages: [{ id: 4, mine: false, kind: 'challenge', body: 'Te reta a una partida', card: null, challenge: { invitationId: 9, status: 'pending', canRespond: true }, created_at: '2026-11-29T10:00:00Z' }] });
        await w.get('[data-testid=challenge-accept]').trigger('click');
        expect(acceptMock).toHaveBeenCalledWith(9);
    });
});

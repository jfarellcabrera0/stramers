// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';

vi.mock('@inertiajs/vue3', () => ({ usePage: () => ({ props: { auth: { user: { id: 7 } } } }) }));
vi.mock('@/echo', () => ({ getEcho: () => null }));

import InvitationNotice from '../InvitationNotice.vue';
import { invitations, resetInvitations, subscribe } from '../useInvitations';

/** Echo falso: guarda los oyentes por canal y evento (Reverb real queda para la prueba manual con dos navegadores). */
const fakeEcho = () => {
    const listeners = {};
    return {
        listeners,
        leave: vi.fn(),
        private: vi.fn((name) => ({
            listen(event, fn) {
                listeners[`${name}|${event}`] = fn;
                return this;
            },
        })),
    };
};

describe('InvitationNotice', () => {
    beforeEach(() => resetInvitations());

    it('CAP18_F01_AC01 la invitación recibida por el canal privado aparece sin recargar, con Aceptar y Rechazar', async () => {
        const echo = fakeEcho();
        const w = mount(InvitationNotice);
        subscribe(7, echo);
        expect(echo.private).toHaveBeenCalledWith('player.7');
        expect(w.find('[data-testid=invitations]').exists()).toBe(false);

        echo.listeners['player.7|.InvitationReceived']({ invitationId: 3, fromNick: 'Ana_TV', expiresAt: new Date(Date.now() + 120000).toISOString() });
        await nextTick();

        expect(w.get('[data-testid=invitation-text]').text()).toBe('Ana_TV te invita a una partida');
        expect(w.get('[data-testid=invitation-accept]').text()).toBe('Aceptar');
        expect(w.get('[data-testid=invitation-decline]').text()).toBe('Rechazar');
        expect(w.get('[data-testid=invitation-accept]').classes()).toContain('min-h-[44px]');
        expect(w.get('[data-testid=invitation-decline]').classes()).toContain('min-h-[44px]');
    });

    it('CAP18_F01_AC01 no duplica la suscripción ni la invitación y Rechazar la oculta', async () => {
        const echo = fakeEcho();
        const w = mount(InvitationNotice);
        subscribe(7, echo);
        subscribe(7, echo);
        expect(echo.private).toHaveBeenCalledTimes(1);

        const payload = { invitationId: 3, fromNick: 'Ana_TV', expiresAt: new Date(Date.now() + 120000).toISOString() };
        echo.listeners['player.7|.InvitationReceived'](payload);
        echo.listeners['player.7|.InvitationReceived'](payload);
        await nextTick();
        expect(invitations).toHaveLength(1);

        await w.get('[data-testid=invitation-decline]').trigger('click');
        expect(w.find('[data-testid=invitation]').exists()).toBe(false);
    });

    it('CAP18_F01_AC01 el aviso desaparece al caducar', async () => {
        vi.useFakeTimers();
        const echo = fakeEcho();
        const w = mount(InvitationNotice);
        subscribe(7, echo);
        echo.listeners['player.7|.InvitationReceived']({ invitationId: 4, fromNick: 'Ana_TV', expiresAt: new Date(Date.now() + 120000).toISOString() });
        await nextTick();
        expect(w.find('[data-testid=invitation]').exists()).toBe(true);

        vi.advanceTimersByTime(120001);
        await nextTick();
        expect(w.find('[data-testid=invitation]').exists()).toBe(false);
        vi.useRealTimers();
    });
});

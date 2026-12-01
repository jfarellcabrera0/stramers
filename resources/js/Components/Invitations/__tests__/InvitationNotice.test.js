// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';

const navigate = {};
const visit = vi.fn();
let sharedProps = {};
vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({ props: { auth: { user: { id: 7 } }, ...sharedProps } }),
    router: { on: (event, fn) => (navigate[event] = fn), visit: (url) => visit(url) },
}));
const discardEcho = vi.fn();
const getEchoSpy = vi.fn(() => null);
vi.mock('@/echo', () => ({ getEcho: () => getEchoSpy(), discardEcho: () => discardEcho(), xsrfToken: () => 'tok' }));

import InvitationNotice from '../InvitationNotice.vue';
import { feedback, invitations, resetInvitations, sent, subscribe } from '../useInvitations';

/** Echo falso: guarda los oyentes por canal y evento (Reverb real queda para la prueba manual con dos navegadores). */
const fakeEcho = () => {
    const listeners = {};
    return {
        listeners,
        leave: vi.fn(),
        disconnect: vi.fn(),
        private: vi.fn((name) => ({
            listen(event, fn) {
                listeners[`${name}|${event}`] = fn;
                return this;
            },
        })),
    };
};

describe('InvitationNotice', () => {
    beforeEach(() => {
        resetInvitations();
        sharedProps = {};
        visit.mockClear();
        vi.unstubAllGlobals();
    });

    const stubFetch = (status, body) => {
        const fetchMock = vi.fn(async () => ({ status, json: async () => body }));
        vi.stubGlobal('fetch', fetchMock);

        return fetchMock;
    };
    const flush = async () => {
        await new Promise((r) => setTimeout(r, 0));
        await nextTick();
    };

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

    it('CAP18_F01_AC01 no duplica la suscripción ni la invitación', async () => {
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
    });

    it('CAP18_F01_AC02 Rechazar lo pide al servidor y oculta el aviso', async () => {
        const fetchMock = stubFetch(200, { ok: true });
        const echo = fakeEcho();
        const w = mount(InvitationNotice);
        subscribe(7, echo);
        echo.listeners['player.7|.InvitationReceived']({ invitationId: 3, fromNick: 'Ana_TV', expiresAt: new Date(Date.now() + 120000).toISOString() });
        await nextTick();

        await w.get('[data-testid=invitation-decline]').trigger('click');
        await flush();

        expect(fetchMock).toHaveBeenCalledWith('/invitaciones/3/rechazar', expect.objectContaining({ method: 'POST' }));
        expect(w.find('[data-testid=invitation]').exists()).toBe(false);
    });

    it('CAP18_F01_AC02 las pendientes de la prop compartida salen al cargar la página y se limpian al responder o caducar', async () => {
        sharedProps = {
            invitations: {
                received: [{ invitationId: 9, fromNick: 'Ana_TV', expiresAt: new Date(Date.now() + 120000).toISOString() }],
                sent: { invitationId: 10, toNick: 'luis99', expiresAt: new Date(Date.now() + 120000).toISOString() },
            },
        };
        const w = mount(InvitationNotice);
        expect(w.get('[data-testid=invitation-text]').text()).toBe('Ana_TV te invita a una partida');
        expect(w.get('[data-testid=invitation-sent-text]').text()).toBe('Esperando a luis99…');
        expect(w.get('[data-testid=invitation-cancel]').classes()).toContain('min-h-[44px]');

        // El servidor avisa de que la enviada se resolvió: desaparece
        const echo = fakeEcho();
        subscribe(7, echo);
        echo.listeners['player.7|.InvitationResolved']({ invitationId: 10, status: 'declined' });
        echo.listeners['player.7|.InvitationResolved']({ invitationId: 9, status: 'expired' });
        await nextTick();
        expect(sent.current).toBeNull();
        expect(invitations).toHaveLength(0);
        expect(w.find('[data-testid=invitations]').exists()).toBe(false);
    });

    it('CAP18_F01_AC02 Cancelar la enviada llama al servidor', async () => {
        const fetchMock = stubFetch(200, { ok: true });
        sharedProps = { invitations: { received: [], sent: { invitationId: 10, toNick: 'luis99', expiresAt: new Date(Date.now() + 120000).toISOString() } } };
        const w = mount(InvitationNotice);

        await w.get('[data-testid=invitation-cancel]').trigger('click');
        await flush();

        expect(fetchMock).toHaveBeenCalledWith('/invitaciones/10/cancelar', expect.objectContaining({ method: 'POST' }));
        expect(sent.current).toBeNull();
    });

    it('CAP18_F01_AC04 Aceptar entra en la partida y el aviso MatchStarted lleva al otro navegador a ella', async () => {
        const fetchMock = stubFetch(200, { matchId: 42 });
        sharedProps = { invitations: { received: [{ invitationId: 9, fromNick: 'Ana_TV', expiresAt: new Date(Date.now() + 120000).toISOString() }], sent: null } };
        const w = mount(InvitationNotice);
        expect(w.get('[data-testid=invitation-accept]').attributes('disabled')).toBeUndefined();

        await w.get('[data-testid=invitation-accept]').trigger('click');
        await flush();
        expect(fetchMock).toHaveBeenCalledWith('/invitaciones/9/aceptar', expect.objectContaining({ method: 'POST' }));
        expect(visit).toHaveBeenCalledWith('/partidas/42');

        const echo = fakeEcho();
        subscribe(7, echo);
        sent.current = { invitationId: 11, toNick: 'x', expiresAt: new Date(Date.now() + 1000).toISOString() };
        echo.listeners['player.7|.MatchStarted']({ matchId: 77 });
        expect(visit).toHaveBeenCalledWith('/partidas/77');
        expect(sent.current).toBeNull();
    });

    it.each([
        [409, { error: 'invitation_blocked', message: 'Ya estás en una partida' }, 'Ya estás en una partida'],
        [423, { error: 'invitation_busy', message: 'Hay otra partida iniciándose. Inténtalo de nuevo.' }, 'Hay otra partida iniciándose. Inténtalo de nuevo.'],
        [503, { error: 'engine_unavailable', message: 'No se ha podido crear la partida. Inténtalo de nuevo.' }, 'No se ha podido crear la partida. Inténtalo de nuevo.'],
    ])('CAP18_F01_AC04 con %i la invitación sigue pendiente: se explica y se puede reintentar', async (status, body, message) => {
        stubFetch(status, body);
        sharedProps = { invitations: { received: [{ invitationId: 9, fromNick: 'Ana_TV', expiresAt: new Date(Date.now() + 120000).toISOString() }], sent: null } };
        const w = mount(InvitationNotice);

        await w.get('[data-testid=invitation-accept]').trigger('click');
        await flush();

        expect(invitations).toHaveLength(1);
        expect(feedback.message).toBe(message);
        expect(w.get('[data-testid=invitation-accept]').attributes('disabled')).toBeUndefined();
    });

    it.each([404, 419, 429, 500])('CAP18_F01_AC02 con %i muestra un texto fijo en español, nunca el del servidor', async (status) => {
        stubFetch(status, { message: 'No query results for model [App\\Models\\MatchInvitation] 5' });
        sharedProps = { invitations: { received: [{ invitationId: 9, fromNick: 'Ana_TV', expiresAt: new Date(Date.now() + 120000).toISOString() }], sent: null } };
        const w = mount(InvitationNotice);

        await w.get('[data-testid=invitation-decline]').trigger('click');
        await flush();

        expect(feedback.message).toMatch(/^La invitación ya no está disponible$|^No se ha podido completar\. Inténtalo de nuevo\.$/);
        expect(invitations).toHaveLength(status === 404 ? 0 : 1);
    });

    it('CAP18_F01_AC02 si el servidor responde 409 se muestra el motivo y se limpia el aviso', async () => {
        stubFetch(409, { error: 'invitation_unavailable', message: 'La invitación ha caducado' });
        sharedProps = { invitations: { received: [{ invitationId: 9, fromNick: 'Ana_TV', expiresAt: new Date(Date.now() + 120000).toISOString() }], sent: null } };
        const w = mount(InvitationNotice);

        await w.get('[data-testid=invitation-accept]').trigger('click');
        await flush();

        expect(visit).not.toHaveBeenCalled();
        expect(invitations).toHaveLength(0);
        expect(feedback.message).toBe('La invitación ha caducado');
        expect(w.get('[data-testid=invitation-feedback]').text()).toBe('La invitación ha caducado');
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

    it('CAP18_F01_AC01 al cerrar sesión (visita de Inertia sin usuario) se desconecta, se descarta Echo y se borran los avisos', async () => {
        const echo = fakeEcho();
        const w = mount(InvitationNotice);
        subscribe(7, echo);
        echo.listeners['player.7|.InvitationReceived']({ invitationId: 5, fromNick: 'Ana_TV', expiresAt: new Date(Date.now() + 120000).toISOString() });
        await nextTick();
        expect(w.find('[data-testid=invitation]').exists()).toBe(true);

        navigate.navigate({ detail: { page: { props: { auth: { user: null } } } } });
        await nextTick();

        expect(echo.leave).toHaveBeenCalledWith('player.7');
        expect(echo.disconnect).toHaveBeenCalledTimes(1);
        expect(discardEcho).toHaveBeenCalled();
        expect(invitations).toHaveLength(0);
        expect(w.find('[data-testid=invitation]').exists()).toBe(false);
    });

    it('CAP18_F01_AC01 si entra otro jugador, deja el canal del anterior y escucha el suyo', () => {
        const echo = fakeEcho();
        subscribe(7, echo);
        navigate.navigate({ detail: { page: { props: { auth: { user: { id: 8 } } } } } });
        expect(echo.leave).toHaveBeenCalledWith('player.7');

        const echo2 = fakeEcho();
        subscribe(8, echo2);
        expect(echo2.private).toHaveBeenCalledWith('player.8');
    });

    it('CAP18_F01_AC01 sin usuario no se crea ninguna conexión', () => {
        getEchoSpy.mockClear();
        subscribe(undefined, undefined);
        subscribe(null, undefined);
        expect(getEchoSpy).not.toHaveBeenCalled();
        expect(invitations).toHaveLength(0);
    });
});

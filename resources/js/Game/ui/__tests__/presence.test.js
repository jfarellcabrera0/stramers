// @vitest-environment happy-dom
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h } from 'vue';
import { clock, HEARTBEAT_MS, usePresence } from '../usePresence.js';

afterEach(() => vi.useRealTimers());

/** Echo falso: guarda los oyentes y deja emitirlos (Reverb real queda para la prueba manual con dos navegadores). */
function fakeEcho() {
    const listeners = {};
    const channel = {
        listen: vi.fn((event, fn) => { listeners[event] = fn; return channel; }),
        stopListening: vi.fn((event) => delete listeners[event]),
    };

    return { listeners, channel, private: vi.fn(() => channel), emit: (message) => listeners['.RivalPresenceChanged']?.(message), advance: (message) => listeners['.MatchAdvanced']?.(message) };
}

function setup({ beat = vi.fn().mockResolvedValue({ active: true, returned: false }), initialAway = null, enabled = true, echo = fakeEcho() } = {}) {
    const resync = vi.fn().mockResolvedValue();
    let api;
    const wrapper = mount(defineComponent({
        setup() {
            api = usePresence({ beat, echo, userId: 7, matchId: 5, initialAway, resync, enabled });

            return () => h('div');
        },
    }));

    return { api, wrapper, beat, resync, echo };
}

describe('latido y aviso de rival desconectado (CAP18-F02-AC06)', () => {
    it('CAP18_F02_AC06 late al montar y cada 15 s, y deja de latir al salir', async () => {
        vi.useFakeTimers();
        const { wrapper, beat } = setup();
        await flushPromises();
        expect(beat).toHaveBeenCalledTimes(1);

        await vi.advanceTimersByTimeAsync(HEARTBEAT_MS * 2);
        expect(beat).toHaveBeenCalledTimes(3);

        wrapper.unmount();
        await vi.advanceTimersByTimeAsync(HEARTBEAT_MS * 2);
        expect(beat).toHaveBeenCalledTimes(3);
    });

    it('CAP18_F02_AC06 al volver de segundo plano late enseguida', async () => {
        vi.useFakeTimers();
        const { beat } = setup();
        await flushPromises();
        beat.mockClear();

        document.dispatchEvent(new Event('visibilitychange'));
        await flushPromises();
        expect(beat).toHaveBeenCalledTimes(1);
    });

    it('CAP18_F02_AC06 sin partida entre amigos no late ni escucha', async () => {
        vi.useFakeTimers();
        const { beat, echo } = setup({ enabled: false });
        await vi.advanceTimersByTimeAsync(HEARTBEAT_MS * 2);

        expect(beat).not.toHaveBeenCalled();
        expect(echo.private).not.toHaveBeenCalled();
    });

    it('CAP18_F02_AC06 muestra «Esperando» con cuenta atrás al llegar el aviso y lo quita al volver el rival', async () => {
        vi.useFakeTimers();
        const { api, echo } = setup();
        expect(echo.private).toHaveBeenCalledWith('player.7');
        expect(api.away.value).toBeNull();

        echo.emit({ matchId: 5, away: true, secondsLeft: 105 });
        expect(api.away.value).toEqual({ secondsLeft: 105 });
        expect(clock(api.away.value.secondsLeft)).toBe('1:45');
        await vi.advanceTimersByTimeAsync(5000);
        expect(api.away.value.secondsLeft).toBe(100);

        echo.emit({ matchId: 5, away: false, secondsLeft: 0 });
        expect(api.away.value).toBeNull();
    });

    it('CAP18_F02_AC06 ignora los avisos de otra partida y arranca con el aviso de la página al recargar', () => {
        const { api, echo } = setup({ initialAway: { secondsLeft: 60 } });
        expect(api.away.value).toEqual({ secondsLeft: 60 });

        echo.emit({ matchId: 99, away: false, secondsLeft: 0 });
        expect(api.away.value).toEqual({ secondsLeft: 60 });
    });

    it('CAP18_F02_AC06 si el servidor dice que ya no está en curso o que acabo de volver, se resincroniza', async () => {
        const beat = vi.fn().mockResolvedValueOnce({ active: true, returned: false }).mockResolvedValueOnce({ active: true, returned: true }).mockResolvedValueOnce({ active: false, returned: false });
        vi.useFakeTimers();
        const { resync } = setup({ beat });
        await flushPromises();
        expect(resync).not.toHaveBeenCalled();

        await vi.advanceTimersByTimeAsync(HEARTBEAT_MS);
        expect(resync).toHaveBeenCalledTimes(1);
        await vi.advanceTimersByTimeAsync(HEARTBEAT_MS);
        expect(resync).toHaveBeenCalledTimes(2);
    });

    it('CAP18_F02_AC06 un fallo de red o el límite de frecuencia no rompe el latido', async () => {
        vi.useFakeTimers();
        const beat = vi.fn().mockRejectedValueOnce(new Error('429')).mockResolvedValue({ active: true, returned: false });
        const { resync } = setup({ beat });
        await flushPromises();
        await vi.advanceTimersByTimeAsync(HEARTBEAT_MS);

        expect(beat).toHaveBeenCalledTimes(2);
        expect(resync).not.toHaveBeenCalled();
    });

    it('CAP18_F02_AC06 cualquier MatchAdvanced de esta partida quita el aviso (el de otra partida no)', () => {
        const { api, echo } = setup({ initialAway: { secondsLeft: 60 } });

        echo.advance({ matchId: 99, seq: 3 });
        expect(api.away.value).toEqual({ secondsLeft: 60 });
        echo.advance({ matchId: 5, seq: 3 });
        expect(api.away.value).toBeNull();
    });

    it('CAP18_F02_AC06 al llegar la cuenta a 0 el aviso desaparece y se pide el estado', async () => {
        vi.useFakeTimers();
        const { api, resync } = setup({ initialAway: { secondsLeft: 3 } });

        await vi.advanceTimersByTimeAsync(2000);
        expect(api.away.value).toEqual({ secondsLeft: 1 });
        const before = resync.mock.calls.length;
        await vi.advanceTimersByTimeAsync(1000);
        expect(api.away.value).toBeNull();
        expect(resync.mock.calls.length).toBe(before + 1);
    });

    it('CAP18_F02_AC06 clock da m:ss', () => {
        expect(clock(120)).toBe('2:00');
        expect(clock(9)).toBe('0:09');
        expect(clock(0)).toBe('0:00');
    });
});

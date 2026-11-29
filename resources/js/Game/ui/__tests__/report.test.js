import { effectScope, nextTick, shallowRef } from 'vue';
import { describe, expect, it, vi } from 'vitest';
import { useMatchReport } from '../useMatchReport.js';

/** Monta el informe de una partida con un estado simulado y un envío espía. */
function setup(initial = { over: null, turn: 1, seed: 99 }) {
    const state = shallowRef(initial);
    const send = vi.fn().mockResolvedValue({});
    const scope = effectScope();
    scope.run(() => useMatchReport({ state, deckId: 7, send }));

    return { state, send, scope };
}

describe('historial de partidas', () => {
    it('CAP08_F02_AC02 una partida abandonada sin terminar no envía nada', async () => {
        const { state, send, scope } = setup();

        state.value = { over: null, turn: 8, seed: 99 }; // la partida avanza pero no termina
        await nextTick();
        scope.stop(); // el jugador sale de la pantalla

        expect(send).not.toHaveBeenCalled();
    });

    it('CAP08_F02_AC01 al terminar envía el resultado, los turnos, la semilla y el mazo', async () => {
        const { state, send } = setup();

        state.value = { over: 'lose', turn: 14, seed: 99 };
        await nextTick();

        expect(send).toHaveBeenCalledTimes(1);
        expect(send).toHaveBeenCalledWith({ result: 'lose', turns: 14, seed: 99, deck_id: 7 });
    });

    it('CAP08_F02_AC01 una partida terminada se envía una sola vez', async () => {
        const { state, send } = setup();

        state.value = { over: 'win', turn: 12, seed: 99 };
        await nextTick();
        state.value = { over: 'win', turn: 12, seed: 99 }; // el estado se vuelve a asignar
        await nextTick();

        expect(send).toHaveBeenCalledTimes(1);
    });

    it('CAP08_F02_AC01 la partida siguiente (otra semilla) se envía de nuevo', async () => {
        const { state, send } = setup();

        state.value = { over: 'win', turn: 12, seed: 99 };
        await nextTick();
        state.value = { over: null, turn: 1, seed: 100 };
        await nextTick();
        state.value = { over: 'draw', turn: 30, seed: 100 };
        await nextTick();

        expect(send).toHaveBeenCalledTimes(2);
        expect(send).toHaveBeenLastCalledWith({ result: 'draw', turns: 30, seed: 100, deck_id: 7 });
    });

    it('un fallo al enviar no rompe la partida', async () => {
        const state = shallowRef({ over: null, turn: 1, seed: 5 });
        const send = vi.fn().mockRejectedValue(new Error('sin red'));
        effectScope().run(() => useMatchReport({ state, deckId: 7, send }));

        state.value = { over: 'win', turn: 9, seed: 5 };
        await nextTick();

        expect(send).toHaveBeenCalledTimes(1);
    });

    it('las partidas de más de 200 turnos se registran con 200', async () => {
        const { state, send } = setup();

        state.value = { over: 'draw', turn: 250, seed: 99 };
        await nextTick();

        expect(send).toHaveBeenCalledWith(expect.objectContaining({ turns: 200 }));
    });
});

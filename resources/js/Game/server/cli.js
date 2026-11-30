// Motor de combate en el servidor (ADR-0006, OT-008): lee un JSON por la entrada estándar y escribe otro por
// la salida estándar. Laravel lo lanza en cada acción. Sin Vite: solo importa `engine/` y `ai/`.
//
//   { op: 'create', snapshot, playerDeck, difficulty, seed }  -> { state, events, view, legalActions, over }
//   { op: 'act', snapshot, state, action, difficulty }        -> { state, events, view, legalActions, over, stats? }
//                                                              | { error: 'illegal_action' | 'match_over' }
//   { op: 'view', snapshot, state }                           -> { state, events: [], view, legalActions, over, stats? }
// `stats` solo viene cuando la partida ha terminado (`over` no es null).
// `state` se guarda sin el catálogo; `view` y `events` ya vienen filtrados para el canal 0 (el jugador).
import { isDeepStrictEqual } from 'node:util';
import { chooseAction } from '../ai/index.js';
import {
    applyAction, buildCardIndex, buildRandomDeck, createMatch, deriveSeed, eventSlugs, filterEvents, legalActionsFor, unprogrammedSlugs, viewFor,
} from '../engine/index.js';
import { newTally, statsOf, track } from '../engine/stats.js';

const PLAYER = 0;
const MAX_AI_ACTIONS = 200;

/** El estado que se guarda: sin catálogo ni lo que se reconstruye desde él. */
function dehydrate(state) {
    const { cards, unprogrammed, initialEvents, ...rest } = state;

    return rest;
}

const hydrate = (stored, snapshot) => ({ ...stored, cards: buildCardIndex(snapshot), unprogrammed: unprogrammedSlugs(snapshot), initialEvents: [] });

/**
 * `tally` es el acumulador de estadísticas (engine/stats.js): se guarda dentro del estado, en el servidor, y nunca sale
 * en `view`, `events` ni `legalActions`. `stats` solo se devuelve a Laravel, que no lo reenvía al navegador.
 */
function respond(state, events, tally) {
    const visible = filterEvents(events, PLAYER);

    return {
        state: { ...dehydrate(state), tally },
        events: visible,
        view: viewFor(state, PLAYER, eventSlugs(visible)),
        legalActions: state.over ? [] : legalActionsFor(state, PLAYER),
        over: state.over,
        ...(state.over ? { stats: statsOf(tally, state) } : {}),
    };
}

/** Juega el turno completo de la IA (canal 1) hasta que pasa el turno o termina la partida. */
function playAiTurn(state, difficulty, previous) {
    const events = [];
    let current = state;
    let tally = previous;
    for (let guard = 0; guard < MAX_AI_ACTIONS && !current.over && current.cur !== PLAYER; guard++) {
        const result = applyAction(current, chooseAction(current, { difficulty }));
        current = result.state;
        events.push(...result.events);
        tally = track(tally, current, result.events);
    }

    return { state: current, events, tally };
}

function create({ snapshot, playerDeck, difficulty, seed }) {
    // `seed` es la cadena hexadecimal de 128 bits del servidor (CAP11-F01-AC14); el mazo de la IA sale de ella.
    const state = createMatch({ cards: snapshot, playerDeck, aiDeck: buildRandomDeck(snapshot, deriveSeed(seed, 2)), seed });
    const events = [...state.initialEvents];
    const ai = playAiTurn(state, difficulty, newTally(state));

    return respond(ai.state, [...events, ...ai.events], ai.tally);
}

function act({ snapshot, state: stored, action, difficulty }) {
    const state = hydrate(stored, snapshot);
    if (state.over) return { error: 'match_over' };
    if (state.cur !== PLAYER) return { error: 'illegal_action' };

    // Solo se aplica lo que el motor ofrece como legal: nada de objetivos de más ni claves que el motor ignoraría.
    if (!legalActionsFor(state, PLAYER).some((legal) => isDeepStrictEqual(legal, action))) return { error: 'illegal_action' };

    // Se muestrea también el estado de partida de entrada: así una partida sin acumulador (o con la mesa montada) parte de lo real.
    const before = track(stored.tally, state, []);
    let result;
    try {
        result = applyAction(state, action);
    } catch {
        return { error: 'illegal_action' };
    }
    const ai = playAiTurn(result.state, difficulty, track(before, result.state, result.events));

    return respond(ai.state, [...result.events, ...ai.events], ai.tally);
}

/** Estado visible y acciones legales de un estado guardado, sin aplicar nada (los tests montan mesas con ella). */
const view = ({ snapshot, state: stored }) => respond(hydrate(stored, snapshot), [], track(stored.tally, hydrate(stored, snapshot), []));

async function main() {
    let input = '';
    for await (const chunk of process.stdin) input += chunk;
    const request = JSON.parse(input);
    const handlers = { create, act, view };
    if (!handlers[request.op]) throw new Error(`Operación desconocida: ${request.op}`);
    process.stdout.write(JSON.stringify(handlers[request.op](request)));
}

main().catch((error) => {
    process.stderr.write(`${error.stack ?? error}\n`);
    process.exit(1);
});

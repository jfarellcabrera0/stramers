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
    applyAction, buildCardIndex, buildRandomDeck, createMatch, eventSlugs, filterEvents, legalActionsFor, unprogrammedSlugs, viewFor,
} from '../engine/index.js';

const PLAYER = 0;
const MAX_AI_ACTIONS = 200;

/** El estado que se guarda: sin catálogo ni lo que se reconstruye desde él. */
function dehydrate(state) {
    const { cards, unprogrammed, initialEvents, ...rest } = state;

    return rest;
}

const hydrate = (stored, snapshot) => ({ ...stored, cards: buildCardIndex(snapshot), unprogrammed: unprogrammedSlugs(snapshot), initialEvents: [] });

/** Estadísticas de la partida terminada, a partir del estado del motor (nunca del navegador). v0.2/13 añade el resto. */
const statsOf = (state) => ({ cardsPlayed: state.channels[PLAYER].played.slice() });

function respond(state, events) {
    const visible = filterEvents(events, PLAYER);

    return {
        state: dehydrate(state),
        events: visible,
        view: viewFor(state, PLAYER, eventSlugs(visible)),
        legalActions: state.over ? [] : legalActionsFor(state, PLAYER),
        over: state.over,
        ...(state.over ? { stats: statsOf(state) } : {}),
    };
}

/** Juega el turno completo de la IA (canal 1) hasta que pasa el turno o termina la partida. */
function playAiTurn(state, difficulty) {
    const events = [];
    let current = state;
    for (let guard = 0; guard < MAX_AI_ACTIONS && !current.over && current.cur !== PLAYER; guard++) {
        const result = applyAction(current, chooseAction(current, { difficulty }));
        current = result.state;
        events.push(...result.events);
    }

    return { state: current, events };
}

function create({ snapshot, playerDeck, difficulty, seed }) {
    const rng = Number(seed) >>> 0;
    const state = createMatch({ cards: snapshot, playerDeck, aiDeck: buildRandomDeck(snapshot, rng + 2), seed: rng });
    const events = [...state.initialEvents];
    const ai = playAiTurn(state, difficulty);

    return respond(ai.state, [...events, ...ai.events]);
}

function act({ snapshot, state: stored, action, difficulty }) {
    const state = hydrate(stored, snapshot);
    if (state.over) return { error: 'match_over' };
    if (state.cur !== PLAYER) return { error: 'illegal_action' };

    // Solo se aplica lo que el motor ofrece como legal: nada de objetivos de más ni claves que el motor ignoraría.
    if (!legalActionsFor(state, PLAYER).some((legal) => isDeepStrictEqual(legal, action))) return { error: 'illegal_action' };

    let result;
    try {
        result = applyAction(state, action);
    } catch {
        return { error: 'illegal_action' };
    }
    const ai = playAiTurn(result.state, difficulty);

    return respond(ai.state, [...result.events, ...ai.events]);
}

/** Estado visible y acciones legales de un estado guardado, sin aplicar nada (los tests montan mesas con ella). */
const view = ({ snapshot, state: stored }) => respond(hydrate(stored, snapshot), []);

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

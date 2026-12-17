// Motor de combate en el servidor (ADR-0006, OT-008): lee un JSON por la entrada estándar y escribe otro por
// la salida estándar. Laravel lo lanza en cada acción. Sin Vite: solo importa `engine/` y `ai/`.
//
//   { op: 'create', snapshot, playerDeck, difficulty, seed }  -> { state, events, steps, view, legalActions, over, initialView? }
//   Si empieza la IA: `events` son los de montar la mesa, `initialView` el estado visible antes de su turno y `steps` sus acciones (CAP11-F01-AC16).
//   { op: 'act', snapshot, state, action, difficulty }        -> { state, events, steps, view, legalActions, over, stats? }
//                                                              | { error: 'illegal_action' | 'match_over' | 'not_your_turn' }
// Tutorial (v0.4/07): `create` con `tutorial: true` y `aiDeck` (mazos y semilla fijos; empieza el jugador) guarda `state.tutorialStep`; `act` solo
// acepta la acción del paso (si no, `illegal_action`), `legalActions` solo ofrece esa y la respuesta lleva `tutorial: { step, total, done }`.
//   { op: 'forfeit', snapshot, state, channel }               -> como `act` de una partida entre dos personas, con la derrota por abandono de `channel` (v0.3/09)
//   { op: 'view', snapshot, state }                         -> { state, events: [], steps: [], view, legalActions, over, stats? }
// Partida entre dos personas (ADR-0008, CAP18-F02): `create` con `decks: [mazo0, mazo1]` (los dos canales son humanos) en lugar de
// `playerDeck`; `act` y `view` con `channel` (el canal de quien pregunta: 0 por omisión). La respuesta es la del canal
// `channel` (events, view, legalActions y over desde su punto de vista; `over` de canal 1 invierte win y lose) más `rival`,
// con lo mismo para el otro canal (el servidor lo emite a ese jugador). Sin IA (`steps` vacío) ni `stats`.
// Una acción de quien no tiene el turno devuelve `{ error: 'not_your_turn' }` sin tocar nada. En la partida contra la IA el
// canal 0 nunca espera con la IA sin jugar, así que ese caso (antes 422 por estado incoherente) casi no se alcanza (GAP-043).
// `events` son los de la acción del jugador; `steps` lleva un `{ events, view }` por cada acción de la IA (CAP11-F01-AC15),
// cada `view` (estado visible) filtrado para el jugador como el final. `view` en la raíz es el estado visible tras el último paso.
// `stats` solo viene cuando la partida ha terminado (`over` no es null).
// `state` se guarda sin el catálogo; `view` y `events` ya vienen filtrados para el canal de quien actúa.
import { isDeepStrictEqual } from 'node:util';
import { chooseAction } from '../ai/index.js';
import {
    applyAction, applyActionAs, buildCardIndex, buildRandomDeck, createMatch, deriveSeed, eventSlugs, filterEvents, forfeitMatch, legalActionsFor, mirrorResult, NotYourTurn, unprogrammedSlugs, viewFor,
} from '../engine/index.js';
import { newTally, statsOf, track } from '../engine/stats.js';
import { advance, gateActions, isTutorial, stepAllows, tutorialInfo } from './tutorial.js';

const PLAYER = 0;
const MAX_AI_ACTIONS = 200;
/** Un canal válido y de una persona: nunca se muestra el estado ni se actúa en nombre de la IA. */
const isHumanChannel = (state, channel) => (channel === 0 || channel === 1) && !state.channels[channel].ai;
const isFriendMatch = (state) => state.channels.every((channel) => !channel.ai);

/** El estado que se guarda: sin catálogo ni lo que se reconstruye desde él. */
function dehydrate(state) {
    const { cards, unprogrammed, initialEvents, ...rest } = state;

    return rest;
}

const hydrate = (stored, snapshot) => ({ ...stored, cards: buildCardIndex(snapshot, stored.experiments ?? {}), unprogrammed: unprogrammedSlugs(snapshot), initialEvents: [] });

/**
 * `tally` es el acumulador de estadísticas (engine/stats.js): se guarda dentro del estado, en el servidor, y nunca sale
 * en `view`, `events` ni `legalActions`. `stats` solo se devuelve a Laravel, que no lo reenvía al navegador.
 * `viewer` es el canal para el que se filtra todo (0 en la partida contra la IA).
 */
function side(state, events, viewer, steps = []) {
    const visible = filterEvents(events, viewer);

    return {
        events: visible,
        steps,
        // `cards` cubre también las cartas citadas por los pasos: sin `view` en ellos (más de 64 KB) el navegador las necesita.
        view: viewFor(state, viewer, [...eventSlugs(visible), ...steps.flatMap((step) => eventSlugs(step.events))]),
        legalActions: state.over ? [] : isTutorial(state) ? gateActions(state, legalActionsFor(state, viewer)) : legalActionsFor(state, viewer),
        over: mirrorResult(state.over, viewer),
    };
}

function respond(state, events, tally, steps = [], viewer = PLAYER) {
    const response = {
        state: { ...dehydrate(state), tally },
        ...side(state, events, viewer, steps),
        ...(state.over && !isFriendMatch(state) ? { stats: statsOf(tally, state) } : {}),
        ...(isTutorial(state) ? { tutorial: tutorialInfo(state) } : {}),
    };
    if (isFriendMatch(state)) {
        const { events: rivalEvents, view: rivalView, legalActions, over } = side(state, events, 1 - viewer);
        response.rival = { events: rivalEvents, view: rivalView, legalActions, over };
    }

    return response;
}

/** Juega el turno completo de la IA hasta que pasa el turno o termina la partida. Un paso por acción (CAP11-F01-AC15). Si el canal que tiene el turno no es IA, no hace nada. */
function playAiTurn(state, difficulty, previous) {
    const events = [];
    const steps = [];
    let current = state;
    let tally = previous;
    for (let guard = 0; guard < MAX_AI_ACTIONS && !current.over && current.channels[current.cur].ai; guard++) {
        const result = applyAction(current, chooseAction(current, { difficulty }));
        current = result.state;
        events.push(...result.events);
        tally = track(tally, current, result.events);
        // Cada paso lleva lo que el jugador ve en ese momento: eventos filtrados y estado visible (nunca la mano de la IA).
        const visible = filterEvents(result.events, PLAYER);
        steps.push({ events: visible, view: viewFor(current, PLAYER, eventSlugs(visible)) });
    }

    return { state: current, events, steps, tally };
}

function createFriend({ snapshot, decks, seed, experiments }) {
    // Dos personas: ningún canal es IA y los dos mazos son los de cada jugador.
    const state = createMatch({ cards: snapshot, decks, humans: [0, 1], seed, experiments });

    return respond(state, state.initialEvents, null, [], PLAYER);
}

/** Tutorial: mazos y semilla fijos del servidor. Si no empieza el jugador, la semilla configurada no sirve (GAP-066): falla. */
function createTutorial({ snapshot, playerDeck, aiDeck, seed }) {
    const state = createMatch({ cards: snapshot, playerDeck, aiDeck, seed });
    if (state.cur !== PLAYER) throw new Error('La semilla del tutorial debe hacer empezar al jugador.');

    return respond({ ...state, tutorialStep: 0 }, state.initialEvents, newTally(state));
}

function create({ snapshot, playerDeck, aiDeck, decks, difficulty, seed, tutorial, experiments }) {
    if (tutorial) return createTutorial({ snapshot, playerDeck, aiDeck, seed });
    if (decks) return createFriend({ snapshot, decks, seed, experiments });
    // `seed` es la cadena hexadecimal de 128 bits del servidor (CAP11-F01-AC14); el mazo de la IA sale de ella.
    const state = createMatch({ cards: snapshot, playerDeck, aiDeck: buildRandomDeck(snapshot, deriveSeed(seed, 2), experiments), seed, experiments });
    const ai = playAiTurn(state, difficulty, newTally(state));
    if (ai.steps.length === 0) return respond(ai.state, state.initialEvents, ai.tally);

    // Empieza la IA (CAP11-F01-AC16, GAP-034): `events` son los de montar la mesa, `initialView` lo que el jugador ve antes de
    // su turno y `steps` sus acciones, como en cualquier respuesta. Todo filtrado para el jugador (nada de la mano ni el mazo de la IA).
    const opening = filterEvents(state.initialEvents, PLAYER);
    const response = respond(ai.state, state.initialEvents, ai.tally, ai.steps);
    response.initialView = viewFor(state, PLAYER, eventSlugs(opening));

    return response;
}

function act({ snapshot, state: stored, action, difficulty, channel = PLAYER }) {
    const state = hydrate(stored, snapshot);
    if (!isHumanChannel(state, channel)) return { error: 'illegal_action' };
    if (state.over) return { error: 'match_over' };
    // Solo actúa quien tiene el turno (CAP18-F02-AC03): la partida no cambia.
    if (state.cur !== channel) return { error: 'not_your_turn' };

    // Tutorial: solo la acción del paso actual, también aquí y no solo en lo que Laravel ofreció (CAP22-F01-AC02).
    if (isTutorial(state) && !stepAllows(state, action)) return { error: 'illegal_action' };

    // Solo se aplica lo que el motor ofrece como legal: nada de objetivos de más ni claves que el motor ignoraría.
    if (!legalActionsFor(state, channel).some((legal) => isDeepStrictEqual(legal, action))) return { error: 'illegal_action' };

    // Se muestrea también el estado de partida de entrada: así una partida sin acumulador (o con la mesa montada) parte de lo real.
    const friend = isFriendMatch(state);
    const before = friend ? null : track(stored.tally, state, []);
    let result;
    try {
        result = applyActionAs(state, channel, action);
    } catch (error) {
        return { error: error instanceof NotYourTurn ? 'not_your_turn' : 'illegal_action' };
    }
    if (friend) return respond(result.state, result.events, null, [], channel);
    const ai = playAiTurn(result.state, difficulty, track(before, result.state, result.events));

    return respond(isTutorial(state) ? advance(ai.state) : ai.state, result.events, ai.tally, ai.steps);
}

/** Estado visible y acciones legales de un estado guardado, sin aplicar nada (los tests montan mesas con ella). */
function view({ snapshot, state: stored, channel = PLAYER }) {
    const state = hydrate(stored, snapshot);
    if (!isHumanChannel(state, channel)) return { error: 'illegal_action' };

    return respond(state, [], isFriendMatch(state) ? null : track(stored.tally, state, []), [], channel);
}

/**
 * Abandono de una partida entre dos personas (CAP18-F02-AC06): `channel` es quien pierde. La respuesta es la del OTRO canal
 * (el que gana, a quien se avisa) más `rival` con la de quien abandona, que la recupera al volver.
 */
function forfeit({ snapshot, state: stored, channel }) {
    const state = hydrate(stored, snapshot);
    if (!isFriendMatch(state) || !isHumanChannel(state, channel)) return { error: 'illegal_action' };
    if (state.over) return { error: 'match_over' };
    const result = forfeitMatch(state, channel);

    return respond(result.state, result.events, null, [], 1 - channel);
}

async function main() {
    let input = '';
    for await (const chunk of process.stdin) input += chunk;
    const request = JSON.parse(input);
    const handlers = { create, act, view, forfeit };
    if (!handlers[request.op]) throw new Error(`Operación desconocida: ${request.op}`);
    process.stdout.write(JSON.stringify(handlers[request.op](request)));
}

main().catch((error) => {
    process.stderr.write(`${error.stack ?? error}\n`);
    process.exit(1);
});

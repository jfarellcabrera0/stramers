// Estado visible (ADR-0006): lo único de la partida que el servidor deja ver a un jugador.
// Nunca incluye la semilla, el estado del azar, el orden de los mazos ni la mano del rival.
import { legalActions } from './index.js';

const slugsIn = (units) => units.map((u) => u.id);

function channelView(channel, viewer) {
    const view = {
        index: channel.index,
        ai: channel.ai,
        viewers: channel.viewers,
        bits: channel.bits,
        maxBits: channel.maxBits,
        handCount: channel.hand.length,
        deckCount: channel.deck.length,
        board: channel.board,
        fallen: channel.fallen,
    };
    // Solo el dueño ve su mano.
    if (channel.index === viewer) view.hand = channel.hand;

    return view;
}

/** El resultado de la partida (`state.over`) es el del canal 0; para el canal 1 se invierte. */
export const mirrorResult = (result, channel) => (channel === 1 && result === 'win' ? 'lose' : channel === 1 && result === 'lose' ? 'win' : result);

/** Definiciones del catálogo (por slug) de las cartas de la lista que existen en el estado. */
export function cardDefsFor(state, slugs) {
    const out = {};
    for (const slug of slugs) if (slug && state.cards[slug]) out[slug] = state.cards[slug];

    return out;
}

/** Slugs a los que se refiere una lista de eventos. */
export const eventSlugs = (events) => events.flatMap((e) => [e.card, e.source].filter((x) => typeof x === 'string'));

/**
 * Estado visible del canal `channel`: su mano, las dos mesas, los contadores de cada canal y el turno.
 * `extraSlugs` añade las definiciones de cartas citadas por los eventos que acompañan al estado.
 */
export function viewFor(state, channel = 0, extraSlugs = []) {
    const stage = state.stage ?? null;
    const visible = state.channels.flatMap((ch) => [...slugsIn(ch.board), ...ch.fallen, ...(ch.index === channel ? slugsIn(ch.hand) : [])]);
    if (stage) visible.push(stage.slug);

    return {
        turn: state.turn,
        cur: state.cur,
        firstChannel: state.firstChannel,
        over: mirrorResult(state.over, channel),
        overReason: state.overReason,
        experiments: { stage: !!state.experiments?.stage },
        stage,
        channels: state.channels.map((ch) => channelView(ch, channel)),
        cards: cardDefsFor(state, [...visible, ...extraSlugs]),
    };
}

/**
 * Eventos que puede ver `channel`: lo que roba, quema o gana el rival (Slots de Millor) no dice qué carta es.
 * Lo demás (jugar, invocar, atacar...) es público.
 */
export function filterEvents(events, channel = 0) {
    return events.map((e) => {
        if (e.type === 'over') return { ...e, result: mirrorResult(e.result, channel) };
        if (e.channel === channel) return e;
        if (e.type === 'draw' || e.type === 'burn') return { ...e, card: null };
        if (e.type === 'effect' && 'gained' in e) return { ...e, gained: null };

        return e;
    });
}

/** Acciones legales del canal si tiene el turno, con sus objetivos. Vacío si no es su turno o ha terminado. */
export function legalActionsFor(state, channel = 0) {
    return state.cur === channel ? legalActions(state) : [];
}

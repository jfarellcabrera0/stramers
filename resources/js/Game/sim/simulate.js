// Simulación de equilibrio: la IA juega contra sí misma sin interfaz (equivalente a
// window.__stramers.simulate del prototipo). Sirve para comprobar que el port conserva el equilibrio.
import { chooseAction } from '../ai/index.js';
import { applyActionInPlace, buildRandomDeck, createMatch } from '../engine/index.js';
import { MAX_SIM_TURNS } from '../engine/constants.js';

/**
 * Juega una partida IA contra IA con la semilla dada. Devuelve el estado final.
 * `difficulties`: dificultad de cada canal [0, 1]; por defecto, normal en ambos.
 */
export function playOut(cards, seed, difficulties = ['normal', 'normal']) {
    const state = createMatch({
        cards,
        playerDeck: buildRandomDeck(cards, seed * 2 + 1),
        aiDeck: buildRandomDeck(cards, seed * 2 + 2),
        seed,
    });
    let guard = 0;
    while (!state.over && state.turn < MAX_SIM_TURNS && guard++ < 100000) {
        applyActionInPlace(state, chooseAction(state, { difficulty: difficulties[state.cur] }));
    }

    return state;
}

/**
 * @param {Array} cards catálogo
 * @param {{games?: number, seed?: number}} options
 */
export function simulate(cards, { games = 1000, seed = 1 } = {}) {
    let firstWins = 0;
    let decided = 0;
    let draws = 0;
    let capped = 0;
    let turns = 0;
    let grefg = 0;
    let combos = 0;
    const stats = {};
    const add = (id, key, won) => {
        const st = stats[id] || (stats[id] = { deckG: 0, deckW: 0, playG: 0, playW: 0 });
        st[`${key}G`]++;
        if (won) st[`${key}W`]++;
    };

    for (let g = 0; g < games; g++) {
        const state = playOut(cards, seed + g);
        const first = state.firstChannel;
        if (!state.over) {
            capped++;
            continue;
        }
        turns += state.turn;
        combos += state.combos;
        if (state.overReason === 'grefg') grefg++;
        if (state.over === 'draw') {
            draws++;
            continue;
        }
        const winner = state.over === 'win' ? 0 : 1;
        decided++;
        if (winner === first) firstWins++;
        state.channels.forEach((ch, i) => {
            new Set(ch.deckIds).forEach((id) => add(id, 'deck', i === winner));
            ch.played.forEach((id) => add(id, 'play', i === winner));
        });
    }

    return {
        games,
        decided,
        draws,
        capped,
        firstWinRate: firstWins / decided,
        avgTurns: turns / (games - capped),
        grefg,
        combos,
        stats,
    };
}

/**
 * Enfrenta la dificultad `subject` con `opponent` (CAP12-F01-AC03). El canal del sujeto alterna
 * con la semilla para que el lado no sesgue el resultado. winRate cuenta victorias del sujeto
 * sobre todas las partidas (las tablas cuentan como no victoria).
 */
export function simulateVersus(cards, { games = 1000, seed = 1, subject = 'normal', opponent = 'normal' } = {}) {
    let wins = 0;
    let draws = 0;
    let capped = 0;
    for (let g = 0; g < games; g++) {
        const side = g % 2;
        const difficulties = side === 0 ? [subject, opponent] : [opponent, subject];
        const state = playOut(cards, seed + g, difficulties);
        if (!state.over) capped++;
        else if (state.over === 'draw') draws++;
        else if ((state.over === 'win' ? 0 : 1) === side) wins++;
    }

    return { games, wins, draws, capped, winRate: wins / games };
}

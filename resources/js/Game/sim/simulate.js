// Simulación de equilibrio: la IA juega contra sí misma sin interfaz (equivalente a
// window.__stramers.simulate del prototipo). Sirve para comprobar que el port conserva el equilibrio.
import { chooseAction } from '../ai/index.js';
import { applyActionInPlace, buildRandomDeck, createMatch } from '../engine/index.js';
import { MAX_SIM_TURNS } from '../engine/constants.js';

/**
 * Juega una partida IA contra IA con la semilla dada. Devuelve el estado final.
 * `difficulties`: dificultad de cada canal [0, 1]; por defecto, normal en ambos.
 * `stage`: activa el experimento de escenarios (CAP19). `tally` recibe {played, replaced}: escenarios
 * jugados y escenarios echados por otro (un escenario nuevo siempre echa al anterior).
 */
export function playOut(cards, seed, difficulties = ['normal', 'normal'], { stage = false, tally = null } = {}) {
    const experiments = { stage };
    const state = createMatch({
        cards,
        experiments,
        playerDeck: buildRandomDeck(cards, seed * 2 + 1, experiments),
        aiDeck: buildRandomDeck(cards, seed * 2 + 2, experiments),
        seed,
    });
    let guard = 0;
    while (!state.over && state.turn < MAX_SIM_TURNS && guard++ < 100000) {
        const before = state.stage;
        applyActionInPlace(state, chooseAction(state, { difficulty: difficulties[state.cur] }));
        if (tally && state.stage && state.stage !== before) {
            tally.played++;
            if (before) tally.replaced++;
        }
    }

    return state;
}

/**
 * @param {Array} cards catálogo
 * @param {{games?: number, seed?: number, stage?: boolean}} options
 */
export function simulate(cards, { games = 1000, seed = 1, stage = false } = {}) {
    let stageGames = 0;
    let stageReplaced = 0;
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
        const tally = { played: 0, replaced: 0 };
        const state = playOut(cards, seed + g, ['normal', 'normal'], { stage, tally });
        const first = state.firstChannel;
        if (!state.over) {
            capped++;
            continue;
        }
        turns += state.turn;
        if (tally.played) stageGames++;
        stageReplaced += tally.replaced;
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
        stageGames,
        stageReplaced,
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

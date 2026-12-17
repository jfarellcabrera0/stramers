import { describe, expect, it } from 'vitest';
import { applyAction, createMatch } from '../index.js';
import { cards, giveTurn, PLAIN_DECK, setBoard, setHand } from './helpers.js';

const match = (stage, seed = 1) => createMatch({ cards, playerDeck: PLAIN_DECK, aiDeck: PLAIN_DECK, seed, experiments: { stage } });
const play = (state, handIndex = 0, targets = []) => applyAction(state, { type: 'play', handIndex, targets });
const pass = (state) => applyAction(state, { type: 'endTurn' }).state;

// Un escenario puesto a mano, de `owner`, y el turno en el rival para que el siguiente `endTurn` empiece el del otro.
function withStage(slug, owner, seed = 1) {
    const state = match(true, seed);
    state.stage = { slug, owner };

    return state;
}

describe('escenarios nuevos (CAP19-F01-AC05, CAP19-F02)', () => {
    it('CAP19_F01_AC05 La caída de los influencers: al empezar cada turno, el creador con más daño del canal que empieza recibe 1 (scope both)', () => {
        const state = withStage('caida', 0);
        state.cur = 0;
        const [small, big] = setBoard(state, 1, ['hottub', 'chungus']);
        const bigAtk = Math.max(small.atk, big.atk);
        const target = [small, big].find((u) => u.atk === bigAtk);
        const hp = target.hp;
        setBoard(state, 0, ['hottub']);

        // Empieza el turno del canal 1, que NO es el dueño: la regla vale para los dos.
        const next = pass(state);

        expect(next.cur).toBe(1);
        const hit = next.channels[1].board.find((u) => u.uid === target.uid);
        expect(hit.hp).toBe(hp - 1);
        const others = next.channels[1].board.filter((u) => u.uid !== target.uid);
        expect(others.every((u, i) => u.hp === [small, big].filter((x) => x.uid !== target.uid)[i].hp)).toBe(true);
    });

    it('CAP19_F01_AC05 La caída también golpea al dueño cuando empieza su turno', () => {
        const state = withStage('caida', 0);
        state.cur = 1;
        const [unit] = setBoard(state, 0, ['chungus']);
        const hp = unit.hp;

        const next = pass(state);

        expect(next.cur).toBe(0);
        expect(next.channels[0].board[0].hp).toBe(hp - 1);
    });

    it('CAP19_F01_AC05 Colaboración con gran marca: su dueño gana 1 bit extra en su turno y el rival no (scope owner)', () => {
        const state = withStage('colaboracion', 0);
        state.cur = 1;
        state.channels[0].maxBits = 3;
        state.channels[1].maxBits = 3;

        const mine = pass(state);
        expect(mine.cur).toBe(0);
        expect(mine.channels[0].bits).toBe(mine.channels[0].maxBits + 1);

        const theirs = pass(mine);
        expect(theirs.cur).toBe(1);
        expect(theirs.channels[1].bits).toBe(theirs.channels[1].maxBits);
    });

    it('CAP19_F01_AC05 La Velada del Año: los ataques entre creadores hacen +1 a los dos que se pegan (scope both)', () => {
        const run = (withVelada) => {
            const state = match(true);
            const me = state.cur;
            if (withVelada) state.stage = { slug: 'velada', owner: 1 - me }; // del rival: aplica igual a los dos
            const [a] = setBoard(state, me, ['chungus']);
            const [b] = setBoard(state, 1 - me, ['chungus']);
            const { events } = applyAction(state, { type: 'attack', attacker: a.uid, target: b.uid });
            const dmg = (uid) => events.filter((e) => e.type === 'damage' && e.target === uid).reduce((n, e) => n + e.amount, 0);

            return [dmg(b.uid), dmg(a.uid)];
        };

        expect(run(false)).toEqual([6, 6]);
        expect(run(true)).toEqual([7, 7]);
    });

    it('CAP19_F01_AC05 La Velada no cambia los ataques a los viewers', () => {
        const run = (withVelada) => {
            const state = match(true);
            const me = state.cur;
            if (withVelada) state.stage = { slug: 'velada', owner: me };
            const [a] = setBoard(state, me, ['streamer']);
            const { state: next } = applyAction(state, { type: 'attack', attacker: a.uid, target: 'face' });

            return next.channels[1 - me].viewers;
        };

        expect(run(true)).toBe(run(false));
    });

    it('CAP19_F01_AC05 Reddit: su dueño roba 1 carta la primera vez que juega un meme en el turno, y solo esa (scope owner)', () => {
        const state = withStage('reddit', 0);
        giveTurn(state, 0, 10);
        setHand(state, 0, ['asmr', 'asmr', 'asmr']);
        const deck = state.channels[0].deck.length;

        const first = play(state).state;
        expect(first.channels[0].hand).toHaveLength(2 + 1);
        expect(first.channels[0].deck.length).toBeLessThan(deck);

        const second = play(first).state;
        expect(second.channels[0].hand).toHaveLength(2); // sin segundo robo en el mismo turno

        // Un meme del rival no da robo a su dueño de escenario ni al rival.
        const rival = withStage('reddit', 0);
        giveTurn(rival, 1, 10);
        setHand(rival, 1, ['asmr']);
        expect(play(rival).state.channels[1].hand).toHaveLength(0);
    });

    it('CAP19_F01_AC05 Reddit vuelve a robar en el turno siguiente de su dueño', () => {
        let state = withStage('reddit', 0);
        giveTurn(state, 0, 10);
        setHand(state, 0, ['asmr', 'asmr', 'asmr']);
        state = play(state).state;
        state = pass(pass(state));
        expect(state.cur).toBe(0);
        giveTurn(state, 0, 10);
        setHand(state, 0, ['asmr']);

        expect(play(state).state.channels[0].hand).toHaveLength(1);
    });

    it('CAP19_F02_AC02 los 4 escenarios se juegan en la zona de escenario con el interruptor encendido', () => {
        for (const slug of ['caida', 'colaboracion', 'velada', 'reddit']) {
            const state = match(true);
            const me = state.cur;
            giveTurn(state, me, 10);
            setHand(state, me, [slug]);

            const { state: next } = play(state);

            expect(next.stage).toMatchObject({ slug, owner: me });
            expect(next.channels[me].board).toHaveLength(0);
            expect(state.cards[slug].category).toBe('lugar');
            expect(['owner', 'both']).toContain(state.cards[slug].stage.scope);
        }
    });

    it('CAP19_F02_AC03 con el interruptor apagado un escenario nuevo se juega como un meme sin efecto', () => {
        for (const slug of ['caida', 'colaboracion', 'velada', 'reddit']) {
            const state = match(false);
            const me = state.cur;
            giveTurn(state, me, 10);
            setHand(state, me, [slug]);
            const bits = state.cards[slug].cost;

            const { state: next } = play(state);

            expect(next.stage).toBeNull();
            expect(next.channels[me].board).toHaveLength(0);
            expect(next.channels[me].bits).toBe(10 - bits);
            expect(next.channels[me].hand).toHaveLength(0);
        }
    });
});

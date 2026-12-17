import { describe, expect, it, } from 'vitest';
import { applyAction } from '../../engine/index.js';
import { giveTurn, newMatch, setBoard, setHand } from '../../engine/__tests__/helpers.js';
import { messagesFor, reactionsFor, replyPool, splitEmotes } from '../chat.js';
import { logLines, makeNameOf } from '../describe.js';
import { visualsFor } from '../visuals.js';

/** Aplica una acción y devuelve lo que necesitan los módulos de interfaz. */
function run(state, action) {
    const { state: after, events } = applyAction(state, action);
    const nameOf = makeNameOf(state, after, events, after.cards);

    return { after, events, nameOf, cards: after.cards };
}

describe('chat del directo', () => {
    it('CAP08_F01_AC04 jugar un meme del rival o propio genera la reacción de su categoría', () => {
        const state = newMatch(1);
        giveTurn(state, 0);
        setHand(state, 0, ['asmr']);
        const { events, nameOf, cards } = run(state, { type: 'play', handIndex: 0, targets: [] });

        const reactions = reactionsFor(events, nameOf, cards);

        expect(reactions).toContainEqual({ type: 'meme', ctx: { card: 'ASMR', mine: true } });
    });

    it('una baja genera una reacción de «kill» con el nombre del creador', () => {
        const state = newMatch(1);
        giveTurn(state, 0);
        const [mine] = setBoard(state, 0, ['garmy']);
        const [theirs] = setBoard(state, 1, ['otaku']);
        const { events, nameOf, cards } = run(state, { type: 'attack', attacker: mine.uid, target: theirs.uid });

        expect(reactionsFor(events, nameOf, cards)).toContainEqual({ type: 'kill', ctx: { card: 'Otaku', mine: false } });
    });

    it('un golpe a los viewers del rival es «hit»; si es de 5 o más, «bigHit»', () => {
        const state = newMatch(1);
        giveTurn(state, 0);
        const [small] = setBoard(state, 0, ['garmy']); // 3 de daño
        const small3 = run(state, { type: 'attack', attacker: small.uid, target: 'face' });
        expect(reactionsFor(small3.events, small3.nameOf, small3.cards)).toContainEqual({ type: 'hit', ctx: { n: 3 } });

        const [big] = setBoard(state, 0, ['chungus']); // 6 de daño
        const big6 = run(state, { type: 'attack', attacker: big.uid, target: 'face' });
        expect(reactionsFor(big6.events, big6.nameOf, big6.cards)).toContainEqual({ type: 'bigHit', ctx: { n: 6 } });
    });

    it('un golpe a tus viewers es «gotHit» y el final de la partida, su resultado', () => {
        const state = newMatch(1);
        giveTurn(state, 1);
        state.channels[0].viewers = 3;
        const [rivalUnit] = setBoard(state, 1, ['garmy']);
        const { events, nameOf, cards } = run(state, { type: 'attack', attacker: rivalUnit.uid, target: 'face' });

        const types = reactionsFor(events, nameOf, cards).map((r) => r.type);
        expect(types).toContain('gotHit');
        expect(types).toContain('lose');
    });

    it('los mensajes salen de las frases del tipo y rellenan {card}', () => {
        const messages = messagesFor({ type: 'kill', ctx: { card: 'Garmy', mine: false } }, () => 0);

        expect(messages.length).toBeGreaterThanOrEqual(1);
        expect(messages.every((m) => !m.includes('{card}'))).toBe(true);
        expect(messages[0]).toBe('ADIÓS Garmy');
    });

    it('las reacciones grandes escriben más mensajes', () => {
        expect(messagesFor({ type: 'win', ctx: {} }, () => 0.99)).toHaveLength(5);
        expect(messagesFor({ type: 'hit', ctx: {} }, () => 0.99)).toHaveLength(2);
        expect(messagesFor({ type: 'inexistente', ctx: {} })).toEqual([]);
    });

    it('el chat contesta a lo que escribes y reconoce los emotes', () => {
        expect(replyPool('hola chat')).toContain('holaaa');
        expect(replyPool('¿quién gana?')).toContain('depende XD');
        expect(replyPool('jugada')).toContain('W');
        expect(splitEmotes('GG qué crack').map((p) => p.emote)).toEqual([true, false, false]);
    });
});

describe('efectos visuales', () => {
    it('CAP08_F01_AC07 un golpe a los viewers del rival muestra el daño y suena', () => {
        const state = newMatch(1);
        giveTurn(state, 0);
        const [unit] = setBoard(state, 0, ['garmy']);
        const { events, cards } = run(state, { type: 'attack', attacker: unit.uid, target: 'face' });

        const v = visualsFor(events, cards);

        expect(v.floats).toContainEqual({ key: 'face1', text: '-3', kind: 'dmg' });
        expect(v.sounds).toContain('face');
        expect(v.shake).toBe(false);
    });

    it('un golpe de 5 o más hace temblar la mesa', () => {
        const state = newMatch(1);
        giveTurn(state, 0);
        const [unit] = setBoard(state, 0, ['chungus']);
        const { events, cards } = run(state, { type: 'attack', attacker: unit.uid, target: 'face' });

        expect(visualsFor(events, cards).shake).toBe(true);
    });

    it('jugar un creador lo hace entrar y una baja lo hace estallar', () => {
        const state = newMatch(1);
        giveTurn(state, 0);
        setHand(state, 0, ['garmy']);
        const played = run(state, { type: 'play', handIndex: 0, targets: [] });
        const entered = visualsFor(played.events, played.cards);
        expect(entered.entered).toHaveLength(1);
        expect(entered.sounds).toContain('play');

        const [mine] = setBoard(state, 0, ['garmy']);
        const [theirs] = setBoard(state, 1, ['otaku']);
        const kill = run(state, { type: 'attack', attacker: mine.uid, target: theirs.uid });
        const v = visualsFor(kill.events, kill.cards);
        expect(v.dying).toEqual([theirs.uid]);
        expect(v.sounds).toContain('ko');
        expect(v.hit).toContain(theirs.uid);
    });

    it('el aviso de turno y el combo salen en el centro', () => {
        const state = newMatch(1);
        giveTurn(state, 0);
        const turn = run(state, { type: 'endTurn' });
        expect(visualsFor(turn.events, turn.cards).floats).toContainEqual({ key: 'center', text: 'TURNO RIVAL', kind: 'banner' });

        const combo = newMatch(1);
        giveTurn(combo, 0);
        setHand(combo, 0, ['lmd', 'camera']);
        const first = run(combo, { type: 'play', handIndex: 0, targets: [] });
        const second = run(first.after, { type: 'play', handIndex: 0, targets: [] });
        const v = visualsFor(second.events, second.cards);
        expect(v.floats).toContainEqual({ key: 'center', text: '¡COMBO! ILLOJUAN', kind: 'banner' });
        expect(v.shake).toBe(true);
        expect(v.sounds).toContain('combo');
    });
});

describe('registro de la partida', () => {
    it('un ataque a los viewers cuenta quién ataca y cuánto quita', () => {
        const state = newMatch(1);
        giveTurn(state, 0);
        const [unit] = setBoard(state, 0, ['garmy']);
        const { events, nameOf, cards } = run(state, { type: 'attack', attacker: unit.uid, target: 'face' });

        expect(logLines(events, nameOf, cards)).toEqual(['Garmy ataca a los viewers del rival: −3.']);
    });

    it('un choque cuenta el ataque y la baja, sin repetir el daño', () => {
        const state = newMatch(1);
        giveTurn(state, 0);
        const [mine] = setBoard(state, 0, ['garmy']);
        const [theirs] = setBoard(state, 1, ['otaku']);
        const { events, nameOf, cards } = run(state, { type: 'attack', attacker: mine.uid, target: theirs.uid });

        expect(logLines(events, nameOf, cards)).toEqual(['Garmy ataca a Otaku.', 'Otaku (El rival) se desconecta.']);
    });

    it('jugar un creador y un meme se cuenta con su nombre', () => {
        const state = newMatch(1);
        giveTurn(state, 0);
        setHand(state, 0, ['garmy', 'asmr']);
        const unit = run(state, { type: 'play', handIndex: 0, targets: [] });
        expect(logLines(unit.events, unit.nameOf, unit.cards)).toEqual(['Tu canal juega Garmy.']);

        const meme = run(unit.after, { type: 'play', handIndex: 0, targets: [] });
        expect(logLines(meme.events, meme.nameOf, meme.cards)).toEqual(['Tu canal usa ASMR.']);
    });

    it('los efectos con texto propio se cuentan', () => {
        const state = newMatch(1);
        giveTurn(state, 0);
        setBoard(state, 1, ['garmy']);
        setHand(state, 0, ['jagger']);
        const { events, nameOf, cards } = run(state, { type: 'play', handIndex: 0, targets: [] });

        expect(logLines(events, nameOf, cards)).toContain('Mr. Jagger arrasa la mesa.');
    });
});

describe('echar un escenario (CAP19-F03)', () => {
    const cards = { andorra: { name: 'Andorra', rarity: 'comun' } };
    const nameOf = () => '';
    const swap = [{ type: 'stageSet', channel: 0, card: 'andorra', replaced: 'otro' }];
    const first = [{ type: 'stageSet', channel: 0, card: 'andorra', replaced: null }];

    it('CAP19_F03_AC02 el chat reacciona con una frase del escenario', () => {
        const [reaction] = reactionsFor(swap, nameOf, cards);

        expect(reaction).toEqual({ type: 'stageReplaced', ctx: { card: 'Andorra', mine: true } });
        expect(messagesFor(reaction, () => 0)[0]).toContain('Andorra');
        expect(reactionsFor(first, nameOf, cards)).toEqual([]);
    });

    it('CAP19_F03_AC02 el cambio se anima y suena; poner el primero no', () => {
        expect(visualsFor(swap, cards)).toMatchObject({ stageSwap: { out: 'otro', in: 'andorra' }, sounds: ['stage'] });
        expect(visualsFor(first, cards).stageSwap).toBeNull();
    });
});

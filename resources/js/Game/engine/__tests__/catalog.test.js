import { existsSync, readdirSync, readFileSync, statSync } from 'node:fs';
import { join } from 'node:path';
import { describe, expect, it } from 'vitest';
import { applyAction, buildRandomDeck, createMatch, legalActions } from '../index.js';
import { unprogrammedSlugs } from '../mechanics.js';
import { cards, giveTurn, PLAIN_DECK, setHand } from './helpers.js';

/** Copia del catálogo con cambios, como si un administrador hubiera editado las cartas. */
const edited = (changes) => cards.map((c) => ({ ...c, ...(changes[c.slug] ?? {}) }));

const matchWith = (catalog, seed = 1) =>
    createMatch({ cards: catalog, playerDeck: PLAIN_DECK, aiDeck: buildRandomDeck(catalog, 2), seed });

describe('las cartas salen del catálogo', () => {
    it('CAP08_F01_AC05 una carta con coste cambiado en las props cuesta lo nuevo en el motor', () => {
        const state = matchWith(edited({ raid: { cost: 7 } }));
        giveTurn(state, state.cur, 6);
        setHand(state, state.cur, ['raid']);

        expect(state.cards.raid.cost).toBe(7);
        expect(legalActions(state).some((a) => a.type === 'play')).toBe(false); // con 6 bits ya no se puede

        giveTurn(state, state.cur, 7);
        const { state: next } = applyAction(state, { type: 'play', handIndex: 0, targets: [] });
        expect(next.channels[state.cur].bits).toBe(0); // 7 − 7
        expect(next.channels[state.cur].board).toHaveLength(3); // las mismas reglas de Raid
    });

    it('CAP08_F01_AC05 el daño y la vida cambiados en las props se aplican al creador en mesa', () => {
        const state = matchWith(edited({ garmy: { atk: 9, hp: 8 } }));
        giveTurn(state, state.cur);
        setHand(state, state.cur, ['garmy']);

        const { state: next } = applyAction(state, { type: 'play', handIndex: 0, targets: [] });
        const [unit] = next.channels[state.cur].board;

        expect([unit.atk, unit.hp, unit.maxHp, unit.baseAtk, unit.baseHp]).toEqual([9, 8, 8, 9, 8]);
    });

    it('CAP08_F01_AC05 las invocaciones también toman sus estadísticas del catálogo', () => {
        // IlloJuan (combo) y los Espectadores de Raid (+1/+1 sobre la base del catálogo).
        const state = matchWith(edited({ illojuan: { atk: 12, hp: 11 }, espectador: { atk: 2, hp: 2 } }));
        giveTurn(state, state.cur);
        setHand(state, state.cur, ['lmd', 'camera', 'raid']);
        let next = state;
        next = applyAction(next, { type: 'play', handIndex: 0, targets: [] }).state;
        next = applyAction(next, { type: 'play', handIndex: 0, targets: [] }).state;

        const illo = next.channels[state.cur].board.find((u) => u.id === 'illojuan');
        expect([illo.atk, illo.hp]).toEqual([12, 11]);

        giveTurn(next, state.cur);
        next.channels[state.cur].board = next.channels[state.cur].board.slice(0, 1);
        next = applyAction(next, { type: 'play', handIndex: 0, targets: [] }).state;
        const spectators = next.channels[state.cur].board.filter((u) => u.id === 'espectador');
        expect(spectators.map((u) => [u.atk, u.hp])).toEqual([[3, 3], [3, 3], [3, 3]]);
    });

    it('CAP08_F01_AC05 la categoría, la rareza y el texto también vienen de las props', () => {
        const state = matchWith(edited({ garmy: { category: 'youtuber', rarity: 'epica', text: 'Texto nuevo' } }));
        const garmy = state.cards.garmy;

        expect([garmy.category, garmy.rarity, garmy.text, garmy.isUnit]).toEqual(['youtuber', 'epica', 'Texto nuevo', true]);

        const asMeme = matchWith(edited({ garmy: { category: 'meme', atk: null, hp: null } }));
        giveTurn(asMeme, asMeme.cur);
        setHand(asMeme, asMeme.cur, ['garmy']);
        const { state: next } = applyAction(asMeme, { type: 'play', handIndex: 0, targets: [] });
        expect(asMeme.cards.garmy.isUnit).toBe(false);
        expect(next.channels[asMeme.cur].board).toHaveLength(0); // un meme no se queda en la mesa
    });

    it('CAP08_F01_AC05 el mazo aleatorio de la IA usa la rareza del catálogo', () => {
        // Si las legendarias dejan de serlo en el catálogo, la IA ya no puede llevar ninguna legendaria.
        const slugsLegendarias = new Set(cards.filter((c) => c.rarity === 'legendaria' && !c.is_token).map((c) => c.slug));
        const catalog = cards.map((c) => (c.rarity === 'legendaria' ? { ...c, rarity: 'epica' } : c));

        for (let seed = 1; seed <= 50; seed++) {
            const deck = buildRandomDeck(catalog, seed);
            expect(deck).toHaveLength(20);
            expect(deck.filter((s) => catalog.find((c) => c.slug === s).rarity === 'legendaria')).toEqual([]);
        }
        expect(slugsLegendarias.size).toBe(5);
    });
});

describe('cartas sin efecto programado', () => {
    const custom = [
        { slug: 'rubius', name: 'Rubius', category: 'streamer', rarity: 'epica', cost: 1, atk: 2, hp: 2, text: 'Al entrar: hace algo especial.', obtainable: false, is_token: false },
        { slug: 'nuevo-meme', name: 'Nuevo meme', category: 'meme', rarity: 'rara', cost: 1, atk: null, hp: null, text: 'Un efecto que aún no existe.', obtainable: false, is_token: false },
    ];

    it('CAP08_F01_AC05 un slug sin efecto se juega como creador sin efecto, sin romper la partida', () => {
        const state = createMatch({ cards: [...cards, ...custom], playerDeck: [...PLAIN_DECK.slice(0, 19), 'rubius'], aiDeck: buildRandomDeck(cards, 2), seed: 1 });
        giveTurn(state, 0);
        setHand(state, 0, ['rubius']);
        state.cur = 0;

        const { state: next, events } = applyAction(state, { type: 'play', handIndex: 0, targets: [] });
        const [unit] = next.channels[0].board;

        expect([unit.id, unit.atk, unit.hp]).toEqual(['rubius', 2, 2]);
        expect(events.filter((e) => e.type === 'effect')).toEqual([]);
        expect(next.channels[0].bits).toBe(10 - 1);
    });

    it('CAP08_F01_AC05 un meme sin efecto se juega y se descarta sin romper', () => {
        const state = createMatch({ cards: [...cards, ...custom], playerDeck: [...PLAIN_DECK.slice(0, 19), 'nuevo-meme'], aiDeck: buildRandomDeck(cards, 2), seed: 1 });
        giveTurn(state, 0);
        setHand(state, 0, ['nuevo-meme']);

        const { state: next } = applyAction(state, { type: 'play', handIndex: 0, targets: [] });

        expect(next.channels[0].hand).toHaveLength(0);
        expect(next.channels[0].board).toHaveLength(0);
    });

    it('CAP08_F01_AC05 el motor lista los slugs del catálogo con texto y sin efecto programado', () => {
        expect(unprogrammedSlugs([...cards, ...custom])).toEqual(['rubius', 'nuevo-meme']);
        expect(createMatch({ cards: [...cards, ...custom], playerDeck: PLAIN_DECK, aiDeck: PLAIN_DECK, seed: 1 }).unprogrammed).toEqual(['rubius', 'nuevo-meme']);
    });

    it('CAP08_F01_AC05 todas las cartas de la siembra tienen su efecto programado (o es solo texto de ambientación)', () => {
        expect(unprogrammedSlugs(cards)).toEqual([]);
        expect(matchWith(cards).unprogrammed).toEqual([]);
    });
});

describe('no hay copia de las cartas en el cliente', () => {
    const root = new URL('../../..', import.meta.url).pathname; // resources/js

    function sources(dir) {
        return readdirSync(dir).flatMap((name) => {
            const path = join(dir, name);
            if (statSync(path).isDirectory()) return name === '__tests__' ? [] : sources(path);

            return /\.(js|vue)$/.test(name) ? [path] : [];
        });
    }

    it('CAP08_F01_AC05 ningún fichero de resources/js define una tabla de estadísticas de cartas (daño y vida)', () => {
        expect(existsSync(root)).toBe(true);
        // Una tabla repetiría `atk: n` carta tras carta; un valor suelto (p. ej. el predeterminado del formulario) no lo es.
        const offenders = sources(root).filter((file) => (readFileSync(file, 'utf8').match(/\batk\s*:\s*\d+/g) ?? []).length >= 3);

        expect(offenders).toEqual([]);
    });

    it('CAP08_F01_AC05 ningún fichero del cliente repite los nombres de las 52 cartas como datos', () => {
        const names = cards.map((c) => `'${c.name}'`);
        const offenders = sources(root).filter((file) => {
            const text = readFileSync(file, 'utf8');

            return names.filter((n) => text.includes(`name: ${n}`)).length > 0;
        });

        expect(offenders).toEqual([]);
    });
});

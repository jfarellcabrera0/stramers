import { describe, expect, it } from 'vitest';
import { buildRandomDeck, createMatch } from '../index.js';
import { cards, PLAIN_DECK } from './helpers.js';

const bySlug = Object.fromEntries(cards.map((c) => [c.slug, c]));
const isUnit = (slug) => bySlug[slug].category !== 'meme';
const count = (deck, filter) => deck.filter(filter).length;

describe('mazo del jugador', () => {
    it.each([1, 2, 3, 4, 5, 6])('CAP08_F01_AC03 el mazo del jugador son las 20 cartas de su mazo, barajadas (semilla %i)', (seed) => {
        const mine = ['jagger', 'grefg', 'raid', 'twitch', 'facturas', ...PLAIN_DECK.slice(0, 15)];
        const state = createMatch({ cards, playerDeck: mine, aiDeck: buildRandomDeck(cards, 1), seed });
        const me = state.channels[0];

        // Mano + mazo = las 20 cartas del jugador, ni una más ni una menos
        // (salvo el Twitch gratis que recibe quien empieza segundo).
        const all = [...me.hand.map((c) => c.id), ...me.deck.map((c) => c.id)];
        if (state.firstChannel !== 0) all.splice(all.indexOf('twitch'), 1);
        expect(all.slice().sort()).toEqual(mine.slice().sort());
        expect(me.deckIds.slice().sort()).toEqual(mine.slice().sort());
    });

    it('CAP08_F01_AC03 se baraja con la semilla: misma semilla, mismo orden; otra semilla, otro orden', () => {
        const mine = [...new Set(cards.filter((c) => !c.is_token).map((c) => c.slug))].slice(0, 20);
        const make = (seed) => createMatch({ cards, playerDeck: mine, aiDeck: buildRandomDeck(cards, 1), seed }).channels[0].deckIds;

        expect(make(7)).toEqual(make(7));
        expect(make(7)).not.toEqual(make(8));
        expect(make(7)).not.toEqual(mine); // no se queda en el orden del mazo guardado
    });

    it('CAP08_F01_AC03 un mazo del jugador con una carta que no está en el catálogo no arranca', () => {
        expect(() => createMatch({ cards, playerDeck: ['no-existe', ...PLAIN_DECK.slice(1)], aiDeck: buildRandomDeck(cards, 1), seed: 1 })).toThrow();
    });
});

describe('mazo de la IA', () => {
    const seeds = Array.from({ length: 300 }, (_, i) => i + 1);

    it('CAP08_F01_AC03 tiene 20 cartas con la composición del prototipo: 1 legendaria, 3 épicas, 9 raras y 7 comunes', () => {
        let exact = 0;
        for (const seed of seeds) {
            const deck = buildRandomDeck(cards, seed);
            const n = (rarity) => count(deck, (s) => bySlug[s].rarity === rarity);

            expect(deck).toHaveLength(20);
            expect(n('legendaria')).toBe(1);
            // El emparejamiento del combo cambia un común por la otra mitad: LMDShow (épica) o CameraCafé (rara).
            expect([3, 4]).toContain(n('epica'));
            expect([9, 10]).toContain(n('rara'));
            expect([6, 7]).toContain(n('comun'));
            expect(n('epica') + n('rara') + n('comun')).toBe(19);
            if (n('epica') === 3 && n('rara') === 9 && n('comun') === 7) exact++;
        }
        // Sin necesidad de completar el combo (la mayoría de los mazos), la composición es exacta.
        expect(exact).toBeGreaterThan(seeds.length / 2);
    });

    it('CAP08_F01_AC03 reparte creadores y memes como el prototipo: 13 creadores y 7 memes', () => {
        for (const seed of seeds) {
            const deck = buildRandomDeck(cards, seed);

            expect(count(deck, isUnit)).toBe(13);
            expect(count(deck, (s) => !isUnit(s))).toBe(7);
        }
    });

    it('CAP08_F01_AC03 nunca lleva invocaciones y respeta las copias: 1 de legendaria y de épica, 2 de rara y común', () => {
        for (const seed of seeds) {
            const deck = buildRandomDeck(cards, seed);
            const copies = {};
            deck.forEach((s) => (copies[s] = (copies[s] || 0) + 1));

            expect(deck.some((s) => bySlug[s].is_token)).toBe(false);
            for (const [slug, n] of Object.entries(copies)) {
                const max = ['legendaria', 'epica'].includes(bySlug[slug].rarity) ? 1 : 2;
                expect(n, `${slug} (${seed})`).toBeLessThanOrEqual(max);
            }
        }
    });

    it('CAP08_F01_AC03 si sale LMDShow o CameraCafé, sale también la otra mitad del combo', () => {
        let withCombo = 0;
        for (const seed of seeds) {
            const deck = buildRandomDeck(cards, seed);
            const lmd = deck.includes('lmd');
            const camera = deck.includes('camera');

            expect(lmd).toBe(camera);
            if (lmd) withCombo++;
        }
        expect(withCombo).toBeGreaterThan(0);
    });

    it('CAP08_F01_AC03 el mazo de la IA se sortea con la semilla y varía entre partidas', () => {
        expect(buildRandomDeck(cards, 3)).toEqual(buildRandomDeck(cards, 3));
        expect(new Set(seeds.map((s) => buildRandomDeck(cards, s).join(','))).size).toBeGreaterThan(250);
    });
});

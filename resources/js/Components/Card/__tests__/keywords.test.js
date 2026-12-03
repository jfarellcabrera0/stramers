// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import cards from '../../../../../database/data/cartas.json';
import CardSheet from '../CardSheet.vue';
import { KEYWORDS, splitKeywords } from '../keywords.js';

const bySlug = (slug) => cards.find((c) => c.slug === slug);
const sheet = (card) => mount(CardSheet, { props: { card }, global: { stubs: { Card: true } } });
const chips = (wrapper) => wrapper.findAll('[data-keyword]');

// Una carta real por palabra clave: [id, slug de la carta, palabra tal como aparece en su texto].
const EXAMPLES = [
    ['silencio', 'xokas', 'silencia'],
    ['inmune', 'auron', 'Inmune'],
    ['evasion', 'chusom', 'Evasión'],
    ['aturdido', 'lag', 'Aturde'],
    ['explosivo', 'tonachot', 'Explosivo'],
    ['robavida', 'lucille', 'Robavida'],
    ['gacha', 'knekro', 'Gacha'],
    ['record', 'grefg', 'Récord'],
    ['al_entrar', 'ibai', 'Al entrar'],
];

describe('palabras clave: textos', () => {
    it('CAP21_F02_AC03 hay exactamente las nueve palabras de la lista, cada una con su explicación', () => {
        expect(KEYWORDS.map((k) => k.id)).toEqual(EXAMPLES.map(([id]) => id));
        for (const k of KEYWORDS) {
            expect(k.text.length).toBeGreaterThan(10);
        }
    });

    it('CAP21_F02_AC03 las nueve explicaciones son literalmente las del glosario del prototipo', () => {
        const literal = {
            al_entrar: 'Se activa cuando juegas la carta.',
            silencio: 'El creador pierde su texto y sus efectos (no sus mejoras de daño o vida).',
            inmune: 'No recibe daño. Los efectos de destruir sí le afectan.',
            evasion: 'Probabilidad de esquivar cada golpe.',
            aturdido: 'No puede atacar en su siguiente turno.',
            explosivo: 'El creador que lo ataque queda destruido.',
            robavida: 'Recuperas tantos viewers como daño haga.',
            gacha: 'Efecto al azar entre varios.',
            record: 'Si TheGrefg sigue en mesa al empezar 3 de tus turnos, ganas.',
        };
        expect(Object.fromEntries(KEYWORDS.map((k) => [k.id, k.text]))).toEqual(literal);
    });

    it('CAP21_F02_AC03 un texto sin palabras clave queda como un único trozo', () => {
        expect(splitKeywords('Un creador aliado gana +4/+4.')).toEqual([{ text: 'Un creador aliado gana +4/+4.' }]);
        expect(splitKeywords('')).toEqual([]);
        expect(splitKeywords(null)).toEqual([]);
    });

    it('CAP21_F02_AC03 los trozos de cada carta del catálogo, unidos, dan su texto exacto', () => {
        expect(cards).toHaveLength(52);
        for (const c of cards.filter((x) => x.text)) {
            expect(splitKeywords(c.text).map((p) => p.text).join(''), c.slug).toBe(c.text);
        }
    });

    it('CAP21_F02_AC03 no detecta una palabra clave dentro de otra palabra', () => {
        expect(splitKeywords('Paracetamol. Gachapon.').every((s) => !s.keyword)).toBe(true);
        expect(splitKeywords('Supergacha y reinmune.').every((s) => !s.keyword)).toBe(true);
        expect(splitKeywords('Gacha, inmune.').map((s) => s.keyword)).toEqual(['gacha', undefined, 'inmune', undefined]);
    });
});

describe('hoja de carta: palabras clave tocables', () => {
    it.each(EXAMPLES)('CAP21_F02_AC03 %s se detecta en el texto de %s y muestra su explicación al tocarla', async (id, slug, shown) => {
        const w = sheet(bySlug(slug));
        const chip = chips(w).find((c) => c.attributes('data-keyword') === id);

        expect(chip, `falta la palabra ${id}`).toBeTruthy();
        expect(chip.text().toLowerCase()).toContain(shown.toLowerCase());
        expect(w.get('[data-keyword-explanation]').text()).toBe('');

        await chip.trigger('click');

        expect(w.get('[data-keyword-explanation]').text()).toContain(KEYWORDS.find((k) => k.id === id).text);
    });

    it('CAP21_F02_AC03 la palabra clave sale subrayada y es un botón', () => {
        const chip = chips(sheet(bySlug('auron')))[0];

        expect(chip.element.tagName).toBe('BUTTON');
        expect(chip.classes()).toContain('underline');
    });

    it('CAP21_F02_AC03 Evasión se detecta con su porcentaje', () => {
        expect(chips(sheet(bySlug('chusom'))).map((c) => c.text())).toEqual(['Evasión 50%']);
        expect(chips(sheet(bySlug('alexel'))).map((c) => c.text())).toEqual(['Evasión 25%']);
    });

    it('CAP21_F02_AC03 el contenedor de la explicación está siempre montado y solo cambia su contenido', async () => {
        const w = sheet(bySlug('auron'));
        const region = () => w.get('[role="status"]');

        expect(region().text()).toBe('');
        await chips(w)[0].trigger('click');
        expect(region().text()).toContain('No recibe daño');
        await chips(w)[0].trigger('click');
        expect(region().text()).toBe('');
    });

    it('CAP21_F02_AC03 una carta sin texto muestra «Sin efecto.»', () => {
        const w = sheet({ ...bySlug('barbeq'), text: null });

        expect(w.get('[data-card-text]').text()).toBe('Sin efecto.');
        expect(chips(w)).toHaveLength(0);
    });

    it('CAP21_F02_AC03 con dos palabras clave se muestra la explicación de la que se toca', async () => {
        const w = sheet(bySlug('xokas'));
        expect(chips(w).map((c) => c.attributes('data-keyword'))).toEqual(['al_entrar', 'silencio']);

        await chips(w)[1].trigger('click');
        expect(w.get('[data-keyword-explanation]').text()).toContain('pierde su texto');
        await chips(w)[0].trigger('click');
        expect(w.get('[data-keyword-explanation]').text()).toContain('Se activa cuando juegas');
    });

    it('CAP21_F02_AC03 una carta sin palabras clave no tiene botones y conserva su texto', () => {
        const w = sheet({ ...bySlug('barbeq'), text: 'Gana +2/+2.' });

        expect(chips(w)).toHaveLength(0);
        expect(w.text()).toContain('Gana +2/+2.');
    });

    it('CAP21_F02_AC03 el texto completo de la carta se sigue leyendo entero', () => {
        for (const slug of ['xokas', 'patentado', 'knekro']) {
            expect(sheet(bySlug(slug)).get('[data-card-text]').text(), slug).toBe(bySlug(slug).text);
        }
    });

    it('CAP21_F02_AC03 toda carta del catálogo con palabra clave en su texto la hace tocable', () => {
        const re = /silenci|inmune|evasi[oó]n|aturd|explosivo|robavida|gacha|r[eé]cord|al entrar/i;
        const withKeyword = cards.filter((c) => c.text && re.test(c.text));

        expect(withKeyword.length).toBeGreaterThan(20);
        for (const card of withKeyword) {
            expect(chips(sheet(card)).length, card.slug).toBeGreaterThan(0);
        }
    });
});

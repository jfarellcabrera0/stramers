// @vitest-environment happy-dom
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { beforeAll, describe, expect, it, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import cards from '../../../../../database/data/cartas.json';
import Card from '../Card.vue';
import UnitCard from '../../Match/UnitCard.vue';
import { highlightText } from '../labels.js';

const bySlug = Object.fromEntries(cards.map((c) => [c.slug, c]));
const firstOf = (rarity) => cards.find((c) => c.rarity === rarity && !c.is_token);
// happy-dom no trae canvas: el sprite de respaldo solo necesita un contexto que acepte los trazos.
beforeAll(() => {
    vi.spyOn(HTMLCanvasElement.prototype, 'getContext').mockImplementation(() => ({ fillStyle: '', fillRect() {} }));
    vi.spyOn(HTMLCanvasElement.prototype, 'toDataURL').mockImplementation(() => 'data:image/png;base64,AAAA');
});

const draw = (card, props = {}) => mount(Card, { props: { card, ...props } });

describe('Card.vue (v0.4/10, GAP-086)', () => {
    it('V0_4_10 retrato: cada carta del catálogo dibuja su retrato propio', () => {
        for (const c of cards) {
            const w = draw(c);

            expect(w.find('[data-testid="portrait"]').exists(), c.slug).toBe(true);
            expect(w.find('img').exists(), c.slug).toBe(false);
        }
    });

    it('V0_4_10 marco: cada rareza lleva su clase; remaches solo épica y legendaria', () => {
        for (const rarity of ['comun', 'rara', 'epica', 'legendaria']) {
            const w = draw(firstOf(rarity));

            expect(w.classes(), rarity).toContain(`rar-${rarity}`);
            expect(w.findAll('.pcard-rivet'), rarity).toHaveLength(rarity === 'epica' || rarity === 'legendaria' ? 4 : 0);
        }
    });

    it('V0_4_10 marco: los bordes por rareza usan tokens y la legendaria brilla', () => {
        const vue = readFileSync(resolve(process.cwd(), 'resources/js/Components/Card/Card.vue'), 'utf8');
        const css = readFileSync(resolve(process.cwd(), 'resources/css/app.css'), 'utf8');

        for (const [token, hex] of [['r-comun', '#7a82a6'], ['r-rara', '#4a9be8'], ['r-epica', '#b56cff'], ['r-legendaria', '#ffa62b']]) {
            expect(css).toContain(`--${token}: ${hex};`);
            expect(vue).toContain(`.rar-${token.slice(2)} {`);
        }
        expect(vue).toMatch(/\.rar-legendaria \{[^}]*0 0 14px var\(--r-legendaria\)/s);
        expect(vue).not.toMatch(/#[0-9a-fA-F]{6}\b/);
    });

    it('V0_4_10 contenido: coste, nombre, rombo, texto, daño y vida; sin categoría ni sellos DIRECTO o VÍDEO', () => {
        const c = bySlug.grefg;
        const w = draw(c);

        expect(w.find('.pcard-cost').text()).toBe(String(c.cost));
        expect(w.find('.pcard-name').text()).toBe(c.name);
        expect(w.find('.pcard-rar').attributes('title')).toBe('Legendaria');
        expect(w.find('.pcard-txt').text()).toBe(c.text);
        expect(w.find('.pcard-stat.atk').text()).toBe(String(c.atk));
        expect(w.find('.pcard-stat.hp').text()).toBe(String(c.hp));
        expect(w.find('.pcard-tag').exists()).toBe(false);
        expect(w.text()).not.toMatch(/DIRECTO|VÍDEO|VIDEO|INVOCACIÓN/);
        expect(w.text()).not.toMatch(/Streamer|YouTuber/);
    });

    it('V0_4_10 contenido: un meme no muestra daño ni vida', () => {
        const meme = cards.find((c) => c.category === 'meme' && !c.is_token);

        expect(draw(meme).find('.pcard-stats').exists()).toBe(false);
    });

    it('V0_4_10 contenido: la palabra clave inicial del texto va resaltada', () => {
        const kws = (slug) => draw(bySlug[slug]).findAll('.pcard-kw').map((k) => k.text());

        expect(kws('jagger')).toEqual(['Al entrar:']);
        expect(kws('auron')).toEqual(['Inmune']);
        expect(highlightText('Récord: gana')).toEqual([{ text: 'Récord:', keyword: 'record' }, { text: ' gana' }]);
    });

    it('V0_4_10 invocación: lleva el borde discontinuo y el sello INVOCACIÓN', () => {
        const token = cards.find((c) => c.is_token);
        const w = draw(token);

        expect(w.classes()).toContain('token');
        expect(w.find('.pcard-seal').text()).toBe('INVOCACIÓN');
        expect(draw(firstOf('comun')).find('.pcard-seal').exists()).toBe(false);
        expect(draw(firstOf('comun')).classes()).not.toContain('token');
    });

    it('V0_4_10 respaldo: sin retrato usa image_url y, si no hay, el sprite', () => {
        const nueva = { slug: 'carta-nueva', name: 'Nueva', category: 'meme', rarity: 'rara', cost: 2, atk: null, hp: null, text: 'Algo.', is_token: false };
        const conImagen = draw({ ...nueva, image_url: '/storage/nueva.png' });
        const conSprite = draw(nueva);

        expect(conImagen.find('[data-testid="portrait"]').exists()).toBe(false);
        expect(conImagen.find('img').attributes('src')).toBe('/storage/nueva.png');
        expect(conSprite.find('img').attributes('src')).toMatch(/^data:image\//);
    });

    it('V0_4_10 respaldo: large mantiene su variante de tamaño', () => {
        expect(draw(bySlug.ibai, { large: true }).classes()).toContain('large');
        expect(draw(bySlug.ibai).classes()).not.toContain('large');
    });
});

describe('UnitCard.vue (mesa, v0.4/10)', () => {
    const unit = (slug) => ({ uid: 'u1', id: slug, name: bySlug[slug].name, category: bySlug[slug].category, rarity: bySlug[slug].rarity, atk: 5, baseAtk: 5, hp: 5, maxHp: 5, baseHp: 5 });
    const mountUnit = (u, props = {}) => mount(UnitCard, { props: { unit: u, card: bySlug[u.id] ?? bySlug.grefg, ...props } });

    it('V0_4_10 retrato: la carta de la mesa dibuja el retrato de su carta', () => {
        expect(mountUnit(unit('grefg')).find('[data-testid="portrait"]').exists()).toBe(true);
    });

    it('V0_4_10 respaldo: la mesa usa art o el sprite si no hay retrato', () => {
        const w = mountUnit({ ...unit('grefg'), id: 'carta-nueva' });

        expect(w.find('[data-testid="portrait"]').exists()).toBe(false);
        expect(w.find('img').exists()).toBe(true);
        expect(mountUnit(unit('grefg'), { art: '/x.png' }).find('img').attributes('src')).toBe('/x.png');
    });
});

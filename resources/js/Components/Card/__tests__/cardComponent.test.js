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

    it('V0_4_10 contenido: las palabras clave del texto van resaltadas', () => {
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

    it('V0_4_10 respaldo: precedencia image_url, luego retrato, luego sprite (CAP02-F02-AC04, GAP-086)', () => {
        const nueva = { slug: 'carta-nueva', name: 'Nueva', category: 'meme', rarity: 'rara', cost: 2, atk: null, hp: null, text: 'Algo.', is_token: false };
        const canvas = vi.mocked(HTMLCanvasElement.prototype.getContext);
        canvas.mockClear();

        // Con retrato propio no se genera el sprite.
        draw(bySlug.ibai);
        expect(canvas).not.toHaveBeenCalled();

        // image_url gana al retrato (catálogo): una carta del catálogo con imagen subida muestra la imagen.
        const conImagen = draw({ ...bySlug.ibai, image_url: '/storage/ibai.png' });
        expect(conImagen.find('[data-testid="portrait"]').exists()).toBe(false);
        expect(conImagen.find('img').attributes('src')).toBe('/storage/ibai.png');
        expect(canvas).not.toHaveBeenCalled();

        // Sin retrato ni imagen se genera el sprite.
        const conSprite = draw(nueva);
        expect(conSprite.find('[data-testid="portrait"]').exists()).toBe(false);
        expect(canvas).toHaveBeenCalledWith('2d');
        expect(conSprite.find('img').attributes('src')).toBe('data:image/png;base64,AAAA');
        expect(draw({ ...nueva, image_url: '/storage/nueva.png' }).find('img').attributes('src')).toBe('/storage/nueva.png');
    });

    it('V0_4_10 marco: la épica lleva doble filo y la legendaria filo dorado en el CSS', () => {
        const vue = readFileSync(resolve(process.cwd(), 'resources/js/Components/Card/Card.vue'), 'utf8');

        expect(vue).toMatch(/\.rar-epica \{[^}]*inset 0 0 0 2px var\(--card-ink\), inset 0 0 0 4px var\(--r-epica-edge\)/s);
        expect(vue).toMatch(/\.rar-legendaria \{[^}]*inset 0 0 0 4px var\(--r-legendaria-edge\)/s);
    });

    it('V0_4_10 contenido: el nombre admite dos líneas y rompe palabras largas', () => {
        const vue = readFileSync(resolve(process.cwd(), 'resources/js/Components/Card/Card.vue'), 'utf8');
        const rule = vue.match(/\.pcard-name \{([^}]*)\}/)[1];

        expect(rule).toContain('-webkit-line-clamp: 2');
        expect(rule).toContain('overflow-wrap: anywhere');
        expect(rule).not.toContain('nowrap');
    });

    it('V0_4_10 invocación: el sello INVOCACIÓN mide al menos 9 px (estilo.md)', () => {
        const vue = readFileSync(resolve(process.cwd(), 'resources/js/Components/Card/Card.vue'), 'utf8');
        const size = vue.match(/\.pcard-seal \{[^}]*font-size:\s*(\d+)px/s);

        expect(Number(size[1])).toBeGreaterThanOrEqual(9);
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

    it('V0_4_10 respaldo: la mesa usa art, luego el retrato y luego el sprite', () => {
        const canvas = vi.mocked(HTMLCanvasElement.prototype.getContext);
        canvas.mockClear();

        const conArt = mountUnit(unit('grefg'), { art: '/x.png' });
        expect(conArt.find('[data-testid="portrait"]').exists()).toBe(false);
        expect(conArt.find('img').attributes('src')).toBe('/x.png');
        expect(canvas).not.toHaveBeenCalled();

        const sinRetrato = mountUnit({ ...unit('grefg'), id: 'otra-carta' });
        expect(sinRetrato.find('[data-testid="portrait"]').exists()).toBe(false);
        expect(canvas).toHaveBeenCalledWith('2d');
        expect(sinRetrato.find('img').attributes('src')).toBe('data:image/png;base64,AAAA');
    });

    it('V0_4_10 retrato: la clase del retrato de la mesa no la alcanza ningún selector de match.css', () => {
        const css = readFileSync(resolve(process.cwd(), 'resources/css/match.css'), 'utf8');
        const svg = mountUnit(unit('grefg')).find('[data-testid="portrait"]');
        const classes = svg.classes();

        expect(classes.length).toBeGreaterThan(0);
        expect(classes).not.toContain('portrait');
        for (const c of classes) expect(css, c).not.toMatch(new RegExp(`\\.${c}(?![\\w-])`));
    });
});

describe('Card.vue fondo vivo (v0.6/26, GAP-095)', () => {
    const read = (p) => readFileSync(resolve(process.cwd(), p), 'utf8');

    it('CAP23 Fondo vivo: una carta que se tiene lleva el fondo de su categoría y ningún filtro', () => {
        const vue = read('resources/js/Components/Card/Card.vue');
        const col = read('resources/js/Pages/Collection/Index.vue');
        const w = draw(bySlug.grefg);

        expect(w.classes()).toContain(`cat-${bySlug.grefg.category}`);
        expect(w.classes()).not.toContain('locked');
        expect(vue).toMatch(/\.pcard-art \{[^}]*radial-gradient\(circle at 50% 42%, var\(--g1\)/s);
        expect(col).not.toMatch(/grayscale|brightness/);
        expect(col).not.toContain('not-owned');
    });

    it('CAP23 Fondo vivo: la carta que no se tiene es una silueta oscura con «?» sin nombre ni texto', () => {
        const c = bySlug.grefg;
        const w = draw(c, { locked: true });

        expect(w.classes()).toContain('locked');
        expect(w.find('[data-testid="silhouette"]').text()).toBe('?');
        expect(w.find('[data-testid="portrait"]').exists()).toBe(false);
        expect(w.text()).not.toContain(c.name);
        expect(w.text()).not.toContain(c.text);
    });

    it('CAP21_F01_AC01 Contraste: el «?» de la silueta tiene al menos 4,5:1 sobre su fondo', () => {
        const css = read('resources/css/app.css');
        const hex = (n) => css.match(new RegExp(`--${n}: (#[0-9a-fA-F]{6});`))[1];
        const lum = (h) => {
            const [r, g, b] = [1, 3, 5].map((i) => parseInt(h.slice(i, i + 2), 16) / 255).map((v) => (v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4));
            return 0.2126 * r + 0.7152 * g + 0.0722 * b;
        };
        const [a, b] = [lum(hex('card-silhouette-mark')), lum(hex('card-silhouette'))].sort((x, y) => y - x);

        expect((a + 0.05) / (b + 0.05)).toBeGreaterThanOrEqual(4.5);
    });
});

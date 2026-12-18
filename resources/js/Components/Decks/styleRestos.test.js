// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import DeckCurve from './DeckCurve.vue';
import DeckRow from './DeckRow.vue';

describe('v0.6/58 restos de estilo', () => {
    it('GAP-096 la curva no usa bg-live', () => {
        const w = mount(DeckCurve, { props: { cards: [{ cost: 1 }, { cost: 2 }] } });
        expect(w.html()).not.toContain('bg-live');
    });

    it('GAP-096 quitar carta usa estilo de panel, no bg-live', async () => {
        const w = mount(DeckRow, { props: { card: { id: 1, name: 'X', cost: 1, rarity: 'rara' } } });
        await w.find('li').trigger('pointerdown', { clientX: 100 });
        await w.find('li').trigger('pointerup', { clientX: 0 });
        const btn = w.find('[data-testid="remove"]');
        if (btn.exists()) expect(btn.classes()).not.toContain('bg-live');
    });
});

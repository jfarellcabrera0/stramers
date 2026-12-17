import { describe, expect, it } from 'vitest';
import { cards } from '../../engine/__tests__/helpers.js';
import { STAGE_ONLY } from '../../engine/mechanics.js';
import { buildReport, formatReport } from '../report.js';

describe('informe de equilibrio', () => {
    it('CAP12_F02_AC01 el informe con la misma semilla es idéntico y cubre todas las cartas obtenibles', () => {
        const report = buildReport(cards, { games: 40, seed: 1 });
        const a = formatReport(report);
        const b = formatReport(buildReport(cards, { games: 40, seed: 1 }));

        expect(a).toBe(b);
        expect(report.rows).toHaveLength(cards.filter((c) => c.obtainable && !STAGE_ONLY.has(c.slug)).length);
        cards.filter((c) => c.obtainable && !STAGE_ONLY.has(c.slug)).forEach((c) => expect(a).toContain(`\`${c.slug}\``));
        expect(a).toContain('Victorias de quien empieza');
        expect(a).toContain('Mazos con la carta | Victoria en mazo | Canales que la jugaron | Victoria jugada');
        expect(report.rows[0]).toHaveProperty('deckG');
        expect(report.rows[0]).toHaveProperty('deckW');
        expect(report.rows[0]).toHaveProperty('playG');
        expect(report.rows[0]).toHaveProperty('playW');
    });
});

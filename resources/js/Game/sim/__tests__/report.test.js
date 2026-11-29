import { describe, expect, it } from 'vitest';
import { cards } from '../../engine/__tests__/helpers.js';
import { buildReport, formatReport } from '../report.js';

describe('informe de equilibrio', () => {
    it('CAP12_F02_AC01 el informe con la misma semilla es idéntico y cubre todas las cartas obtenibles', () => {
        const report = buildReport(cards, { games: 40, seed: 1 });
        const a = formatReport(report);
        const b = formatReport(buildReport(cards, { games: 40, seed: 1 }));

        expect(a).toBe(b);
        expect(report.rows).toHaveLength(cards.filter((c) => c.obtainable).length);
        cards.filter((c) => c.obtainable).forEach((c) => expect(a).toContain(`\`${c.slug}\``));
        expect(a).toContain('Victorias de quien empieza');
    });
});

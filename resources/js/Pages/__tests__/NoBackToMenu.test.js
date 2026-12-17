import { readFileSync } from 'node:fs';
import { describe, expect, it } from 'vitest';

// Las pantallas con barra de pestañas no repiten «Volver al menú» (v0.6/42).
const PAGES = ['Achievements/Index', 'Catalog/Index', 'Shop/Index', 'Collection/Index', 'Decks/Index', 'Admin/Cards/Index', 'Friends/Index', 'Profile/Show', 'Profile/Public', 'More'];

describe('CAP23 sin restos de la navegación antigua', () => {
    it.each(PAGES)('CAP23_F01_AC01 %s no tiene «Volver al menú»', (page) => {
        expect(readFileSync(new URL(`../${page}.vue`, import.meta.url), 'utf8')).not.toContain('Volver al menú');
    });
});

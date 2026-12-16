import { describe, expect, it } from 'vitest';
import { EXPANSIONS, validateExpansion } from '../index.js';

describe('archivos de expansión (v0.6/04)', () => {
    it('Validación: todos los archivos existentes son válidos', () => {
        for (const e of EXPANSIONS) expect(validateExpansion(e), e.id).toEqual([]);
    });

    it('Validación: un patrón desconocido falla', () => {
        expect(validateExpansion({ ...EXPANSIONS[0], patron: 'lluvia' })).toEqual(['patron desconocido: lluvia']);
    });

    it('Validación: un tipo de partículas desconocido falla', () => {
        expect(validateExpansion({ ...EXPANSIONS[0], particulas: 'humo' })).toEqual(['particulas desconocidas: humo']);
    });

    it('Validación: exige tres colores', () => {
        expect(validateExpansion({ ...EXPANSIONS[0], colores: ['#000000'] })).toEqual(['colores']);
    });
});

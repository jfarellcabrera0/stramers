// Curva de coste del mazo: cartas por coste, de 1 a 7 (el 7 agrupa los costes de 7 o más).
export const CURVE_MAX = 7;

export const costCurve = (cards) =>
    Array.from({ length: CURVE_MAX }, (_, i) => ({
        cost: i + 1,
        count: cards.filter((c) => Math.min(Math.max(c.cost, 1), CURVE_MAX) === i + 1).length,
    }));

export const bucket = (cost) => Math.min(Math.max(cost, 1), CURVE_MAX);

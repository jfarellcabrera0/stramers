import directo from './directo.js';

export const PATTERNS = ['scan', 'cielo', 'calor', 'glitch'];
export const PARTICLES = ['estrellas', 'brasas', 'barras'];

export const ESTADO_PROXIMAMENTE = 'proximamente';

const HEX = /^#[0-9a-fA-F]{6}$/;

/** Errores de un archivo de expansión; vacío si es válido. */
export function validateExpansion(e) {
    const errors = [];
    if (!e || typeof e !== 'object') return ['no es un objeto'];
    if (typeof e.id !== 'string' || e.id === '') errors.push('id');
    if (typeof e.nombre !== 'string' || e.nombre === '') errors.push('nombre');
    if (!Number.isInteger(e.numero) || e.numero < 1) errors.push('numero');
    if (!Array.isArray(e.colores) || e.colores.length !== 3 || !e.colores.every((c) => HEX.test(c))) errors.push('colores');
    if (!HEX.test(e.acento ?? '')) errors.push('acento');
    if (typeof e.emblema !== 'string' || e.emblema === '') errors.push('emblema');
    if (!PATTERNS.includes(e.patron)) errors.push(`patron desconocido: ${e.patron}`);
    if (!PARTICLES.includes(e.particulas)) errors.push(`particulas desconocidas: ${e.particulas}`);
    if (!HEX.test(e.explosion ?? '')) errors.push('explosion');
    if (e.estado !== undefined && e.estado !== ESTADO_PROXIMAMENTE) errors.push(`estado desconocido: ${e.estado}`);
    return errors;
}

/** Una expansión anunciada pero aún no disponible (GAP-094). */
export const isUpcoming = (e) => e?.estado === ESTADO_PROXIMAMENTE;

export const EXPANSIONS = [directo];
export const BASE_EXPANSION = directo;
export const UPCOMING_EXPANSIONS = EXPANSIONS.filter(isUpcoming);

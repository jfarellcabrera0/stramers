import directo from './directo.js';
import maraton from './maraton.js';
import subs from './subs.js';
import glitch from './glitch.js';

export const PATTERNS = ['scan', 'cielo', 'calor', 'glitch'];
export const PARTICLES = ['estrellas', 'brasas', 'barras'];

export const ESTADO_PROXIMAMENTE = 'proximamente';

const HEX = /^#[0-9a-fA-F]{6}$/;

const EMBLEM_SIZE = 24;

/** Emblema válido: trazado SVG de una tinta, imagen, o rejilla 24×24 con paleta. */
export function isValidEmblem(m) {
    if (typeof m === 'string') return m !== '';
    if (!m || typeof m !== 'object') return false;
    if (typeof m.imagen === 'string') return m.imagen !== '';
    const { rejilla, paleta } = m;
    if (!Array.isArray(rejilla) || rejilla.length !== EMBLEM_SIZE || !paleta || typeof paleta !== 'object') return false;
    return rejilla.every((row) => typeof row === 'string' && row.length === EMBLEM_SIZE && [...row].every((ch) => ch === '.' || HEX.test(paleta[ch] ?? '')));
}

/** Rectángulos (tramos horizontales del mismo color) de una rejilla de píxeles. */
export function gridRects({ rejilla, paleta }) {
    const rects = [];
    rejilla.forEach((row, y) => {
        let x = 0;
        while (x < row.length) {
            const ch = row[x];
            let end = x;
            while (end + 1 < row.length && row[end + 1] === ch) end++;
            if (ch !== '.') rects.push({ x, y, w: end - x + 1, fill: paleta[ch] });
            x = end + 1;
        }
    });
    return rects;
}

/** Errores de un archivo de expansión; vacío si es válido. */
export function validateExpansion(e) {
    const errors = [];
    if (!e || typeof e !== 'object') return ['no es un objeto'];
    if (typeof e.id !== 'string' || e.id === '') errors.push('id');
    if (typeof e.nombre !== 'string' || e.nombre === '') errors.push('nombre');
    if (!Number.isInteger(e.numero) || e.numero < 1) errors.push('numero');
    if (!Array.isArray(e.colores) || e.colores.length !== 3 || !e.colores.every((c) => HEX.test(c))) errors.push('colores');
    if (!HEX.test(e.acento ?? '')) errors.push('acento');
    if (!isValidEmblem(e.emblema)) errors.push('emblema');
    if (!PATTERNS.includes(e.patron)) errors.push(`patron desconocido: ${e.patron}`);
    if (!PARTICLES.includes(e.particulas)) errors.push(`particulas desconocidas: ${e.particulas}`);
    if (!HEX.test(e.explosion ?? '')) errors.push('explosion');
    if (e.estado !== undefined && e.estado !== ESTADO_PROXIMAMENTE) errors.push(`estado desconocido: ${e.estado}`);
    return errors;
}

/** Una expansión anunciada pero aún no disponible (GAP-094). */
export const isUpcoming = (e) => e?.estado === ESTADO_PROXIMAMENTE;

export const EXPANSIONS = [directo, maraton, subs, glitch];

/** Expansión de un sobre: la que nombra por id o, sin datos, la base (v0.6/52). */
export const expansionOf = (id) => EXPANSIONS.find((e) => e.id === id) ?? directo;
export const BASE_EXPANSION = directo;
export const UPCOMING_EXPANSIONS = EXPANSIONS.filter(isUpcoming);

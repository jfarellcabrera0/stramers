// Palabras clave del juego y su explicación (glosario de las reglas del prototipo).
// Único sitio con estos textos: la hoja de carta y las reglas los leen de aquí (CAP21-F02-AC03).
// `pattern` detecta la palabra tal como aparece en los textos de las cartas (incluidas sus formas verbales).
const L = '\\p{L}';

export const KEYWORDS = [
    { id: 'silencio', label: 'Silencio', pattern: 'silenci(?:o|a|ar|ado)', text: 'El creador pierde su texto y sus efectos (no sus mejoras de daño o vida).' },
    { id: 'inmune', label: 'Inmune', pattern: 'inmunes?', text: 'No recibe daño. Los efectos de destruir sí le afectan.' },
    { id: 'evasion', label: 'Evasión', pattern: 'evasi[oó]n(?: \\d+%)?', text: 'Probabilidad de esquivar cada golpe.' },
    { id: 'aturdido', label: 'Aturdido', pattern: 'atur(?:dido|de|dir)', text: 'No puede atacar en su siguiente turno.' },
    { id: 'explosivo', label: 'Explosivo', pattern: 'explosivo', text: 'El creador que lo ataque queda destruido.' },
    { id: 'robavida', label: 'Robavida', pattern: 'robavida', text: 'Recuperas tantos viewers como daño haga.' },
    { id: 'gacha', label: 'Gacha', pattern: 'gacha', text: 'Efecto al azar entre varios.' },
    { id: 'record', label: 'Récord', pattern: 'r[eé]cord', text: 'Si TheGrefg sigue en mesa al empezar 3 de tus turnos, ganas.' },
    { id: 'al_entrar', label: 'Al entrar', pattern: 'al entrar', text: 'Se activa cuando juegas la carta.' },
];

const regex = new RegExp(`(?<!${L})(${KEYWORDS.map((k) => `(?<${k.id}>${k.pattern})`).join('|')})(?!${L})`, 'giu');

// Parte un texto en trozos `{ text }` o `{ text, keyword }` (id de la palabra clave).
export function splitKeywords(text) {
    if (!text) return [];
    const parts = [];
    let last = 0;
    for (const m of text.matchAll(regex)) {
        if (m.index > last) parts.push({ text: text.slice(last, m.index) });
        parts.push({ text: m[0], keyword: KEYWORDS.find((k) => m.groups[k.id] !== undefined).id });
        last = m.index + m[0].length;
    }
    if (last < text.length) parts.push({ text: text.slice(last) });
    return parts;
}

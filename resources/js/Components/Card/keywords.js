// Palabras clave del juego y su explicación (glosario de las reglas del prototipo).
// Único sitio con estos textos: hoy los lee la hoja de carta y los leerá la pantalla de reglas, que aún no existe (CAP21-F02-AC03).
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

// Sin lookbehind (Safari < 16.4 no lo admite): el carácter previo se consume y se descarta con `pre`.
const regex = new RegExp(`(?<pre>^|[^${L}])(${KEYWORDS.map((k) => `(?<${k.id}>${k.pattern})`).join('|')})(?!${L})`, 'giu');

// Parte un texto en trozos `{ text }` o `{ text, keyword }` (id de la palabra clave).
export function splitKeywords(text) {
    if (!text) return [];
    const parts = [];
    let last = 0;
    for (const m of text.matchAll(regex)) {
        const start = m.index + m.groups.pre.length;
        if (start > last) parts.push({ text: text.slice(last, start) });
        const word = m[0].slice(m.groups.pre.length);
        parts.push({ text: word, keyword: KEYWORDS.find((k) => m.groups[k.id] !== undefined).id });
        last = start + word.length;
    }
    if (last < text.length) parts.push({ text: text.slice(last) });
    return parts;
}

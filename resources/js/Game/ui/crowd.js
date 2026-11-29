// El público de cada canal: cada viewer es una personita pixelada (sprite generado, sin archivos).
const PERSON = [' hhh ', 'hsssh', ' sss ', '  s  ', ' bbb ', 'bbbbb', 'b b b'];
const PERSON_COLORS = [
    { h: '#3b2a1e', s: '#e8b48a', b: '#c94b4b' }, { h: '#d9a43a', s: '#f0c8a0', b: '#4a90b8' },
    { h: '#14121c', s: '#a8724f', b: '#5a9a4a' }, { h: '#8a5cc7', s: '#e8b48a', b: '#d9a43a' },
    { h: '#c94b4b', s: '#f0c8a0', b: '#8a5cc7' }, { h: '#5b3a2a', s: '#7a4e33', b: '#4fb8a8' },
];
const cache = new Map();

/** Variante 'off' para el viewer que se ha ido; un número para los que siguen. Devuelve un data URL. */
export function person(variant) {
    if (cache.has(variant)) return cache.get(variant);
    const canvas = document.createElement('canvas');
    canvas.width = 5;
    canvas.height = 7;
    const g = canvas.getContext('2d');
    const pal = variant === 'off' ? { h: '#3a3446', s: '#3a3446', b: '#3a3446' } : PERSON_COLORS[variant];
    PERSON.forEach((row, y) => [...row].forEach((ch, x) => {
        if (ch !== ' ') {
            g.fillStyle = pal[ch];
            g.fillRect(x, y, 1, 1);
        }
    }));
    const url = canvas.toDataURL();
    cache.set(variant, url);

    return url;
}

/** Qué sprite lleva el viewer número `i` del canal (con la gente que queda). */
export const viewerVariant = (i, viewers, ai) => (i < viewers ? (i * 7 + (ai ? 3 : 0)) % PERSON_COLORS.length : 'off');

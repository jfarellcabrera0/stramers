import { splitKeywords } from './keywords.js';

export const CATEGORY_LABEL = {
    streamer: 'Streamer',
    youtuber: 'YouTuber',
    meme: 'Meme',
    construccion: 'Construcción',
};

export const RARITY_LABEL = {
    comun: 'Común',
    rara: 'Rara',
    epica: 'Épica',
    legendaria: 'Legendaria',
};

/** Creadores y construcciones tienen daño y vida; los memes no. */
export const hasStats = (card) => card.category !== 'meme';

/** Filtros combinables: una carta pasa si cumple todos los filtros elegidos (null = sin filtro). */
export function filterCards(cards, { category = null, rarity = null } = {}) {
    return cards.filter((card) => (!category || card.category === category) && (!rarity || card.rarity === rarity));
}

/** Los colores de rareza viven como tokens `--r-<rareza>` (app.css); el rombo y el marco los leen por la clase `rar-<rareza>`. */
export const RARITIES = ['comun', 'rara', 'epica', 'legendaria'];

/** Épica y legendaria llevan remaches en las esquinas; solo la legendaria brilla (v0.4/10). */
export const hasRivets = (card) => card.rarity === 'epica' || card.rarity === 'legendaria';

/** Trozos del texto de una carta con sus palabras clave marcadas; los dos puntos que siguen a la palabra entran en el resalte. */
export function highlightText(text) {
    const parts = [];
    for (const part of splitKeywords(text)) {
        const prev = parts[parts.length - 1];
        if (!part.keyword && prev?.keyword && part.text.startsWith(':')) {
            prev.text += ':';
            part.text = part.text.slice(1);
        }
        if (part.text !== '' || part.keyword) parts.push({ ...part });
    }

    return parts.filter((p) => p.text !== '');
}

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

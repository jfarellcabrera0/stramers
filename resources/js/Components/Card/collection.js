import { BASE_EXPANSION, EXPANSIONS, isUpcoming } from '@/data/expansions/index.js';

// Las cartas aún no declaran expansión: todas son del set base (GAP-095, defecto declarado en el PR).
export const expansionOf = (card) => card.expansion ?? BASE_EXPANSION.id;

/** Expansiones disponibles con su progreso: cartas que tiene y cartas que existen. Las que aún no tienen cartas no salen (v0.6/39). */
export function progressByExpansion(cards) {
    return EXPANSIONS.filter((e) => !isUpcoming(e))
        .map((e) => {
            const mine = cards.filter((c) => expansionOf(c) === e.id);
            return { id: e.id, nombre: e.nombre, owned: mine.filter((c) => c.owned).length, total: mine.length };
        })
        .filter((e) => e.total > 0);
}

/** Filtros por expansión, rareza y coste (7 = «7 o más») y búsqueda por nombre. Las que faltan solo se buscan por filtros: no tienen nombre visible. */
export function filterCards(cards, { expansion = '', rarity = '', cost = '', query = '' }) {
    const q = query.trim().toLowerCase();
    // Primero las que tiene y luego las que faltan, cada grupo en el orden del catálogo (v0.6/39).
    const ordered = [...cards.filter((c) => c.owned), ...cards.filter((c) => !c.owned)];
    return ordered.filter((c) => {
        if (expansion && expansionOf(c) !== expansion) return false;
        if (rarity && c.rarity !== rarity) return false;
        if (cost !== '' && (cost === 7 ? c.cost < 7 : c.cost !== cost)) return false;
        if (q && !(c.owned && c.name.toLowerCase().includes(q))) return false;
        return true;
    });
}

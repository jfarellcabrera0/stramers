// Pestañas de la barra inferior (CAP20-F02-AC01). La activa se calcula por ruta (URL), no por estado.
// GAP-094: 4 pestañas (Sobres, Colección, Mazos, Ajustes). Inicio (/menu) se abre con el logo de la barra superior.
export const TABS = [
    { key: 'packs', label: 'Sobres', route: 'shop.index', icon: 'shop', prefixes: ['/tienda'] },
    { key: 'collection', label: 'Colección', route: 'collection.index', icon: 'collection', prefixes: ['/coleccion', '/catalogo'] },
    { key: 'decks', label: 'Mazos', route: 'decks.index', icon: 'decks', prefixes: ['/mazos'] },
    { key: 'settings', label: 'Ajustes', route: 'settings.index', icon: 'more', prefixes: ['/ajustes', '/mas'] },
];

// Una ruta que no es de otra pestaña (amigos, mensajes, logros, perfiles, cuenta, administración, menú) cuelga de Ajustes.
export function activeTab(url) {
    const path = String(url ?? '').split(/[?#]/)[0];
    const tab = TABS.find((t) => t.prefixes.some((p) => path === p || path.startsWith(`${p}/`)));

    return tab ? tab.key : 'settings';
}

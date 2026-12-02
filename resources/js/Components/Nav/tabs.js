// Pestañas de la barra inferior (CAP20-F02-AC01). La activa se calcula por ruta (URL), no por estado.
export const TABS = [
    { key: 'menu', label: 'Inicio', route: 'menu', icon: 'menu', prefixes: ['/menu'] },
    { key: 'collection', label: 'Colección', route: 'collection.index', icon: 'collection', prefixes: ['/coleccion', '/mazos', '/catalogo'] },
    { key: 'shop', label: 'Tienda', route: 'shop.index', icon: 'shop', prefixes: ['/tienda'] },
    { key: 'friends', label: 'Amigos', route: 'friends.index', icon: 'friends', prefixes: ['/amigos', '/mensajes'] },
    { key: 'more', label: 'Más', route: 'more', icon: 'more', prefixes: ['/mas'] },
];

// Una ruta que no es de otra pestaña (logros, perfiles, cuenta, administración) cuelga de «Más».
export function activeTab(url) {
    const path = String(url ?? '').split(/[?#]/)[0];
    const tab = TABS.find((t) => t.prefixes.some((p) => path === p || path.startsWith(`${p}/`)));

    return tab ? tab.key : 'more';
}

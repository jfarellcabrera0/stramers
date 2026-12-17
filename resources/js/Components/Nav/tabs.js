// Pestañas de la barra inferior (CAP20-F02-AC01, v0.6/22, GAP-095). La activa se calcula por ruta (URL), no por estado.
// Cinco pestañas: Inicio, Colección (cartas y mazos), Tienda, Amigos y Perfil (perfil, ajustes, logros, cuenta, administración).
export const TABS = [
    { key: 'home', label: 'Inicio', route: 'menu', icon: 'menu', prefixes: ['/menu'] },
    { key: 'collection', label: 'Colección', route: 'collection.index', icon: 'collection', prefixes: ['/coleccion', '/catalogo', '/mazos'] },
    { key: 'shop', label: 'Tienda', route: 'shop.index', icon: 'shop', prefixes: ['/tienda'] },
    { key: 'friends', label: 'Amigos', route: 'friends.index', icon: 'friends', prefixes: ['/amigos', '/mensajes'] },
    { key: 'profile', label: 'Perfil', route: 'more', icon: 'more', prefixes: ['/mas', '/ajustes', '/logros', '/jugadores', '/user', '/admin'] },
];

// Una ruta que no es de otra pestaña (cuenta, administración, etc.) cuelga de Perfil.
export function activeTab(url) {
    const path = String(url ?? '').split(/[?#]/)[0];
    const tab = TABS.find((t) => t.prefixes.some((p) => path === p || path.startsWith(`${p}/`)));

    return tab ? tab.key : 'profile';
}

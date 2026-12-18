// Texto de estado de un amigo (v0.6/48, GAP-095).
export const isOnline = (f) => f.status === 'menu' || f.status === 'playing';

const ago = (iso) => {
    if (!iso) return 'Sin conexión reciente';
    const minutes = Math.max(1, Math.floor((Date.now() - new Date(iso).getTime()) / 60000));
    if (minutes < 60) return `Hace ${minutes} min`;
    const hours = Math.floor(minutes / 60);
    return hours < 24 ? `Hace ${hours} h` : `Hace ${Math.floor(hours / 24)} d`;
};

export const activity = (friend) => {
    if (friend.status === 'playing') return `Jugando · turno ${friend.turn}`;
    if (friend.status === 'menu') return 'En el menú';
    return ago(friend.lastSeenAt);
};

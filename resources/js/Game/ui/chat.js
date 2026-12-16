// Chat del directo simulado (CAP08): reacciona a lo que pasa en la partida. No es mensajería entre jugadores.
// Todo el azar de aquí es solo de ambientación y no afecta a las reglas del motor.

export const VIEWERS = [
    'xX_Manco_Xx', 'PanConTomate', 'LaTiaDelChat', 'modo_lurker', 'ElBicho777', 'GatoConGafas', 'NoSoyUnBot', 'Paquito_GG',
    'SrDonPepe', 'kebab_lover', 'ratatouille99', 'AbuelaFan', 'tryhardito', 'memelord_es', 'ChurrosConChoco', 'NPC_numero4',
    'cholo_gamer', 'luna_lunera', 'pixelado', 'el_de_la_moto', 'quesadilla_rk', 'zapatilla_voladora',
];
export const COLORS = ['#ff6b6b', '#4dabf7', '#69db7c', '#ffd43b', '#da77f2', '#ff922b', '#38d9a9', '#f783ac', '#a9e34b', '#74c0fc'];
export const MODS = new Set(['LaTiaDelChat', 'SrDonPepe']);
export const SUBS = new Set(['PanConTomate', 'GatoConGafas', 'AbuelaFan', 'luna_lunera', 'Paquito_GG']);
export const EMOTES = ['JAJA', 'F', 'GG', 'POG', 'XD', 'W', 'L', '+1', 'EZ', '???', 'CLIP', 'NOOO'];

export const LINES = {
    streamer: { me: ['vamooos {card}', '{card} es mi streamer fav', 'QUÉ FICHAJE', '{card} POR FIN', 'ese {card} viene a liarla POG'], rival: ['uff {card} del rival', 'cuidado con {card}', '{card} es un vendehumo', 'odio a {card} XD'] },
    youtuber: { me: ['suscrito a {card} desde 2015', '{card} sube vídeo, todos a verlo', 'like y campanita para {card}', 'el vídeo de {card} es top'], rival: ['ese {card} hace clickbait', 'no le des visitas a {card}', '{card} otra vez?? ???'] },
    meme: { me: ['JAJAJAJA {card}', '{card} XD', 'clip de eso CLIP', 'el {card} más limpio que he visto', 'ME MEO JAJA'], rival: ['nooo el {card}', '{card} a ti?? NOOO', 'te han hecho {card} JAJA', 'qué falta de respeto XD'] },
    construccion: { me: ['qué setup más bonito', 'tour por {card} cuándo?', 'me mudo a {card}'], rival: ['el rival tiene mejor setup L', '{card} del rival da envidia'] },
    kill: { me: ['F', 'F en el chat', 'F por {card}', 'descansa {card} F', 'se le cayó el wifi a {card} XD'], rival: ['ADIÓS {card}', 'chao {card} JAJA', 'baneado {card}', 'EZ', 'fuera {card} W'] },
    hit: ['buen golpe', 'directo a los viewers', '+1', 'así se hace'],
    bigHit: ['ESO DOLIÓ', 'Q HA PASADOOO', 'CLIP CLIP CLIP', 'menuda paliza POG', '-{n} de golpe NOOO'],
    gotHit: ['nooo', 'uff', 'defiéndete hermano', 'manco XD', 'pon a alguien delante'],
    meLow: ['estamos cooked', 'se viene la L', 'confío en ti', 'no te rindas', 'chat, rezad'],
    rivalLow: ['ya es tuyo', 'remátalo', 'GG ya', 'que no se escape', 'huele a W'],
    win: ['GG', 'GG WP', 'W streamer', 'EZ', 'QUÉ CRACK', 'CLIP', 'otra otra otra'],
    lose: ['GG', 'L', 'la próxima será', 'manco (es broma) XD', 'F', 'revancha!!'],
    draw: ['??? empate', 'qué acaba de pasar', 'los dos KO JAJA'],
    ambient: ['hola chat', 'primera vez por aquí', 'qué juego es este?', 'saludos desde Murcia', 'alguien más viendo en clase?', 'quién va ganando?',
        'tremendo directo', 'pon música', 'lurkeando un rato', 'buenas buenas', 'cuándo sale el juego?', 'el chat está on fire', 'llevo 3 horas aquí XD',
        'ese mazo está roto', 'mod banea al manco', 'IlloJuan cuándo??', 'Knekro tira la gacha ya'],
    stageReplaced: { me: ['{card} se lo lleva todo, fuera el otro escenario', 'cambio de escenario: {card} POG', 'nuevo plató: {card} W'], rival: ['nos han cambiado el escenario a {card} NOOO', 'el rival echa el escenario, {card} L', 'mi plató!! ahora {card} XD'] },
    combo: ['COMBOOOO', 'ILLOJUAN EN LA MESA', 'CLIP CLIP CLIP', 'Q HA PASADOOO', 'esto es ilegal XD', 'POG POG POG'],
};

export const DONATIONS = ['no te rindas', 'aún se puede', 'el chat está contigo', 'que empiece la remontada', 'confío en ti crack', 'esto se gira, ya verás', 'no me hagas perder la apuesta XD'];

const BIG = ['stageReplaced', 'win', 'lose', 'bigHit', 'meLow', 'rivalLow', 'combo'];

export const fillTemplate = (template, ctx) => template.replace('{card}', ctx.card || '').replace('{n}', ctx.n || '');

/**
 * Reacciones del chat a los eventos de una acción: [{ type, ctx }]. `nameOf(uid)` da el nombre de un creador.
 * `mine` indica de qué lado ocurre algo (true = tu canal, false = el rival). `me` es el canal de quien mira (CAP18-F02-AC07).
 */
export function reactionsFor(events, nameOf, cards, me = 0) {
    const out = [];
    const attacked = events.some((e) => e.type === 'attack');

    for (const e of events) {
        switch (e.type) {
            case 'play':
                out.push({ type: e.category, ctx: { card: cards[e.card]?.name, mine: e.channel === me } });
                break;
            case 'death':
                out.push({ type: 'kill', ctx: { card: nameOf(e.uid), mine: e.channel === me } });
                break;
            case 'damage':
                if (e.target !== 'face') break;
                if (e.channel !== me) out.push({ type: attacked && e.amount >= 5 ? 'bigHit' : 'hit', ctx: { n: e.amount } });
                else out.push({ type: 'gotHit', ctx: { n: e.amount } });
                break;
            case 'stageSet':
                if (e.replaced) out.push({ type: 'stageReplaced', ctx: { card: cards[e.card]?.name, mine: e.channel === me } });
                break;
            case 'lowViewers':
                out.push({ type: e.channel !== me ? 'rivalLow' : 'meLow', ctx: {} });
                break;
            case 'combo':
                out.push({ type: 'combo', ctx: {} });
                break;
            case 'over':
                out.push({ type: e.result, ctx: {} });
                break;
        }
    }

    return out;
}

/** Mensajes que escribe el chat para una reacción: lista de textos (1 a 3, o 3 a 5 si es algo grande). */
export function messagesFor(reaction, rand = Math.random) {
    let pool = LINES[reaction.type];
    if (!pool) return [];
    if (!Array.isArray(pool)) pool = reaction.ctx.mine ? pool.me : pool.rival;
    const n = BIG.includes(reaction.type) ? 3 + Math.floor(rand() * 3) : 1 + Math.floor(rand() * 2);

    return Array.from({ length: n }, () => fillTemplate(pool[Math.floor(rand() * pool.length)], reaction.ctx));
}

export const colorOf = (user) => COLORS[VIEWERS.indexOf(user) % COLORS.length];
export const badgeOf = (message) => (message.streamer ? 'STREAMER' : MODS.has(message.user) ? 'MOD' : SUBS.has(message.user) ? 'SUB' : null);

/** Respuesta del chat a lo que escribe el jugador. */
export function replyPool(text) {
    if (/hola|buenas/i.test(text)) return ['holaaa', 'buenas!!', 'hola streamer'];
    if (/\?/.test(text)) return ['sí', 'no', 'depende XD', 'pregúntale al mod'];

    return ['+1', 'W', 'XD', 'jajaja', 'tal cual', 'facts'];
}

/** Parte un texto en trozos normales y emotes, para pintarlos distinto. */
export const splitEmotes = (text) => text.split(' ').map((word) => ({ word, emote: EMOTES.includes(word) }));

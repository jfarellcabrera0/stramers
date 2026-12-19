// Jugada del rival visible (v0.6/63): la carta que juega el rival (IA o amigo) se muestra en grande antes de aplicar su efecto,
// con sus objetivos marcados, y las últimas jugadas de la partida quedan en una tira. Lógica pura (sin DOM).

export const SCENE_UNIT_MS = 1800;
export const SCENE_MEME_MS = 2400;
export const HISTORY_MAX = 5;

/** Un creador se muestra 1800 ms; un meme (o cualquier carta que no es creador), 2400 ms. */
export const sceneMs = (kind) => (kind === 'unit' ? SCENE_UNIT_MS : SCENE_MEME_MS);

/**
 * La carta que juega el rival en un paso, si la hay: `{card, channel, kind, targets}`. `targets` son los objetivos de su efecto:
 * uids de creadores y `face{canal}` para un canal. Se leen de los eventos del paso (daño, curación, mejora, KO, silencio).
 */
export function sceneOf(events, cards, me = 0) {
    const play = events.find((e) => e.type === 'play' && e.channel !== me);
    if (!play) return null;
    const targets = new Set();
    for (const e of events) {
        if (['damage', 'heal'].includes(e.type)) targets.add(e.target === 'face' ? `face${e.channel}` : e.target);
        else if (['buff', 'destroy', 'silence'].includes(e.type)) targets.add(e.uid);
    }

    return { card: play.card, channel: play.channel, kind: cards[play.card]?.isUnit ? 'unit' : 'meme', targets: [...targets] };
}

/** Las jugadas (`play`) de unos eventos, de los dos canales, como entradas de la tira. */
export const playsOf = (events, cards) => events.filter((e) => e.type === 'play').map((e) => ({ card: e.card, channel: e.channel, kind: cards[e.card]?.isUnit ? 'unit' : 'meme' }));

/** Añade jugadas a la tira: la más reciente primero y como mucho `HISTORY_MAX`. */
export const pushHistory = (history, plays) => [...plays].reverse().concat(history).slice(0, HISTORY_MAX);

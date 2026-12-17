// Estadísticas de una partida para los logros (CAP14-F01-AC05, GAP-018, GAP-029). Salen solo del estado y de los
// eventos del motor, en el servidor: nada de lo que envíe el navegador interviene. Solo cuentan hechos del jugador
// (canal 0), así que no revelan nada de la mano ni del mazo de la IA.
//
//   newTally(state)                 -> acumulador nuevo, a partir del estado de partida
//   track(tally, state, events)     -> acumulador actualizado tras un paso del motor (una acción), sin mutar el anterior
//   statsOf(tally, state)           -> { maxDeficitOvercome, grefgRecord, illoCombo, cardsPlayed, damageDealt, topDamageSource }
const PLAYER = 0;

/** Viewers que el jugador va por detrás de la IA (negativo si va por delante). */
const deficitOf = (state) => state.channels[1 - PLAYER].viewers - state.channels[PLAYER].viewers;

export const newTally = (state) => ({ maxDeficit: Math.max(0, deficitOf(state)), combo: false, dealt: 0, taken: {} });

/** Con `previous` nulo (partida creada antes de llevar acumulador) arranca desde el estado actual. */
export function track(previous, state, events) {
    const tally = previous ?? newTally(state);

    // Daño a los viewers (v0.6/32): el que hace el jugador al rival y, por carta de origen, el que recibe.
    let dealt = tally.dealt ?? 0;
    const taken = { ...(tally.taken ?? {}) };
    for (const e of events) {
        if (e.type !== 'damage' || e.target !== 'face') continue;
        if (e.channel === PLAYER) taken[e.source] = (taken[e.source] ?? 0) + e.amount;
        else dealt += e.amount;
    }

    return {
        maxDeficit: Math.max(tally.maxDeficit, deficitOf(state)),
        combo: tally.combo || events.some((e) => e.type === 'combo' && e.channel === PLAYER),
        dealt,
        taken,
    };
}

/** La carta que más daño a los viewers hizo al jugador (la primera en aparecer si empatan); null si no recibió ninguno. */
const topSource = (taken) => Object.entries(taken).reduce((best, [slug, n]) => (n > (best?.[1] ?? 0) ? [slug, n] : best), null)?.[0] ?? null;

/**
 * Estadísticas de la partida terminada.
 * - `maxDeficitOvercome`: el mayor número de viewers que el jugador fue por detrás, si ganó; 0 si no.
 * - `grefgRecord`: ganó porque su TheGrefg completó el récord.
 * - `illoCombo`: hizo el combo de IlloJuan (LMDShow + CameraCafé) en su mesa, ganase o no.
 */
export const statsOf = (tally, state) => ({
    damageDealt: tally.dealt ?? 0,
    topDamageSource: topSource(tally.taken ?? {}),
    cardsPlayed: state.channels[PLAYER].played.slice(),
    maxDeficitOvercome: state.over === 'win' ? tally.maxDeficit : 0,
    grefgRecord: state.over === 'win' && state.overReason === 'grefg',
    illoCombo: tally.combo,
});

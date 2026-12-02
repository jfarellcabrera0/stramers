// Primer turno de la IA animado (CAP11-F01-AC16, GAP-034): si empieza la IA, el servidor manda en la partida nueva (`seq` 0)
// `initialView` (lo que el jugador veía antes de ese turno) y `steps` (sus acciones). La pantalla abre en `initialView` y los reproduce.
// Una recarga con la reproducción ya empezada abre en el estado final sin repetirla (GAP-035, GAP-066): la marca vive en
// `sessionStorage` y, si no está disponible, se repite la reproducción (inocuo: el jugador aún no ha actuado).
import { hasSteps } from './aiSteps.js';

const key = (matchId) => `stramers:opening:${matchId}`;

function played(matchId) {
    try {
        return matchId != null && sessionStorage.getItem(key(matchId)) === '1';
    } catch {
        return false;
    }
}

/** Marca que la reproducción de esta partida ya empezó: una recarga no la repite. */
export function markOpeningPlayed(matchId) {
    try {
        if (matchId != null) sessionStorage.setItem(key(matchId), '1');
    } catch {
        // sin almacenamiento: la recarga repetirá la reproducción
    }
}

/** Hay primer turno de la IA que reproducir: partida nueva con vista previa, pasos con `view` y sin reproducción previa. */
export const hasOpening = (initial, matchId) => initial.seq === 0 && !!initial.initialView && hasSteps(initial) && !played(matchId);

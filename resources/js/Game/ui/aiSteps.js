// Turno de la IA acción a acción (CAP11-F01-AC15): el servidor manda `steps: [{ events, view }]`, uno por acción de la IA,
// y el navegador los reproduce con el ritmo de v0.1 (pausa, embestida antes de cada ataque, efectos, sonido y chat).
// Con `prefers-reduced-motion` los pasos se muestran seguidos, sin pausas.

/**
 * Pausas del ritmo de v0.6/61 (cifras de la persona responsable, 2026-12-18; sustituyen a las de v0.1: 700, 800 y 650 ms):
 * antes de la primera acción, tras jugar una carta y tras atacar. Antes de cada embestida, el atacante y su objetivo
 * quedan marcados `AI_ANNOUNCE_MS`.
 */
export const AI_FIRST_PAUSE_MS = 1200;
export const AI_PLAY_PAUSE_MS = 1400;
export const AI_ATTACK_PAUSE_MS = 1200;
export const AI_ANNOUNCE_MS = 500;

const reducedMotion = () => !!window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

/** Hay pasos reproducibles: todos traen `view`. Sin `view` (respuesta de más de 64 KB, GAP-035) o sin `steps` (partida guardada antes de v0.2.1) se presenta de golpe. */
export const hasSteps = (response) => Array.isArray(response.steps) && response.steps.length > 0 && response.steps.every((step) => step.view);

/** Todos los eventos de una respuesta, en orden: la acción del jugador y las de la IA. */
export const allEvents = (response) => [...response.events, ...(response.steps ?? []).flatMap((step) => step.events)];

/**
 * El ataque del rival (el canal que no es `me`: la IA o el otro jugador) de un paso, si lo hay, como claves de las casillas
 * de la mesa para la embestida. Su cara objetivo es la mía, `face{me}`.
 */
export function aiAttackOf(events, me = 0) {
    const attack = events.find((e) => e.type === 'attack' && e.channel !== me);

    return attack ? { attacker: String(attack.attacker), target: attack.target === 'face' ? `face${me}` : String(attack.target) } : null;
}

/**
 * Reproduce los pasos en orden. `show(step)` pinta el paso; `announce(attacker, target)` marca atacante y objetivo y devuelve la función que los desmarca;
 * `scene(step)` (v0.6/63) muestra la carta que juega el rival y devuelve una promesa que se resuelve al cerrarse, antes de pintar el paso;
 * `lunge(attacker, target)` anima la embestida y se espera antes de pintarlo; `alive()` dice si la pantalla sigue montada. Devuelve false si se interrumpió.
 */
export async function playSteps(steps, { show, lunge, alive, announce = null, scene = null, me = 0 }) {
    const reduced = reducedMotion();
    if (!reduced) await wait(AI_FIRST_PAUSE_MS);
    for (const [i, step] of steps.entries()) {
        if (!alive()) return false;
        const attack = aiAttackOf(step.events, me);
        if (attack) {
            const clear = announce?.(attack.attacker, attack.target);
            try {
                if (!reduced) await wait(AI_ANNOUNCE_MS);
            } finally {
                clear?.();
            }
            if (!alive()) return false;
            await lunge(attack.attacker, attack.target);
        }
        if (!alive()) return false;
        if (scene) await scene(step);
        if (!alive()) return false;
        show(step);
        if (!reduced && i < steps.length - 1) await wait(attack ? AI_ATTACK_PAUSE_MS : AI_PLAY_PAUSE_MS);
    }

    return true;
}

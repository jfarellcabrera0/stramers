// Turno de la IA acción a acción (CAP11-F01-AC15): el servidor manda `steps: [{ events, view }]`, uno por acción de la IA,
// y el navegador los reproduce con el ritmo de v0.1 (pausa, embestida antes de cada ataque, efectos, sonido y chat).
// Con `prefers-reduced-motion` los pasos se muestran seguidos, sin pausas.

/**
 * Pausas de v0.1 (`runAi`, prototipo): 700 ms antes de la primera acción, 800 tras jugar una carta y 650 tras atacar.
 * La sección «Diseño» de la unidad dice ~450 ms, pero manda el AC15 («pausas de v0.1», GAP-035).
 */
export const AI_FIRST_PAUSE_MS = 700;
export const AI_PLAY_PAUSE_MS = 800;
export const AI_ATTACK_PAUSE_MS = 650;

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
 * Reproduce los pasos en orden. `show(step)` pinta el paso; `lunge(attacker, target)` anima la embestida y se espera antes
 * de pintarlo; `alive()` dice si la pantalla sigue montada. Devuelve false si se interrumpió.
 */
export async function playSteps(steps, { show, lunge, alive, me = 0 }) {
    const reduced = reducedMotion();
    if (!reduced) await wait(AI_FIRST_PAUSE_MS);
    for (const [i, step] of steps.entries()) {
        if (!alive()) return false;
        const attack = aiAttackOf(step.events, me);
        if (attack) await lunge(attack.attacker, attack.target);
        if (!alive()) return false;
        show(step);
        if (!reduced && i < steps.length - 1) await wait(attack ? AI_ATTACK_PAUSE_MS : AI_PLAY_PAUSE_MS);
    }

    return true;
}

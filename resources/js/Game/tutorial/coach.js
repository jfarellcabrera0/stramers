// Qué aviso del tutorial toca mostrar ahora (CAP22-F01-AC02): primero los informativos del paso (con «Siguiente», solo en el navegador), después
// el aviso de la acción y, si ya se eligió la carta o el creador y falta el objetivo, el aviso de elegirlo (`pick`).
import { stepAt } from './steps.js';

/**
 * @param {{step: number, done: boolean}|null} tutorial lo que manda el servidor (pasos de acción hechos)
 * @param {number} introSeen cuántos avisos informativos de este paso ya ha pasado con «Siguiente»
 * @param {boolean} picking hay una carta o un creador elegido, a la espera del objetivo
 * @returns {{highlight: string, text: string, next: boolean}|null}
 */
export function coachFor(tutorial, introSeen, picking) {
    if (!tutorial || tutorial.done) return null;
    const { step, intro } = stepAt(tutorial.step);
    if (introSeen < intro.length) return { highlight: intro[introSeen].highlight, text: intro[introSeen].text, next: true };
    if (!step) return null;
    if (picking && step.pick) return { ...step.pick, next: false };

    return { highlight: step.highlight, text: step.text, next: false };
}

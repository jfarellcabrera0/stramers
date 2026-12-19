// Cola de animaciones del cliente (v0.6/01). Cinco gestos con las duraciones de la dirección de arte:
// POP 140 ms, DESLIZAR 220 ms, SACUDIDA 350 ms (2–8 px), GIRO 450 ms y HIT-STOP 70 ms.
// Contrato compartido: `useAnimations()` → `{ play(gesto, el, opciones), skip(), reducedMotion }`.
// - `play` devuelve una promesa que se resuelve al acabar el gesto. Por defecto se encolan (uno tras otro);
//   con `{ parallel: true }` arrancan ya y no esperan a la cola.
// - `skip()` termina al instante lo que está en curso y lo encolado: el estado final es el mismo, sin esperas.
// - Con `prefers-reduced-motion` no se anima nada (ni sacudidas ni destellos): `play` se resuelve al momento.

export const GESTURES = { pop: 140, slide: 220, shake: 350, flip: 450, hitstop: 70 };

// Curva por defecto suave (v0.6/60); todos los gestos usan curvas continuas (v0.6/65).
const EASE_OUT = 'cubic-bezier(.22,.61,.36,1)';
import { reducedMotion } from '@/composables/useComfort.js';

// Ajuste «Reducir movimiento» (v0.6/09): por defecto sigue a prefers-reduced-motion.
const isReduced = () => reducedMotion();

const FRAMES = {
    pop: [{ transform: 'scale(1)' }, { transform: 'scale(1.15)', offset: 0.5 }, { transform: 'scale(1)' }],
    slide: [{ transform: 'translateX(-12px)', opacity: 0 }, { transform: 'none', opacity: 1 }],
    shake: (px = 4) => [{ transform: 'none' }, { transform: `translate(${-px}px, 0)`, offset: 0.2 }, { transform: `translate(${px * 0.7}px, 0)`, offset: 0.45 }, { transform: `translate(${-px * 0.35}px, 0)`, offset: 0.7 }, { transform: 'none' }],
    flip: [{ transform: 'rotateY(0)' }, { transform: 'rotateY(180deg)' }],
    hitstop: [{ opacity: 1 }, { opacity: 0.2, offset: 0.5 }, { opacity: 1 }],
};

const active = new Set(); // { finish }
const queue = [];
let running = null;
let epoch = 0; // sube con cada `skip()`: quien encadena gestos lo mira para no seguir tras un clic

function start(job) {
    const { gesture, el, opts, resolve } = job;
    const duration = opts.duration ?? GESTURES[gesture];
    const frames = opts.frames ?? (typeof FRAMES[gesture] === 'function' ? FRAMES[gesture](opts.px) : FRAMES[gesture]);
    let animation = null;
    let timer = null;
    let done = false;
    const entry = {
        finish: () => {
            if (done) return;
            done = true;
            clearTimeout(timer);
            active.delete(entry);
            try { animation?.finish(); } catch { /* ya terminada */ }
            if (running === entry) running = null;
            resolve();
            pump();
        },
    };
    active.add(entry);
    if (!opts.parallel) running = entry;
    animation = el?.animate?.(frames, { duration, easing: opts.easing ?? EASE_OUT }) ?? null;
    timer = setTimeout(entry.finish, duration);
}

function pump() {
    while (!running && queue.length) start(queue.shift());
}

function play(gesture, el, opts = {}) {
    if (!(gesture in GESTURES)) return Promise.reject(new Error(`Gesto desconocido: ${gesture}`));
    if (isReduced()) return Promise.resolve();

    return new Promise((resolve) => {
        const job = { gesture, el, opts, resolve };
        if (opts.parallel) start(job);
        else {
            queue.push(job);
            pump();
        }
    });
}

function skip() {
    epoch++;
    queue.splice(0).forEach((job) => job.resolve());
    [...active].forEach((entry) => entry.finish());
}

export function useAnimations() {
    return { play, skip, get epoch() { return epoch; }, get reducedMotion() { return isReduced(); } };
}

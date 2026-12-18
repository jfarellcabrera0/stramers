// Números que cuentan (v0.6/60): viewers y bits suben o bajan hasta su nuevo valor en unos 400 ms en vez de saltar.
// Con «Reducir movimiento» el valor nuevo se pinta al momento.
import { onBeforeUnmount, ref, watch } from 'vue';
import { reducedMotion } from '@/composables/useComfort.js';

export const COUNT_MS = 400;
const TICK_MS = 16;

/** `source` es un getter con el valor del servidor; devuelve una ref con el valor que se pinta. */
export function useCountUp(source, { duration = COUNT_MS } = {}) {
    const shown = ref(source());
    let timer = null;
    const stop = () => clearInterval(timer);

    watch(source, (to) => {
        stop();
        const from = shown.value;
        if (reducedMotion() || from === to) {
            shown.value = to;

            return;
        }
        const t0 = Date.now();
        timer = setInterval(() => {
            const t = Math.min(1, (Date.now() - t0) / duration);
            shown.value = t >= 1 ? to : Math.round(from + (to - from) * (1 - (1 - t) ** 3));
            if (t >= 1) stop();
        }, TICK_MS);
    });
    onBeforeUnmount(stop);

    return shown;
}

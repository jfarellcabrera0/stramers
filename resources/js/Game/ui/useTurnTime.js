// Cuenta atrás del tiempo de turno (CAP18-F02-AC04, GAP-053). El navegador NO decide nada: el plazo y el pasar turno son del
// servidor. Aquí solo se muestra lo que queda, a partir de los milisegundos restantes que el servidor manda con cada respuesta
// (según SU hora, no la del navegador) anclados al temporizador monotónico `performance.now()`: sin deriva por cambios de hora.
// Si vence y no llega nada (un `MatchAdvanced` perdido, GAP-052), pide el estado visible al servidor un poco después del plazo.
import { computed, onBeforeUnmount, ref } from 'vue';

const TICK_MS = 250;
/** Segundos tras el plazo en los que se vuelve a pedir el estado visible (el trabajo en cola tarda ~2 s; la barrida, hasta ~65 s). */
const STALE_CHECKS = [3, 10, 30, 65];

/**
 * @param {{countdown?: number, onTick?: (second: number) => void, onStale?: () => void, now?: () => number}} options
 *   `countdown`: segundos finales en los que se ve; `onTick`: cada segundo entero de esa cuenta; `onStale`: el plazo venció y
 *   no ha llegado nada nuevo.
 */
export function useTurnTime({ countdown = 15, onTick = () => {}, onStale = () => {}, now = () => performance.now() } = {}) {
    const left = ref(null); // ms que quedan, o null si no hay plazo
    let deadline = null;
    let interval = null;
    let timers = [];
    let lastSecond = null;

    const clearTimers = () => {
        clearInterval(interval);
        interval = null;
        timers.forEach(clearTimeout);
        timers = [];
    };

    function tick() {
        left.value = Math.max(0, deadline - now());
        const second = Math.ceil(left.value / 1000);
        if (left.value > 0 && second <= countdown && second !== lastSecond) onTick(second);
        lastSecond = second;
        if (left.value === 0) {
            clearInterval(interval);
            interval = null;
            const mine = deadline;
            timers = STALE_CHECKS.map((s) => setTimeout(() => deadline === mine && onStale(), s * 1000));
        }
    }

    /** Un plazo nuevo (o ninguno) según el servidor: milisegundos restantes en el momento de enviar la respuesta. */
    function set(ms) {
        clearTimers();
        lastSecond = null;
        if (ms == null) {
            deadline = null;
            left.value = null;

            return;
        }
        deadline = now() + ms;
        tick();
        if (left.value > 0) interval = setInterval(tick, TICK_MS);
    }

    const seconds = computed(() => (left.value == null ? null : Math.ceil(left.value / 1000)));
    /** Solo en los últimos `countdown` segundos (y mientras quede tiempo). */
    const visible = computed(() => left.value != null && left.value > 0 && left.value <= countdown * 1000);

    onBeforeUnmount(clearTimers);

    return { set, seconds, visible };
}

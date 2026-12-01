// Cuenta atrás del tiempo de turno (CAP18-F02-AC04, GAP-053). El navegador NO decide nada: el plazo y el pasar turno son del
// servidor. Aquí solo se muestra lo que queda, a partir de los milisegundos restantes que el servidor manda con cada respuesta
// (según SU hora, no la del navegador) anclados al temporizador monotónico `performance.now()`: sin deriva por cambios de hora.
// Si vence y no llega nada (un `MatchAdvanced` perdido), lo recoge la consulta de respaldo del `seq` (CAP18-F02-AC08), no este módulo.
import { computed, onBeforeUnmount, ref } from 'vue';

const TICK_MS = 250;

/**
 * @param {{countdown?: number, onTick?: (second: number) => void, now?: () => number}} options
 *   `countdown`: segundos finales en los que se ve; `onTick`: cada segundo entero de esa cuenta.
 */
export function useTurnTime({ countdown = 15, onTick = () => {}, now = () => performance.now() } = {}) {
    const left = ref(null); // ms que quedan, o null si no hay plazo
    let deadline = null;
    let interval = null;
    let lastSecond = null;

    const clearTimers = () => {
        clearInterval(interval);
        interval = null;
    };

    function tick() {
        left.value = Math.max(0, deadline - now());
        const second = Math.ceil(left.value / 1000);
        if (left.value > 0 && second <= countdown && second !== lastSecond) onTick(second);
        lastSecond = second;
        if (left.value === 0) {
            clearInterval(interval);
            interval = null;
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

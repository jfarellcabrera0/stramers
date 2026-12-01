// Presencia en una partida entre amigos (CAP18-F02-AC06, GAP-056): el navegador late al servidor cada 15 s y muestra «Esperando a <nick>»
// con la cuenta atrás cuando el rival se desconecta. Quién está conectado lo decide el servidor; aquí no se calcula nada de eso.
import { onBeforeUnmount, onMounted, ref } from 'vue';

export const HEARTBEAT_MS = 15000;

/** Formatea los segundos como m:ss (1:45). */
export const clock = (seconds) => `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;

/**
 * Escucha `RivalPresenceChanged` en el canal privado del jugador (el servidor decide el destinatario; solo se filtra por partida)
 * y devuelve la función que deja de escuchar. Echo comparte el canal con otras escuchas: nunca `leave`.
 */
export function listenPresence({ echo, userId, matchId, onChange }) {
    if (!echo || userId == null) return () => {};
    const channel = echo.private(`player.${userId}`);
    const handler = (message) => {
        if (message?.matchId === matchId) onChange(message);
    };
    channel.listen('.RivalPresenceChanged', handler);

    return () => channel.stopListening('.RivalPresenceChanged', handler);
}

/**
 * @param {{beat: () => Promise<{active: boolean, returned: boolean}>, echo: object|null, userId: number|null, matchId: number,
 *   initialAway?: {secondsLeft: number}|null, resync: () => Promise<void>, enabled?: boolean, intervalMs?: number,
 *   doc?: Document}} options
 *   `beat` hace `POST /partidas/{match}/latido`. `resync` pide el estado visible (se llama si la partida ya no está en curso o si
 *   este jugador acaba de volver tras haber sido marcado ausente).
 * @returns {{away: import('vue').Ref<{secondsLeft: number}|null>, stop: () => void}}
 */
export function usePresence({ beat, echo, userId, matchId, initialAway = null, resync, enabled = true, intervalMs = HEARTBEAT_MS, doc = document }) {
    const away = ref(initialAway ? { secondsLeft: initialAway.secondsLeft } : null);
    let timer = null;
    let tick = null;
    let stopListening = () => {};

    async function pulse() {
        try {
            const result = await beat();
            if (!result.active || result.returned) await resync();
        } catch {
            // Sin red o con el límite de frecuencia: se reintenta en el siguiente latido; el servidor decide si hay desconexión.
        }
    }

    function countdown() {
        clearInterval(tick);
        tick = null;
        if (!away.value) return;
        tick = setInterval(() => {
            if (!away.value) return;
            away.value = { secondsLeft: Math.max(0, away.value.secondsLeft - 1) };
        }, 1000);
    }

    const onChange = (message) => {
        away.value = message.away ? { secondsLeft: message.secondsLeft } : null;
        countdown();
    };
    const onVisible = () => {
        if (!doc.hidden) pulse(); // al volver de segundo plano se late ya, sin esperar al siguiente intervalo
    };

    onMounted(() => {
        if (!enabled) return;
        countdown();
        pulse();
        timer = setInterval(pulse, intervalMs);
        doc.addEventListener('visibilitychange', onVisible);
        stopListening = listenPresence({ echo, userId, matchId, onChange });
    });

    const stop = () => {
        clearInterval(timer);
        clearInterval(tick);
        doc.removeEventListener('visibilitychange', onVisible);
        stopListening();
    };
    onBeforeUnmount(stop);

    return { away, stop };
}

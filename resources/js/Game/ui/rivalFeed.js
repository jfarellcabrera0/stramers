// La acción del rival por websocket (CAP18-F02-AC02, ADR-0008): el servidor difunde por el canal privado del jugador
// `MatchAdvanced { matchId, seq, steps, legalActions }` (ya filtrado para él). Aquí se ordena la entrega: se aplica por `seq`,
// uno a uno, se descartan los repetidos y, si falta alguno (o el mensaje viene sin pasos), se pide el estado visible al servidor
// (`GET /partidas/{match}`) en lugar de adivinar. La acción nunca depende del websocket: sin él la partida sigue por HTTP.

/**
 * @param {{seq: () => number, play: (message: object) => Promise<void>, resync: () => Promise<void>}} options
 *   `seq()` es el último `seq` que muestra la pantalla; `play` reproduce un mensaje en orden y lo deja como último `seq`;
 *   `resync` recarga el estado visible del servidor y lo deja como último `seq`.
 */
export function createRivalFeed({ seq, play, resync }) {
    let chain = Promise.resolve();

    async function handle(message) {
        if (!Number.isInteger(message?.seq) || message.seq <= seq()) return; // repetido o anterior: ya está aplicado
        const playable = message.seq === seq() + 1 && Array.isArray(message.steps) && message.steps.length > 0;
        try {
            if (playable) await play(message);
            else await resync(); // hueco de seq, o sin pasos (carga demasiado grande): el servidor manda
        } catch {
            // Un fallo de red o de animación no tumba la cola: la pantalla queda como estaba y el siguiente mensaje reintenta.
        }
    }

    return {
        /** Un mensaje del websocket. Se procesan de uno en uno, en el orden en que llegan, comprobando el `seq` al llegarle su turno. */
        receive(message) {
            chain = chain.then(() => handle(message));

            return chain;
        },
        /** Resincroniza ya (p. ej. al reconectar el websocket), detrás de lo que esté en marcha. */
        resync() {
            chain = chain.then(() => resync().catch(() => {}));

            return chain;
        },
    };
}

/** Cada cuánto se pregunta por el `seq` actual del servidor (CAP18-F02-AC08): el aviso perdido se recupera en 10 s como máximo. */
export const POLL_MS = 10000;

/**
 * Consulta de respaldo (CAP18-F02-AC08, GAP-052): el websocket mejora la experiencia pero no decide la partida, así que cada 10 s
 * se pregunta al servidor por su `seq` (solo el número, nada de la partida) y, si es mayor que el de la pantalla, se resincroniza
 * como ante un hueco. Se pausa con la pestaña oculta (sin temporizador) y al volver consulta ya. No solapa peticiones y se
 * detiene sola cuando `active()` es falso (partida terminada) y no consulta mientras `busy()` (una acción propia en vuelo: su
 * respuesta ya trae el seq nuevo y una resincronización a mitad la adelantaría).
 *
 * @param {{fetchSeq: () => Promise<number>, seq: () => number, resync: () => Promise<void>, active?: () => boolean, busy?: () => boolean,
 *   intervalMs?: number, doc?: Document}} options
 */
export function createSeqPoll({ fetchSeq, seq, resync, active = () => true, busy = () => false, intervalMs = POLL_MS, doc = document }) {
    let timer = null;
    let running = false;
    let inFlight = false;

    const pause = () => {
        clearInterval(timer);
        timer = null;
    };

    async function poll() {
        if (inFlight) return;
        if (!active()) return stop();
        if (busy()) return;
        inFlight = true;
        try {
            const latest = await fetchSeq();
            if (!running || !active()) return; // se desmontó o terminó la partida durante la espera: no se resincroniza
            if (Number.isInteger(latest) && latest > seq()) await resync();
        } catch {
            // Sin red o con el límite de frecuencia: se reintenta en la siguiente vuelta; la partida no depende de esto.
        } finally {
            inFlight = false;
        }
    }

    function resume() {
        pause();
        if (doc.visibilityState === 'hidden') return;
        poll(); // al empezar y al volver de segundo plano se consulta ya
        timer = setInterval(poll, intervalMs);
    }

    function onVisibility() {
        if (doc.visibilityState === 'hidden') pause();
        else resume();
    }

    function stop() {
        pause();
        if (running) doc.removeEventListener('visibilitychange', onVisibility);
        running = false;
    }

    return {
        start() {
            if (running) return;
            running = true;
            doc.addEventListener('visibilitychange', onVisibility);
            if (doc.visibilityState === 'hidden') return;
            timer = setInterval(poll, intervalMs); // al montar no se consulta: ya se pidió el estado
        },
        stop,
    };
}

/**
 * Escucha `MatchAdvanced` de esta partida en el canal privado del jugador. Echo comparte el canal con las invitaciones: solo se
 * quita el propio oyente (nunca `leave`). El servidor decide a quién se difunde; aquí solo se filtra por partida.
 * Devuelve la función que deja de escuchar.
 */
export function listenRival({ echo, userId, matchId, feed }) {
    if (!echo || userId == null) return () => {};
    const channel = echo.private(`player.${userId}`);
    const onMessage = (message) => {
        if (message?.matchId === matchId) feed.receive(message);
    };
    channel.listen('.MatchAdvanced', onMessage);

    // Entre que la página se sirvió y este oyente existe se pueden haber perdido mensajes, y Pusher no repite
    // `subscription_succeeded` en un canal ya suscrito (el aviso de invitaciones suscribió `player.{id}` antes de llegar aquí):
    // se pide el estado visible una vez al montar, sin esperar al `subscribed`. Además, al quedar suscrito (y en cada reconexión,
    // que sí lo repite) se vuelve a pedir. Echo no permite retirar este último oyente: `stopped` lo anula al salir.
    feed.resync();
    let stopped = false;
    channel.subscribed?.(() => {
        if (!stopped) feed.resync();
    });

    return () => {
        stopped = true;
        channel.stopListening('.MatchAdvanced', onMessage);
    };
}

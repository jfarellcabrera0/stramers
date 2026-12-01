// La jugada del rival por websocket (CAP18-F02-AC02, ADR-0008): el servidor difunde por el canal privado del jugador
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

    // Al quedar suscrito (también al reconectar, Pusher se vuelve a suscribir) se pueden haber perdido mensajes, y entre que la
    // página se sirvió y la suscripción se confirmó pasa un rato: se pide el estado visible. Echo no permite retirar este oyente.
    let stopped = false;
    channel.subscribed?.(() => {
        if (!stopped) feed.resync();
    });

    return () => {
        stopped = true;
        channel.stopListening('.MatchAdvanced', onMessage);
    };
}

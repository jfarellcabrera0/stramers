import { reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import { discardEcho, getEcho, xsrfToken } from '@/echo';

/**
 * Invitaciones de esta pestaña. Vive a nivel de módulo (no de componente) porque cada pantalla monta su propio layout:
 * así la suscripción es única y el aviso sobrevive a la navegación de Inertia.
 *
 * La fuente de verdad es el servidor: al cargar y en cada visita se sincroniza con la prop compartida `invitations`
 * (recibidas y enviada pendientes, GAP-039) y el canal privado solo añade o quita lo que ocurre después.
 */
export const invitations = reactive([]);
/** La invitación enviada pendiente (pantalla «Esperando a …»), en `sent.current`. */
export const sent = reactive({ current: null });
/** Último aviso de error o de resolución para el jugador (p. ej. «La invitación ha caducado»), en `feedback.message`. */
export const feedback = reactive({ message: '', busy: null });

let subscribedTo = null;
let currentEcho = null;
let watching = false;
const timers = new Map();

function schedule(invitationId, expiresAt) {
    if (timers.has(invitationId)) return;
    const remaining = new Date(expiresAt).getTime() - Date.now();
    timers.set(
        invitationId,
        setTimeout(() => dismiss(invitationId), Math.max(0, remaining)),
    );
}

/** Quita la invitación (recibida o enviada) de la pantalla; el servidor ya la resolvió o la caduca él. */
export function dismiss(invitationId) {
    const index = invitations.findIndex((i) => i.invitationId === invitationId);
    if (index !== -1) invitations.splice(index, 1);
    if (sent.current?.invitationId === invitationId) sent.current = null;
    clearTimeout(timers.get(invitationId));
    timers.delete(invitationId);
}

function addReceived(invitation) {
    if (invitations.some((i) => i.invitationId === invitation.invitationId)) return;
    invitations.push({ invitationId: invitation.invitationId, fromNick: invitation.fromNick, expiresAt: invitation.expiresAt });
    schedule(invitation.invitationId, invitation.expiresAt);
}

/** Reemplaza lo mostrado por lo que dice el servidor (carga de página o visita de Inertia). Sin la prop no toca nada. */
export function syncFromProps(shared) {
    if (!shared) return;
    for (const id of [...timers.keys()]) dismiss(id);
    invitations.splice(0, invitations.length);
    sent.current = null;
    (shared.received ?? []).forEach(addReceived);
    if (shared.sent) {
        sent.current = { ...shared.sent };
        schedule(shared.sent.invitationId, shared.sent.expiresAt);
    }
}

/** Deja el canal del jugador, cierra la conexión y borra los avisos (cierre de sesión o cambio de jugador). */
export function teardown() {
    if (currentEcho && subscribedTo !== null) {
        currentEcho.leave(`player.${subscribedTo}`);
        currentEcho.disconnect();
        discardEcho();
    }
    currentEcho = null;
    subscribedTo = null;
    for (const id of [...timers.keys()]) dismiss(id);
    invitations.splice(0, invitations.length);
    sent.current = null;
    feedback.message = '';
}

// Inertia no recarga la página al cerrar sesión: si tras navegar el jugador es otro (o ninguno), se corta la conexión.
function watchSession() {
    if (watching) return;
    watching = true;
    router.on('navigate', (event) => {
        const props = event.detail.page.props;
        const id = props.auth?.user?.id ?? null;
        if (subscribedTo !== null && id !== subscribedTo) teardown();
        else syncFromProps(props.invitations);
    });
}

const matchUrl = (matchId) => `/partidas/${matchId}`;

/** Entra en la partida, salvo que este navegador ya esté en ella (el que aceptó llega por la respuesta y por el aviso). */
export function enterMatch(matchId) {
    if (typeof window !== 'undefined' && window.location.pathname === matchUrl(matchId)) return;
    router.visit(matchUrl(matchId));
}

/** Pasa el canal privado del jugador a escuchar sus eventos. Idempotente por jugador. */
export function subscribe(userId, echo) {
    if (userId == null || subscribedTo === userId) return;
    // Solo si había otro jugador: un primer `subscribe` no debe borrar lo que acaba de sincronizar la prop compartida.
    if (subscribedTo !== null) teardown();
    watchSession(); // la sincronización con el servidor en cada visita no depende de que haya tiempo real
    echo = echo ?? getEcho();
    if (!echo) return;

    currentEcho = echo;
    subscribedTo = userId;

    // El id interno solo sirve para nombrar el canal privado, que el servidor autoriza.
    echo.private(`player.${userId}`)
        .listen('.InvitationReceived', (event) => addReceived(event))
        // Rechazada, cancelada o caducada: desaparece aquí también (CAP18-F01-AC02).
        .listen('.InvitationResolved', (event) => dismiss(event.invitationId))
        // Aceptada: los dos navegadores entran en la misma partida (CAP18-F01-AC04).
        .listen('.MatchStarted', (event) => {
            sent.current = null;
            enterMatch(event.matchId);
        });
}

const GENERIC = 'No se ha podido completar. Inténtalo de nuevo.';

async function post(action, invitationId) {
    const response = await fetch(`/invitaciones/${invitationId}/${action}`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-XSRF-TOKEN': xsrfToken(), 'X-Requested-With': 'XMLHttpRequest' },
    });
    const body = await response.json().catch(() => ({}));

    return { status: response.status, body };
}

/** Acción del jugador sobre una invitación: aceptar, rechazar o cancelar. El servidor decide; aquí solo se muestra el resultado. */
async function respond(action, invitationId) {
    if (feedback.busy !== null) return;
    feedback.busy = invitationId;
    feedback.message = '';
    try {
        const { status, body } = await post(action, invitationId);
        if (status === 200) {
            dismiss(invitationId);
            if (action === 'aceptar') enterMatch(body.matchId);
        } else if (status === 404 || (status === 409 && body.error === 'invitation_unavailable')) {
            // Ya resuelta, caducada o inexistente: sale del aviso. El mensaje del 404 es fijo, en español.
            dismiss(invitationId);
            feedback.message = status === 404 ? 'La invitación ya no está disponible' : body.message;
        } else if (status === 409 || status === 423 || status === 503) {
            // Sigue pendiente (ya hay una partida, falta un mazo, cerrojo ocupado...): se explica y se puede reintentar.
            feedback.message = body.message ?? GENERIC;
        } else {
            feedback.message = GENERIC; // 419, 429, 500...: nunca se muestra un texto del servidor que no sea el nuestro
        }
    } catch {
        feedback.message = GENERIC;
    } finally {
        feedback.busy = null;
        if (feedback.message) setTimeout(() => (feedback.message = ''), 6000);
    }
}

export const accept = (invitationId) => respond('aceptar', invitationId);
export const decline = (invitationId) => respond('rechazar', invitationId);
export const cancel = (invitationId) => respond('cancelar', invitationId);

/** Solo para tests. */
export function resetInvitations() {
    currentEcho = null;
    subscribedTo = null;
    for (const id of [...timers.keys()]) dismiss(id);
    invitations.splice(0, invitations.length);
    sent.current = null;
    feedback.message = '';
    feedback.busy = null;
}

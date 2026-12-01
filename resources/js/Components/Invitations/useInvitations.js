import { reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import { discardEcho, getEcho } from '@/echo';

/**
 * Invitaciones recibidas en esta pestaña. Vive a nivel de módulo (no de componente) porque cada pantalla monta su
 * propio layout: así la suscripción es única y el aviso sobrevive a la navegación de Inertia.
 */
export const invitations = reactive([]);

let subscribedTo = null;
let currentEcho = null;
let watching = false;

/** Quita la invitación del aviso. Solo es local: el servidor la caduca (GAP-039). */
export function dismiss(invitationId) {
    const index = invitations.findIndex((i) => i.invitationId === invitationId);
    if (index !== -1) invitations.splice(index, 1);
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
    invitations.splice(0, invitations.length);
}

// Inertia no recarga la página al cerrar sesión: si tras navegar el jugador es otro (o ninguno), se corta la conexión.
function watchSession() {
    if (watching) return;
    watching = true;
    router.on('navigate', (event) => {
        const id = event.detail.page.props.auth?.user?.id ?? null;
        if (subscribedTo !== null && id !== subscribedTo) teardown();
    });
}

/** Pasa el canal privado del jugador a escuchar `InvitationReceived`. Idempotente por jugador. */
export function subscribe(userId, echo) {
    if (userId == null || subscribedTo === userId) return;
    teardown();
    echo = echo ?? getEcho();
    if (!echo) return;

    currentEcho = echo;
    subscribedTo = userId;
    watchSession();

    // El id interno solo sirve para nombrar el canal privado, que el servidor autoriza.
    echo.private(`player.${userId}`).listen('.InvitationReceived', (event) => {
        const { invitationId, fromNick, expiresAt } = event;
        if (invitations.some((i) => i.invitationId === invitationId)) return;

        invitations.push({ invitationId, fromNick, expiresAt });
        const remaining = new Date(expiresAt).getTime() - Date.now();
        setTimeout(() => dismiss(invitationId), Math.max(0, remaining));
    });
}

/** Solo para tests. */
export function resetInvitations() {
    currentEcho = null;
    subscribedTo = null;
    invitations.splice(0, invitations.length);
}

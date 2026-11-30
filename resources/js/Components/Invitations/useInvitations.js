import { reactive } from 'vue';
import { getEcho } from '@/echo';

/**
 * Invitaciones recibidas en esta pestaña. Vive a nivel de módulo (no de componente) porque cada pantalla monta su
 * propio layout: así la suscripción es única y el aviso sobrevive a la navegación de Inertia.
 */
export const invitations = reactive([]);

let subscribedTo = null;

/** Quita la invitación del aviso. Solo es local: el servidor la caduca (GAP-039). */
export function dismiss(invitationId) {
    const index = invitations.findIndex((i) => i.invitationId === invitationId);
    if (index !== -1) invitations.splice(index, 1);
}

/** Pasa el canal privado del jugador a escuchar `InvitationReceived`. Idempotente por jugador. */
export function subscribe(userId, echo = getEcho()) {
    if (!echo || userId == null || subscribedTo === userId) return;

    if (subscribedTo !== null) echo.leave(`player.${subscribedTo}`);
    subscribedTo = userId;
    invitations.splice(0, invitations.length);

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
    subscribedTo = null;
    invitations.splice(0, invitations.length);
}

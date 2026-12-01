<script setup>
import { onMounted } from 'vue';
import { usePage } from '@inertiajs/vue3';
import PixelButton from '@/Components/Pixel/PixelButton.vue';
import { accept, cancel, decline, feedback, invitations, sent, subscribe, syncFromProps } from './useInvitations';

// Aviso retro fijo arriba, en cualquier pantalla con el layout del juego (CAP18-F01-AC01, AC02, AC04). Las invitaciones pendientes
// vienen en la prop compartida `invitations` (GAP-039); aceptar, rechazar y cancelar las decide el servidor.
const page = usePage();

syncFromProps(page.props.invitations);
onMounted(() => subscribe(page.props.auth?.user?.id));
</script>

<template>
    <div
        v-if="invitations.length || sent.current || feedback.message"
        class="fixed inset-x-0 top-0 z-50 mx-auto w-full max-w-xl space-y-2 p-2"
        data-testid="invitations"
        role="status"
        aria-live="polite"
    >
        <section
            v-for="invitation in invitations"
            :key="invitation.invitationId"
            class="border-[3px] border-line bg-panel p-3 shadow-pixel-lg"
            data-testid="invitation"
        >
            <p class="font-display text-[10px]" data-testid="invitation-text">{{ invitation.fromNick }} te invita a una partida</p>
            <div class="mt-2 grid grid-cols-2 gap-3">
                <PixelButton primary :disabled="feedback.busy !== null" data-testid="invitation-accept" @click="accept(invitation.invitationId)">Aceptar</PixelButton>
                <PixelButton :disabled="feedback.busy !== null" data-testid="invitation-decline" @click="decline(invitation.invitationId)">Rechazar</PixelButton>
            </div>
        </section>

        <section v-if="sent.current" class="border-[3px] border-line bg-panel p-3 shadow-pixel-lg" data-testid="invitation-sent">
            <p class="font-display text-[10px]" data-testid="invitation-sent-text">Esperando a {{ sent.current.toNick }}…</p>
            <div class="mt-2">
                <PixelButton :disabled="feedback.busy !== null" data-testid="invitation-cancel" @click="cancel(sent.current.invitationId)">Cancelar</PixelButton>
            </div>
        </section>

        <p v-if="feedback.message" class="border-[3px] border-line bg-panel p-3 text-live shadow-pixel-lg" data-testid="invitation-feedback">{{ feedback.message }}</p>
    </div>
</template>

<script setup>
import { onMounted } from 'vue';
import { usePage } from '@inertiajs/vue3';
import PixelButton from '@/Components/Pixel/PixelButton.vue';
import { dismiss, invitations, subscribe } from './useInvitations';

// Aviso retro fijo arriba, en cualquier pantalla con el layout del juego (CAP18-F01-AC01).
const page = usePage();

onMounted(() => subscribe(page.props.auth?.user?.id));

// Aceptar todavía no crea la partida: es v0.3/05 (GAP-039). Rechazar solo oculta el aviso en este navegador.
</script>

<template>
    <div v-if="invitations.length" class="fixed inset-x-0 top-0 z-50 mx-auto w-full max-w-xl space-y-2 p-2" data-testid="invitations" role="status" aria-live="polite">
        <section
            v-for="invitation in invitations"
            :key="invitation.invitationId"
            class="border-[3px] border-line bg-panel p-3 shadow-pixel-lg"
            data-testid="invitation"
        >
            <p class="font-display text-[10px]" data-testid="invitation-text">{{ invitation.fromNick }} te invita a una partida</p>
            <div class="mt-2 grid grid-cols-2 gap-3">
                <!-- GAP-039: deshabilitado hasta v0.3/05 (aceptar crea la partida). -->
                <PixelButton primary disabled title="Disponible pronto" data-testid="invitation-accept">Aceptar</PixelButton>
                <PixelButton data-testid="invitation-decline" @click="dismiss(invitation.invitationId)">Rechazar</PixelButton>
            </div>
        </section>
    </div>
</template>

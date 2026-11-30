<script setup>
import { onMounted } from 'vue';
import { usePage } from '@inertiajs/vue3';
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
                <button
                    type="button"
                    disabled
                    title="Disponible pronto"
                    class="flex min-h-[44px] w-full items-center justify-center border-[3px] border-[#f07a6a] bg-live px-3 py-2 font-display text-[10px] text-white shadow-pixel disabled:opacity-50"
                    data-testid="invitation-accept"
                >
                    Aceptar
                </button>
                <button
                    type="button"
                    class="flex min-h-[44px] w-full items-center justify-center border-[3px] border-line bg-panel-2 px-3 py-2 font-display text-[10px] text-text shadow-pixel active:translate-x-[2px] active:translate-y-[2px] active:shadow-none"
                    data-testid="invitation-decline"
                    @click="dismiss(invitation.invitationId)"
                >
                    Rechazar
                </button>
            </div>
        </section>
    </div>
</template>

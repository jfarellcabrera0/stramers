<script setup>
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';

// Ficha del amigo (v0.6/57): avatar, nick, estado y las acciones que ya existían.
// Solo se muestra lo que hay: nivel y estadísticas no llegan en los datos de amigos, y no se inventan.
const props = defineProps({
    friend: { type: Object, required: true },
    activity: { type: String, default: '' },
    chatLink: { type: Boolean, default: false },
});

const confirming = ref(false);
const removing = ref(false);

const remove = () => {
    removing.value = true;
    router.delete(route('friends.destroy', props.friend.nick), {
        preserveScroll: true,
        onFinish: () => {
            removing.value = false;
            confirming.value = false;
        },
    });
};

// Invitar a una partida entre amigos (CAP18-F01-AC01): el servidor decide el remitente y devuelve el motivo si no procede.
const invite = () => router.post(route('friends.invite', props.friend.nick), {}, { preserveScroll: true });
</script>

<template>
    <div class="text-center" data-testid="friend-sheet">
        <div class="mx-auto flex h-20 w-20 items-center justify-center border-[3px] border-action bg-ink font-display text-[28px] uppercase" aria-hidden="true">
            {{ friend.nick.slice(0, 1) }}
        </div>
        <p class="mt-2 font-display text-[12px] uppercase" data-testid="sheet-nick">{{ friend.nick }}</p>
        <p v-if="activity" class="text-muted">{{ activity }}</p>

        <div v-if="confirming" class="mt-3 text-left" data-testid="confirm">
            <p class="mb-2 text-live">¿Eliminar a {{ friend.nick }} de tus amigos? Dejaréis de ser amigos los dos.</p>
            <div class="grid grid-cols-2 gap-3">
                <PixelButton primary :disabled="removing" data-testid="confirm-yes" @click="remove">Sí, eliminar</PixelButton>
                <PixelButton data-testid="confirm-no" @click="confirming = false">Cancelar</PixelButton>
            </div>
        </div>
        <div v-else class="mt-3 grid grid-cols-2 gap-3">
            <PixelButton primary data-testid="invite" @click="invite">Retar</PixelButton>
            <PixelButton :href="route('players.show', friend.nick)" data-testid="profile">Perfil</PixelButton>
            <PixelButton v-if="chatLink" :href="route('messages.show', friend.nick)" primary data-testid="message">Chat</PixelButton>
            <PixelButton data-testid="remove" @click="confirming = true">Eliminar</PixelButton>
        </div>
    </div>
</template>

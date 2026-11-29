<script setup>
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import GameLayout from '@/Layouts/GameLayout.vue';
import Panel from '@/Components/Pixel/Panel.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';

defineProps({
    friends: { type: Array, default: () => [] },
    pending: { type: Array, default: () => [] },
});

const page = usePage();
const status = computed(() => page.props.flash?.status);

const form = useForm({ nick: '' });

const respond = (request, action) => router.post(route(`friends.requests.${action}`, request.id), {}, { preserveScroll: true });

const send = () => form.post(route('friends.requests.store'), { preserveScroll: true, onSuccess: () => form.reset('nick') });

const field = 'min-h-[44px] w-full border-[3px] border-line bg-panel-2 px-2 font-body text-[19px] text-text';
</script>

<template>
    <GameLayout title="Amigos">
        <Panel class="mb-4">
            <h1 class="font-display text-[12px]">Amigos</h1>
        </Panel>

        <Panel class="mb-4">
            <form class="grid gap-3" novalidate @submit.prevent="send">
                <label class="block text-muted">
                    Añadir un amigo por su nick
                    <input id="nick" v-model="form.nick" type="text" maxlength="20" autocomplete="off" :class="field" data-testid="friend-nick" />
                    <span v-if="form.errors.nick" class="block text-live" data-error="nick">{{ form.errors.nick }}</span>
                </label>
                <p v-if="status" class="text-ok" data-testid="status">{{ status }}</p>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="flex min-h-[44px] w-full items-center justify-center border-[3px] border-[#f07a6a] bg-live px-3 py-2 font-display text-[10px] text-white shadow-pixel disabled:opacity-50"
                    data-testid="friend-send"
                >
                    Enviar solicitud
                </button>
            </form>
        </Panel>

        <Panel class="mb-4" data-testid="pending">
            <h2 class="font-display text-[10px]">Solicitudes recibidas</h2>
            <p v-if="pending.length === 0" class="mt-2 text-muted" data-testid="pending-empty">No tienes solicitudes pendientes</p>
            <ul v-else class="mt-3 space-y-3">
                <li v-for="request in pending" :key="request.id" :data-request="request.id">
                    <p class="font-display text-[10px]" data-testid="pending-nick">{{ request.nick }}</p>
                    <div class="mt-2 grid grid-cols-2 gap-3">
                        <PixelButton primary data-testid="accept" @click="respond(request, 'accept')">Aceptar</PixelButton>
                        <PixelButton data-testid="reject" @click="respond(request, 'reject')">Rechazar</PixelButton>
                    </div>
                </li>
            </ul>
        </Panel>

        <Panel class="mb-4" data-testid="friends">
            <h2 class="font-display text-[10px]">Tus amigos</h2>
            <p v-if="friends.length === 0" class="mt-2 text-muted" data-testid="friends-empty">Todavía no tienes amigos</p>
            <ul v-else class="mt-3 space-y-2">
                <li v-for="friend in friends" :key="friend.id" class="border-[3px] border-line bg-panel-2 p-2" data-testid="friend">{{ friend.nick }}</li>
            </ul>
        </Panel>

        <div class="mt-4">
            <PixelButton :href="route('menu')">Volver al menú</PixelButton>
        </div>
    </GameLayout>
</template>

<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import AppShell from '@/Layouts/AppShell.vue';
import Panel from '@/Components/Pixel/Panel.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';
import FriendList from '@/Components/Social/FriendList.vue';
import FriendSheet from '@/Components/Social/FriendSheet.vue';
import { activity } from '@/Components/Social/presence.js';
import Card from '@/Components/Card/Card.vue';
import { accept, decline, feedback } from '@/Components/Invitations/useInvitations';

// Conversación privada con un amigo. Se refresca al enviar y cada 20 s mientras la pestaña está visible
// (OT-002: sondeo, no websockets). Todo el texto se pinta con interpolación: nunca se inserta HTML crudo.
const props = defineProps({
    friend: { type: Object, required: true },
    messages: { type: Array, default: () => [] },
    // Amigos para la columna de lista en escritorio (v0.6/57).
    friends: { type: Array, default: () => [] },
    // Cartas propias que se pueden compartir (v0.6/34).
    myCards: { type: Array, default: () => [] },
    // Cada cuántos milisegundos se refresca la conversación.
    interval: { type: Number, default: 20_000 },
});

const MAX = 500;
const form = useForm({ body: '' });
const list = ref(null);

const send = () =>
    form.post(route('messages.store', props.friend.nick), {
        preserveScroll: true,
        onSuccess: () => form.reset('body'),
    });

// Respuestas rápidas (v0.6/34): tocar una la envía tal cual.
const QUICK = ['¡GG!', '¿Revancha?', 'Buen mazo'];
const quick = (body) => router.post(route('messages.store', props.friend.nick), { body }, { preserveScroll: true });

const picking = ref(false);
const shareCard = (card) => {
    picking.value = false;
    router.post(route('messages.card', props.friend.nick), { card: card.slug }, { preserveScroll: true });
};
const challenge = () => router.post(route('messages.challenge', props.friend.nick), {}, { preserveScroll: true });
// Aceptar lleva a la partida (el servidor la crea); AHORA NO rechaza y refresca el chat.
const respond = async (message, action) => {
    await action(message.challenge.invitationId);
    router.reload({ only: ['messages'], preserveScroll: true });
};
const CHALLENGE_STATUS = { accepted: 'Reto aceptado', declined: 'Reto rechazado', cancelled: 'Reto cancelado', expired: 'Reto caducado' };

const refresh = () => {
    if (document.hidden || form.processing) return;
    router.reload({ only: ['messages'], preserveScroll: true });
};

let timer = null;
const onVisible = () => {
    if (!document.hidden) refresh();
};

const scrollToEnd = () => nextTick(() => list.value && (list.value.scrollTop = list.value.scrollHeight));
watch(() => props.messages.length, scrollToEnd);

onMounted(() => {
    timer = setInterval(refresh, props.interval);
    document.addEventListener('visibilitychange', onVisible);
    scrollToEnd();
});

onBeforeUnmount(() => {
    clearInterval(timer);
    document.removeEventListener('visibilitychange', onVisible);
});

const time = (iso) => new Date(iso).toLocaleTimeString('es', { hour: '2-digit', minute: '2-digit' });
const me = computed(() => props.friends.find((f) => f.nick === props.friend.nick) ?? null);
const submit =
    'flex min-h-[44px] w-full items-center justify-center border-[3px] border-action bg-action px-3 py-2 font-display text-[10px] uppercase text-ink shadow-pixel disabled:opacity-50';
const field = 'min-h-[88px] w-full border-[3px] border-line bg-panel-2 p-2 font-body text-[19px] text-text';
</script>

<template>
    <AppShell :back="route('friends.index')" :title="`Mensajes con ${friend.nick}`">
        <div class="grid gap-4 lg:grid-cols-[minmax(240px,300px)_minmax(0,1fr)_minmax(220px,280px)]">
            <Panel class="hidden self-start lg:block" data-testid="friends-column">
                <h2 class="font-display uppercase text-[10px]">Amigos</h2>
                <FriendList :friends="friends" :active="friend.nick" />
            </Panel>

            <div class="min-w-0" data-testid="conversation-column">
        <Panel class="mb-4">
            <h1 class="font-display uppercase text-[12px]" data-testid="conversation-title">{{ friend.nick }}</h1>
        </Panel>

        <Panel class="mb-4">
            <ul ref="list" class="max-h-[50vh] space-y-3 overflow-y-auto" data-testid="messages" aria-live="polite">
                <li v-if="messages.length === 0" class="text-muted" data-testid="messages-empty">Todavía no hay mensajes. ¡Saluda!</li>
                <li
                    v-for="message in messages"
                    :key="message.id"
                    class="flex"
                    :class="message.mine ? 'justify-end' : 'justify-start'"
                    :data-mine="message.mine ? 'true' : 'false'"
                    data-testid="message"
                >
                    <div
                        class="max-w-[85%] border-[3px] px-2 py-1"
                        :class="message.mine ? 'border-action bg-action text-ink' : 'border-line bg-panel-2 text-text'"
                    >
                        <div v-if="message.kind === 'card' && message.card" class="flex justify-center py-1" data-testid="message-card">
                            <Card :card="message.card" />
                        </div>
                        <div v-else-if="message.kind === 'challenge' && message.challenge" data-testid="message-challenge">
                            <p class="font-display text-[10px]">{{ message.mine ? 'Has retado a una partida' : message.body }}</p>
                            <div v-if="message.challenge.canRespond" class="mt-2 grid grid-cols-2 gap-2">
                                <PixelButton primary :disabled="feedback.busy !== null" data-testid="challenge-accept" @click="respond(message, accept)">Aceptar</PixelButton>
                                <PixelButton :disabled="feedback.busy !== null" data-testid="challenge-decline" @click="respond(message, decline)">Ahora no</PixelButton>
                            </div>
                            <p v-else-if="message.challenge.status !== 'pending'" class="mt-1" data-testid="challenge-status">{{ CHALLENGE_STATUS[message.challenge.status] }}</p>
                            <p v-else class="mt-1" data-testid="challenge-status">Esperando respuesta…</p>
                        </div>
                        <p v-else class="whitespace-pre-wrap break-words" data-testid="message-body">{{ message.body }}</p>
                        <p class="text-right text-[18px] opacity-70">{{ time(message.created_at) }}</p>
                    </div>
                </li>
            </ul>
        </Panel>

        <Panel class="mb-4">
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3" data-testid="quick-replies">
                <PixelButton v-for="text in QUICK" :key="text" data-testid="quick" @click="quick(text)">{{ text }}</PixelButton>
            </div>
            <div class="mt-2 grid grid-cols-2 gap-2">
                <PixelButton primary data-testid="challenge" @click="challenge">Retar</PixelButton>
                <PixelButton data-testid="share-card" :disabled="myCards.length === 0" @click="picking = !picking">Compartir carta</PixelButton>
            </div>
            <ul v-if="picking" class="mt-3 flex gap-2 overflow-x-auto" data-testid="card-picker">
                <li v-for="card in myCards" :key="card.slug" class="shrink-0">
                    <button type="button" class="block min-h-[44px]" :aria-label="`Compartir ${card.name}`" data-testid="pick-card" @click="shareCard(card)">
                        <Card :card="card" />
                    </button>
                </li>
            </ul>
        </Panel>

        <Panel class="mb-4">
            <form class="grid gap-3" novalidate @submit.prevent="send">
                <label class="block text-muted">
                    Tu mensaje
                    <textarea v-model="form.body" :maxlength="MAX" :class="field" data-testid="message-input" />
                    <span class="block text-right text-[18px]" data-testid="message-count">{{ form.body.length }}/{{ MAX }}</span>
                    <span v-if="form.errors.body" class="block text-live" data-error="body">{{ form.errors.body }}</span>
                </label>
                <button
                    type="submit"
                    :disabled="form.processing || form.body.trim() === ''"
                    :class="submit"
                    data-testid="message-send"
                >
                    Enviar
                </button>
            </form>
        </Panel>

        <div class="mt-4 lg:hidden">
            <PixelButton :href="route('friends.index')">Volver a amigos</PixelButton>
        </div>
            </div>

            <Panel class="hidden self-start lg:block" data-testid="sheet-column">
                <FriendSheet :friend="friend" :activity="me ? activity(me) : ''" />
            </Panel>
        </div>
    </AppShell>
</template>

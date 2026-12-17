<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import AppShell from '@/Layouts/AppShell.vue';
import Panel from '@/Components/Pixel/Panel.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';

// Conversación privada con un amigo. Se refresca al enviar y cada 20 s mientras la pestaña está visible
// (OT-002: sondeo, no websockets). Todo el texto se pinta con interpolación: nunca se inserta HTML crudo.
const props = defineProps({
    friend: { type: Object, required: true },
    messages: { type: Array, default: () => [] },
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
const field = 'min-h-[88px] w-full border-[3px] border-line bg-panel-2 p-2 font-body text-[19px] text-text';
</script>

<template>
    <AppShell :back="route('friends.index')" :title="`Mensajes con ${friend.nick}`">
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
                        :class="message.mine ? 'border-[#f07a6a] bg-live text-white' : 'border-line bg-panel-2 text-text'"
                    >
                        <p class="whitespace-pre-wrap break-words" data-testid="message-body">{{ message.body }}</p>
                        <p class="text-right text-[18px] opacity-70">{{ time(message.created_at) }}</p>
                    </div>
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
                    class="flex min-h-[44px] w-full items-center justify-center border-[3px] border-[#f07a6a] bg-live px-3 py-2 font-display text-[10px] text-white shadow-pixel disabled:opacity-50"
                    data-testid="message-send"
                >
                    Enviar
                </button>
            </form>
        </Panel>

        <div class="mt-4">
            <PixelButton :href="route('friends.index')">Volver a amigos</PixelButton>
        </div>
    </AppShell>
</template>

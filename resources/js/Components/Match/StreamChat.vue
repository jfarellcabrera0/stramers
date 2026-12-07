<script setup>
import { nextTick, ref, watch } from 'vue';
import { badgeOf, splitEmotes } from '@/Game/ui/chat.js';
import PixelIcon from '@/Components/Icons/PixelIcon.vue';

// Chat del directo simulado: reacciona a la partida. No es mensajería entre jugadores.
const props = defineProps({
    messages: { type: Array, required: true },
    viewers: { type: Number, required: true },
});
const emit = defineEmits(['send']);

const list = ref(null);
const text = ref('');

// Si estabas leyendo lo último, el chat baja solo con los mensajes nuevos.
watch(
    () => props.messages.length,
    async () => {
        const el = list.value;
        if (!el) return;
        const atBottom = el.scrollHeight - el.scrollTop - el.clientHeight < 40;
        await nextTick();
        if (atBottom) el.scrollTop = el.scrollHeight;
    },
);

const submit = () => {
    emit('send', text.value);
    text.value = '';
};
</script>

<template>
    <aside class="chat" aria-label="Chat del directo">
        <div class="chat-head">
            <b>Chat del directo</b>
            <span class="viewers"><PixelIcon name="viewers" :size="14" />{{ viewers }} {{ viewers === 1 ? 'viewer' : 'viewers' }}</span>
        </div>
        <div ref="list" class="chat-list" aria-live="polite" data-testid="chat-list">
            <template v-for="(m, i) in messages" :key="i">
                <div v-if="m.sys" class="msg sys">{{ m.text }}</div>
                <div v-else class="msg" :class="{ don: m.don }">
                    <span v-if="badgeOf(m)" class="badge" :class="badgeOf(m).toLowerCase()">{{ badgeOf(m) }}</span>
                    <span class="u" :style="{ color: m.color }">{{ m.user }}</span>
                    <template v-if="m.don"> ha donado <span class="amt">1 bit</span> para la remontada: </template>
                    <template v-else>: </template>
                    <template v-for="(part, j) in splitEmotes(m.text)" :key="j">
                        <span v-if="part.emote" class="emote">{{ part.word }}</span>
                        <template v-else>{{ part.word }}</template>
                        {{ ' ' }}
                    </template>
                </div>
            </template>
        </div>
        <form class="chat-form" autocomplete="off" @submit.prevent="submit">
            <input v-model="text" maxlength="120" placeholder="Escribe en tu chat…" aria-label="Mensaje para el chat" />
            <button class="btn" type="submit">Enviar</button>
        </form>
    </aside>
</template>

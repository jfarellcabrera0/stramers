<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import Panel from '@/Components/Pixel/Panel.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';
import Card from '@/Components/Card/Card.vue';

// Revelado del sobre: las cartas se giran una a una, al tocarlas o a los 600 ms (CAP05-F02-AC07).
// Consume la respuesta de POST /tienda/sobres/{type} sin cambiarla.
const props = defineProps({
    pack: { type: String, required: true },
    cards: { type: Array, required: true },
    balance: { type: Number, required: true },
    closable: { type: Boolean, default: true }, // sin «Continuar» cuando lo cierra quien lo aloja (el tutorial, CAP22-F01-AC04)
});

const emit = defineEmits(['close']);

const AUTO_REVEAL_MS = 600;

const revealed = ref(0);
const finished = computed(() => revealed.value >= props.cards.length);
let timer = null;

const schedule = () => {
    clearTimeout(timer);
    if (!finished.value) timer = setTimeout(reveal, AUTO_REVEAL_MS);
};

const reveal = () => {
    if (finished.value) return;
    revealed.value += 1;
};

// Cada carta revelada (a mano o sola) reinicia la cuenta atrás de la siguiente.
watch(revealed, schedule);
onMounted(schedule);
onUnmounted(() => clearTimeout(timer));

const label = (item) => (item.isNew ? 'Nueva' : `Repetida: +${item.coins} monedas`);
</script>

<template>
    <Panel class="mb-4" data-testid="reveal">
        <h2 class="font-display text-[11px]">Sobre {{ pack }}</h2>

        <div class="mt-3 grid grid-cols-[repeat(auto-fill,minmax(136px,1fr))] items-start justify-items-center gap-3">
            <div v-for="(item, i) in cards" :key="i" class="text-center" :data-testid="`slot-${i}`">
                <div v-if="i < revealed" class="flip" data-testid="face-up">
                    <Card :card="item.card" />
                    <p
                        class="mt-1 font-display text-[10px]"
                        :class="item.isNew ? 'text-ok' : 'text-coin'"
                        data-testid="label"
                    >
                        {{ label(item) }}
                    </p>
                </div>
                <button
                    v-else
                    type="button"
                    class="card-back"
                    :aria-label="`Girar la carta ${i + 1}`"
                    data-testid="face-down"
                    :disabled="i !== revealed"
                    @click="reveal"
                >
                    ?
                </button>
            </div>
        </div>

        <div v-if="finished" class="mt-4" data-testid="final">
            <p class="text-muted">Saldo: <span class="text-coin" data-testid="balance">{{ balance }}</span> monedas</p>
            <div v-if="closable" class="mt-3">
                <PixelButton primary @click="emit('close')">Continuar</PixelButton>
            </div>
        </div>
    </Panel>
</template>

<style scoped>
.card-back {
    display: grid;
    place-items: center;
    width: 136px;
    min-height: 224px; /* como la carta (v0.4/10) para que no salte al girarla */
    background: repeating-linear-gradient(45deg, var(--panel-2), var(--panel-2) 8px, var(--panel) 8px, var(--panel) 16px);
    border: 3px solid var(--line);
    box-shadow: 3px 3px 0 var(--shadow);
    color: var(--muted);
    font-family: 'Press Start 2P', monospace;
    font-size: 20px;
    touch-action: manipulation;
}
.card-back:disabled {
    opacity: 0.6;
}
.flip {
    animation: flip 0.4s steps(4);
}
@keyframes flip {
    0% { transform: scaleX(0); }
    100% { transform: scaleX(1); }
}
@media (prefers-reduced-motion: reduce) {
    .flip { animation: none; }
}
</style>

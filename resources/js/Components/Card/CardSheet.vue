<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import Card from './Card.vue';
import { KEYWORDS, splitKeywords } from './keywords.js';
import PixelButton from '@/Components/Pixel/PixelButton.vue';

const props = defineProps({
    card: { type: Object, required: true },
});

const emit = defineEmits(['close']);

const parts = computed(() => splitKeywords(props.card.text));
const open = ref(null);
const explanation = computed(() => KEYWORDS.find((k) => k.id === open.value));
const toggle = (id) => (open.value = open.value === id ? null : id);

const onKey = (event) => event.key === 'Escape' && emit('close');
onMounted(() => document.addEventListener('keydown', onKey));
onUnmounted(() => document.removeEventListener('keydown', onKey));
</script>

<template>
    <div class="fixed inset-0 z-30 flex items-end justify-center bg-ink/70 p-4" @click.self="emit('close')">
        <div
            class="grid w-full max-w-md grid-cols-[auto_minmax(0,1fr)] gap-3 border-[3px] border-line bg-panel p-3 shadow-pixel-lg"
            role="dialog"
            aria-modal="true"
            aria-label="Detalle de carta"
        >
            <Card :card="card" large />
            <div class="min-w-0 text-[19px] leading-tight text-muted">
                <p class="font-display text-[11px] text-text">{{ card.name }}</p>
                <p class="mt-2 text-text" data-card-text>
                    <template v-if="!card.text">Sin efecto.</template>
                    <template v-for="(part, i) in parts" :key="i">
                        <button
                            v-if="part.keyword"
                            type="button"
                            class="inline-block min-h-[44px] cursor-pointer align-middle text-left underline decoration-dotted underline-offset-4"
                            :data-keyword="part.keyword"
                            :aria-expanded="open === part.keyword"
                            @click="toggle(part.keyword)"
                        >{{ part.text }}</button>
                        <template v-else>{{ part.text }}</template>
                    </template>
                </p>
                <p
                    class="mt-2 text-text"
                    :class="explanation && 'border-[3px] border-line bg-panel-2 p-2'"
                    role="status"
                    data-keyword-explanation
                >
                    <template v-if="explanation">
                        <span class="font-display text-[11px]">{{ explanation.label }}.</span> {{ explanation.text }}
                    </template>
                </p>
            </div>
            <div class="col-span-2">
                <PixelButton @click="emit('close')">Cerrar</PixelButton>
            </div>
        </div>
    </div>
</template>

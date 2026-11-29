<script setup>
import { onMounted, onUnmounted } from 'vue';
import Card from './Card.vue';
import PixelButton from '@/Components/Pixel/PixelButton.vue';

defineProps({
    card: { type: Object, required: true },
});

const emit = defineEmits(['close']);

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
                <p class="mt-2 text-text">{{ card.text || 'Sin efecto.' }}</p>
            </div>
            <div class="col-span-2">
                <PixelButton @click="emit('close')">Cerrar</PixelButton>
            </div>
        </div>
    </div>
</template>

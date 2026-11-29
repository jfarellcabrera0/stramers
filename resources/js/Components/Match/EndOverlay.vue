<script setup>
import { computed } from 'vue';

// Fin de la partida: resultado (victoria, derrota o empate) y los botones «Otra partida» y «Volver al menú».
const props = defineProps({
    result: { type: String, required: true }, // win | lose | draw
    reason: { type: String, default: null }, // grefg si ha ganado por el récord
});
defineEmits(['again', 'back']);

const title = computed(() => ({ win: '¡Has ganado!', lose: 'Has perdido', draw: 'Empate' })[props.result]);
const message = computed(() => {
    if (props.reason === 'grefg') return props.result === 'win' ? 'Tu TheGrefg ha batido el récord.' : 'El TheGrefg del rival ha batido el récord.';

    return {
        win: 'El canal rival se ha quedado sin viewers.',
        lose: 'Tu canal se ha quedado sin viewers.',
        draw: 'Los dos canales se han quedado sin viewers a la vez.',
    }[props.result];
});
</script>

<template>
    <div class="overlay" data-testid="end">
        <div class="box" role="dialog" aria-modal="true" aria-labelledby="end-title">
            <h2 id="end-title" data-testid="end-title">{{ title }}</h2>
            <p data-testid="end-message">{{ message }}</p>
            <button class="btn primary" data-testid="again" @click="$emit('again')">Otra partida</button>
            <button class="btn" data-testid="back" @click="$emit('back')">Volver al menú</button>
        </div>
    </div>
</template>

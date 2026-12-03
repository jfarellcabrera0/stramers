<script setup>
import PackReveal from '@/Components/Shop/PackReveal.vue';

// Fin del tutorial (CAP22-F01-AC02): no hay resultado, monedas ni experiencia de partida (CAP22-F01-AC07). La primera vez, el servidor
// ya ha abierto un sobre Normal gratis (CAP22-F01-AC04) y aquí solo se revela con el mismo componente que la tienda: nada se decide en el cliente.
defineProps({ pack: { type: Object, default: null } }); // { pack, cards, balance } o null
defineEmits(['back']);
</script>

<template>
    <div class="done" role="dialog" aria-label="Tutorial completado" data-testid="tutorial-done">
        <div class="done-card">
            <h2>¡Tutorial completado!</h2>
            <p>Ya sabes jugar: bits, cartas, ataques y viewers. Esta partida no cuenta en tu historial.</p>
            <template v-if="pack">
                <p data-testid="tutorial-gift">Tu regalo: un sobre {{ pack.pack }} gratis.</p>
                <PackReveal :pack="pack.pack" :cards="pack.cards" :balance="pack.balance" :closable="false" />
            </template>
            <button type="button" class="btn primary" data-testid="tutorial-back" @click="$emit('back')">Volver al inicio</button>
        </div>
    </div>
</template>

<style scoped>
.done { position: fixed; inset: 0; z-index: 40; display: grid; place-items: center; padding: 16px; overflow-y: auto; background: rgba(8, 10, 20, 0.8); }
.done-card { max-width: 480px; max-height: 100%; overflow-y: auto; padding: 20px; background: var(--panel, #181c2e); color: var(--text, #eef0fa); border: 2px solid var(--bits, #36d6c3); border-radius: 12px; text-align: center; }
h2 { margin: 0 0 8px; font-size: 20px; }
p { margin: 0 0 16px; font-size: 16px; }
.btn { min-height: 44px; }
</style>

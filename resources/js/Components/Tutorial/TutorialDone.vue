<script setup>
// Fin del tutorial (CAP22-F01-AC02): no hay resultado, monedas ni experiencia (CAP22-F01-AC07). La recompensa es de v0.4/09.
defineEmits(['back']);
</script>

<template>
    <div class="done" role="dialog" aria-label="Tutorial completado" data-testid="tutorial-done">
        <div class="card">
            <h2>¡Tutorial completado!</h2>
            <p>Ya sabes jugar: bits, cartas, ataques y viewers. Esta partida no cuenta en tu historial.</p>
            <button type="button" class="btn primary" data-testid="tutorial-back" @click="$emit('back')">Volver al inicio</button>
        </div>
    </div>
</template>

<style scoped>
.done { position: fixed; inset: 0; z-index: 40; display: grid; place-items: center; padding: 16px; background: rgba(8, 10, 20, 0.8); }
.card { max-width: 360px; padding: 20px; background: var(--panel, #181c2e); color: var(--text, #eef0fa); border: 2px solid var(--bits, #36d6c3); border-radius: 12px; text-align: center; }
h2 { margin: 0 0 8px; font-size: 20px; }
p { margin: 0 0 16px; font-size: 16px; }
.btn { min-height: 44px; }
</style>

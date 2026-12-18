<script setup>
// `tappable` convierte la etiqueta en un botón con zona de toque de 44 px; crece con relleno, no con fuente (CAP21-F01-AC02).
defineProps({ tappable: { type: Boolean, default: false } });
</script>

<template>
    <button
        v-if="tappable"
        type="button"
        class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center border-2 border-line bg-panel-2 px-3 py-2 font-display text-[10px] text-text hover:border-text"
    >
        <slot />
    </button>
    <span v-else class="inline-flex items-center gap-1 whitespace-nowrap border-2 border-line bg-panel-2 px-2 py-1 font-display text-[10px] text-text">
        <slot />
    </span>
</template>

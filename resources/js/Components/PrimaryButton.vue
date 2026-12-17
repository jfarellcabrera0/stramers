<script setup>
defineProps({
    type: {
        type: String,
        default: 'submit',
    },
});
</script>

<template>
    <button :type="type" class="inline-flex min-h-[44px] items-center justify-center border-[3px] px-3 py-2 text-center font-display text-[10px] uppercase shadow-pixel hover:border-text focus:outline-none focus-visible:border-text active:translate-x-[2px] active:translate-y-[2px] active:shadow-none disabled:opacity-50 border-action bg-action text-ink">
        <slot />
    </button>
</template>

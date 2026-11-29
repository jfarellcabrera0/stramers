<script setup>
defineProps({
    value: String,
});
</script>

<template>
    <label class="block font-body text-[20px] text-muted">
        <span v-if="value">{{ value }}</span>
        <span v-else><slot /></span>
    </label>
</template>

<script setup>
defineProps({
    message: String,
});
</script>

<template>
    <div v-show="message">
        <p class="font-body text-[18px] text-live">
            {{ message }}
        </p>
    </div>
</template>

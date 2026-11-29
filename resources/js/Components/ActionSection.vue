<script setup>
import SectionTitle from './SectionTitle.vue';
</script>

<template>
    <div class="flex flex-col gap-3">
        <SectionTitle>
            <template #title>
                <slot name="title" />
            </template>
            <template #description>
                <slot name="description" />
            </template>
        </SectionTitle>

        <div class="">
            <div class="border-[3px] border-line bg-panel p-4 shadow-pixel-lg">
                <slot name="content" />
            </div>
        </div>
    </div>
</template>

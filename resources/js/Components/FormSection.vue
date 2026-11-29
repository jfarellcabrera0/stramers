<script setup>
import { computed, useSlots } from 'vue';
import SectionTitle from './SectionTitle.vue';

defineEmits(['submitted']);

const hasActions = computed(() => !! useSlots().actions);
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
            <form @submit.prevent="$emit('submitted')">
                <div class="border-[3px] border-line bg-panel p-4 shadow-pixel-lg">
                    <div class="grid grid-cols-6 gap-6">
                        <slot name="form" />
                    </div>
                </div>

                <div v-if="hasActions" class="mt-3 flex flex-wrap items-center justify-end gap-2 text-end">
                    <slot name="actions" />
                </div>
            </form>
        </div>
    </div>
</template>

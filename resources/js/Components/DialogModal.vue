<script setup>
import Modal from './Modal.vue';

const emit = defineEmits(['close']);

defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    maxWidth: {
        type: String,
        default: '2xl',
    },
    closeable: {
        type: Boolean,
        default: true,
    },
});

const close = () => {
    emit('close');
};
</script>

<template>
    <Modal
        :show="show"
        :max-width="maxWidth"
        :closeable="closeable"
        @close="close"
    >
        <div class="px-6 py-4">
            <div class="font-display text-[12px] text-text">
                <slot name="title" />
            </div>

            <div class="mt-4 font-body text-[19px] text-muted">
                <slot name="content" />
            </div>
        </div>

        <div class="flex flex-row flex-wrap justify-end gap-2 border-t-[3px] border-line bg-panel-2 px-6 py-4 text-end">
            <slot name="footer" />
        </div>
    </Modal>
</template>

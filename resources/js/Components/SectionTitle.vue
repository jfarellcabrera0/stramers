<template>
    <div class="flex justify-between">
        <div class="px-4 sm:px-0">
            <h3 class="font-display text-[12px] leading-relaxed text-text">
                <slot name="title" />
            </h3>

            <p class="mt-2 font-body text-[19px] text-muted">
                <slot name="description" />
            </p>
        </div>

        <div class="px-4 sm:px-0">
            <slot name="aside" />
        </div>
    </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { activity, isOnline } from './presence.js';

// Lista de amigos agrupada por estado (v0.6/57, GAP-095): «En línea · N» y «Desconectados · N».
// Con `selectable` cada fila emite `select`; sin él enlaza a la conversación.
const props = defineProps({
    friends: { type: Array, default: () => [] },
    active: { type: String, default: null },
    selectable: { type: Boolean, default: false },
});
const emit = defineEmits(['select']);

const groups = computed(() =>
    [
        { key: 'online', title: 'En línea', friends: props.friends.filter(isOnline) },
        { key: 'offline', title: 'Desconectados', friends: props.friends.filter((f) => !isOnline(f)) },
    ].filter((g) => g.friends.length > 0),
);

const row = (friend) => [
    'flex min-h-[44px] w-full items-center gap-3 border-[3px] bg-panel-2 p-2 text-left',
    props.active === friend.nick ? 'border-action' : 'border-line hover:border-text',
];
</script>

<template>
    <p v-if="friends.length === 0" class="text-muted" data-testid="friends-empty">Todavía no tienes amigos</p>
    <template v-else>
        <section v-for="group in groups" :key="group.key" class="mt-3" :data-group="group.key">
            <h3 class="font-display uppercase text-[10px] text-muted" data-testid="group-title">{{ group.title }} · {{ group.friends.length }}</h3>
            <ul class="mt-2 space-y-2">
                <li v-for="friend in group.friends" :key="friend.id" data-testid="friend">
                    <component
                        :is="selectable ? 'button' : Link"
                        v-bind="selectable ? { type: 'button' } : { href: route('messages.show', friend.nick) }"
                        :class="row(friend)"
                        :aria-current="active === friend.nick ? 'true' : undefined"
                        data-testid="friend-row"
                        @click="selectable && emit('select', friend)"
                    >
                        <span class="relative flex h-10 w-10 shrink-0 items-center justify-center border-[3px] border-line bg-ink font-display text-[12px] uppercase" aria-hidden="true">
                            {{ friend.nick.slice(0, 1) }}
                            <span class="absolute -bottom-1 -right-1 h-3 w-3 border-2 border-ink" :class="isOnline(friend) ? 'bg-action' : 'bg-muted'" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-display text-[10px]" data-testid="friend-nick-label">{{ friend.nick }}</span>
                            <span class="block truncate text-muted" :data-status="friend.status" data-testid="friend-activity">{{ activity(friend) }}</span>
                        </span>
                    </component>
                </li>
            </ul>
        </section>
    </template>
</template>

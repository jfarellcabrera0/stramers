<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';

// Campana de notificaciones del menú: muestra cuántas hay sin leer (nada si son 0) y abre el panel,
// que las pide al servidor (más recientes primero) y las marca como leídas. Cada notificación se puede
// borrar con «×». Mientras la pestaña está visible, consulta el contador cada 20 s (OT-002: sondeo, no websockets).
const props = defineProps({
    unread: { type: Number, default: 0 },
    // Cómo se piden las notificaciones; por defecto GET /notificaciones.
    load: { type: Function, default: () => window.axios.get(route('notifications.index')).then((r) => r.data) },
    // Consulta del contador sin marcar nada como leído: GET /notificaciones?count=1.
    poll: { type: Function, default: () => window.axios.get(route('notifications.index'), { params: { count: 1 } }).then((r) => r.data) },
    // Borra una notificación propia: DELETE /notificaciones/{id}.
    destroy: { type: Function, default: (id) => window.axios.delete(route('notifications.destroy', id)) },
    // Cada cuántos milisegundos se consulta el contador.
    interval: { type: Number, default: 20_000 },
});

const count = ref(props.unread);
watch(() => props.unread, (n) => (count.value = n));

const open = ref(false);
const items = ref([]);
const error = ref(false);

async function refreshCount() {
    if (document.hidden) return;
    try {
        count.value = (await props.poll()).unread;
    } catch (e) {
        // Sin red no pasa nada: se conserva el contador y se vuelve a intentar en el siguiente turno.
    }
}

let timer = null;
const onVisible = () => {
    if (!document.hidden) refreshCount();
};

onMounted(() => {
    timer = setInterval(refreshCount, props.interval);
    document.addEventListener('visibilitychange', onVisible);
});

onBeforeUnmount(() => {
    clearInterval(timer);
    document.removeEventListener('visibilitychange', onVisible);
});

async function remove(item) {
    error.value = false;
    try {
        await props.destroy(item.id);
        items.value = items.value.filter((i) => i.id !== item.id);
    } catch (e) {
        error.value = 'delete';
    }
}

async function toggle() {
    open.value = !open.value;
    if (!open.value) return;
    error.value = false;
    try {
        const data = await props.load();
        items.value = data.items;
        count.value = 0; // al abrir el panel, todas pasan a leídas
    } catch (e) {
        error.value = 'load';
    }
}
</script>

<template>
    <div class="relative inline-block">
        <button
            type="button"
            class="relative flex min-h-[44px] min-w-[44px] items-center justify-center border-[3px] border-line bg-panel-2 shadow-pixel"
            :aria-label="count > 0 ? `Notificaciones: ${count} sin leer` : 'Notificaciones'"
            :aria-expanded="open"
            data-testid="bell"
            @click="toggle"
        >
            <span aria-hidden="true" class="font-display text-[14px]">🔔</span>
            <span
                v-if="count > 0"
                class="absolute -right-2 -top-2 min-w-[22px] border-2 border-ink bg-live px-1 text-center font-display text-[10px] leading-[18px] text-white"
                data-testid="bell-count"
            >{{ count }}</span>
        </button>

        <div v-if="open" class="absolute right-0 z-20 mt-2 w-[min(320px,calc(100vw-32px))] border-[3px] border-line bg-panel p-3 shadow-pixel-lg" role="region" aria-label="Notificaciones">
            <p v-if="error === 'load'" class="text-live" data-testid="bell-error">No se han podido cargar las notificaciones</p>
            <p v-else-if="items.length === 0" class="text-muted" data-testid="bell-empty">No tienes notificaciones</p>
            <template v-else>
                <p v-if="error === 'delete'" class="mb-2 text-live" data-testid="bell-error">No se ha podido borrar la notificación</p>
                <ul class="space-y-2">
                    <li v-for="item in items" :key="item.id" class="flex items-center gap-2" data-testid="bell-item">
                        <Link v-if="item.url" :href="item.url" class="block min-w-0 flex-1 text-text">{{ item.text }}</Link>
                        <span v-else class="min-w-0 flex-1">{{ item.text }}</span>
                        <button
                            type="button"
                            class="flex min-h-[44px] min-w-[44px] items-center justify-center border-[3px] border-line bg-panel-2 font-display text-[12px]"
                            aria-label="Borrar notificación"
                            data-testid="bell-delete"
                            @click="remove(item)"
                        >×</button>
                    </li>
                </ul>
            </template>
        </div>
    </div>
</template>

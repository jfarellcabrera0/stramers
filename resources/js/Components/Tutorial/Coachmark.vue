<script setup>
import { nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { placeBubble, selectorFor } from '@/Game/tutorial/placement.js';

// Aviso tipo «foco» del tutorial (docs/design/estilo.md, «Tutorial»): oscurece la pantalla salvo lo señalado, con una burbuja de texto
// corto y una flecha. La burbuja va arriba o abajo según quede sitio, para no tapar lo señalado (CAP22-F01-AC06). No bloquea toques:
// qué se puede hacer lo decide el servidor (solo la acción del paso).
const props = defineProps({
    highlight: { type: String, required: true }, // clave de `steps.js`
    text: { type: String, required: true },
    next: { type: Boolean, default: false }, // «Siguiente»: solo en los pasos que no piden una acción
});
defineEmits(['next']);

const bubble = ref(null);
const box = reactive({ found: false, top: 0, left: 0, width: 0, height: 0 });
const place = reactive({ side: 'below', top: 0, left: 0, width: 0, arrowLeft: 0, ready: false });
let frame = 0;
let timer = 0;

function measure() {
    const el = document.querySelector(selectorFor(props.highlight));
    if (!el) {
        box.found = false;

        return;
    }
    // Lo señalado se trae a la vista antes de medir: el aviso se lee sin desplazar la pantalla a mano.
    el.scrollIntoView?.({ block: 'nearest', inline: 'nearest' });
    const r = el.getBoundingClientRect();
    Object.assign(box, { found: true, top: r.top, left: r.left, width: r.width, height: r.height });
    const own = bubble.value?.getBoundingClientRect();
    const viewport = { width: window.innerWidth, height: window.innerHeight };
    Object.assign(place, placeBubble(box, { width: own?.width || 320, height: own?.height || 80 }, viewport), { ready: true });
}

const schedule = () => {
    cancelAnimationFrame(frame);
    frame = requestAnimationFrame(measure);
};

watch(() => [props.highlight, props.text, props.next], () => nextTick(schedule));
onMounted(() => {
    schedule();
    window.addEventListener('resize', schedule);
    window.addEventListener('scroll', schedule, true);
    timer = window.setInterval(measure, 400); // la mesa se mueve (cartas que entran, animaciones): se vuelve a medir
});
onBeforeUnmount(() => {
    cancelAnimationFrame(frame);
    clearInterval(timer);
    window.removeEventListener('resize', schedule);
    window.removeEventListener('scroll', schedule, true);
});
</script>

<template>
    <div class="coach" data-testid="coachmark" aria-live="polite">
        <div v-if="box.found" class="spot" :style="{ top: `${box.top - 4}px`, left: `${box.left - 4}px`, width: `${box.width + 8}px`, height: `${box.height + 8}px` }" data-testid="coach-spot"></div>
        <div
            ref="bubble" class="bubble" :class="place.side" data-testid="coach-bubble" role="status"
            :style="{ top: `${place.top}px`, left: `${place.left}px`, width: `${place.width || 320}px`, visibility: place.ready ? 'visible' : 'hidden' }"
        >
            <p class="text">{{ text }}</p>
            <button v-if="next" type="button" class="btn primary" data-testid="coach-next" @click="$emit('next')">Siguiente</button>
            <span class="arrow" :style="{ left: `${place.arrowLeft}px` }" aria-hidden="true"></span>
        </div>
    </div>
</template>

<style scoped>
.coach { position: fixed; inset: 0; z-index: 25; pointer-events: none; }
.spot { position: fixed; border-radius: 10px; box-shadow: 0 0 0 9999px rgba(8, 10, 20, 0.66), 0 0 0 2px var(--bits, #36d6c3); transition: all 0.2s; }
.bubble {
    position: fixed; box-sizing: border-box; display: flex; align-items: center; gap: 10px; padding: 10px 12px; pointer-events: auto;
    background: var(--panel, #181c2e); color: var(--text, #eef0fa); border: 2px solid var(--bits, #36d6c3); border-radius: 10px;
    font-size: 16px; line-height: 1.25; max-height: 40vh; overflow: auto;
}
.text { margin: 0; flex: 1; }
.bubble .btn { min-width: 44px; min-height: 44px; flex: none; }
.arrow { position: absolute; width: 12px; height: 12px; background: var(--panel, #181c2e); transform: translateX(-50%) rotate(45deg); border: 2px solid var(--bits, #36d6c3); }
.below .arrow { top: -8px; border-right: 0; border-bottom: 0; }
.above .arrow { bottom: -8px; border-left: 0; border-top: 0; }
</style>

import { reactive, watch } from 'vue';
import { sound } from '@/Game/ui/sound.js';

// Ajustes de comodidad (v0.6/09). Defecto reversible (GAP-090): se guardan en el dispositivo (localStorage), no en el perfil.
const KEY = 'stramers-comfort';
export const FAST_ATTACK_MS = 300;
export const NORMAL_ATTACK_MS = 360;

const prefersReduced = () => !!globalThis.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

const load = () => {
    let saved = {};
    try {
        saved = JSON.parse(localStorage.getItem(KEY) ?? '{}') ?? {};
    } catch (e) {
        saved = {};
    }
    const flag = (name, fallback) => (typeof saved[name] === 'boolean' ? saved[name] : fallback);

    return {
        vibration: flag('vibration', true),
        fastAnimations: flag('fastAnimations', false),
        reduceMotion: flag('reduceMotion', prefersReduced()), // por defecto sigue a prefers-reduced-motion
        sound: sound.on,
        leftHanded: flag('leftHanded', false),
        largeText: flag('largeText', false),
    };
};

export const comfort = reactive(load());
let reduceChosen = (() => { try { return typeof JSON.parse(localStorage.getItem(KEY) ?? '{}')?.reduceMotion === 'boolean'; } catch (e) { return false; } })();

const CLASSES = { reduceMotion: 'comfort-reduce-motion', leftHanded: 'comfort-left-handed', largeText: 'comfort-large-text', fastAnimations: 'comfort-fast' };

export function applyComfort() {
    const el = globalThis.document?.documentElement;
    if (!el) return;
    Object.entries(CLASSES).forEach(([key, cls]) => el.classList.toggle(cls, comfort[key]));
}

function persist() {
    const { sound: _sound, ...rest } = comfort; // el sonido lo guarda `sound.js`
    try {
        localStorage.setItem(KEY, JSON.stringify(rest));
    } catch (e) {
        // sin almacenamiento: el ajuste dura lo que la página
    }
}

watch(comfort, () => {
    persist();
    applyComfort();
});

/** Cambia un ajuste; el sonido se delega en `sound.js`, que ya lo recuerda. */
export function setComfort(name, value) {
    if (name === 'sound') {
        if (sound.on !== value) sound.toggle();
        comfort.sound = sound.on;

        return;
    }
    if (name === 'reduceMotion') reduceChosen = true;
    comfort[name] = value;
}

/** ¿Hay que quitar temblor y destellos? */
export const reducedMotion = () => (reduceChosen ? comfort.reduceMotion : prefersReduced());

/** Duración de la animación de ataque (0,3 s con «animaciones rápidas»). */
export const attackMs = () => (comfort.fastAnimations ? FAST_ATTACK_MS : NORMAL_ATTACK_MS);

/** Factor de tiempo de los ataques: 300/360 con «animaciones rápidas». */
export const attackScale = () => attackMs() / NORMAL_ATTACK_MS;

/** Vibra (al elegir, impactar y morir) si el ajuste está activo y el dispositivo puede. Devuelve si vibró. */
export function vibrate(pattern) {
    if (!comfort.vibration || !globalThis.navigator?.vibrate) return false;

    return globalThis.navigator.vibrate(pattern) !== false;
}

export const useComfort = () => ({ comfort, setComfort, vibrate, attackMs, attackScale, reducedMotion });

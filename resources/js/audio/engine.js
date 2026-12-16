// Motor de audio: contexto Web Audio, desbloqueo por primer gesto y silencio.
// Sin archivos: todo se sintetiza. GAP-090.
const KEY = 'stramers-sfx';
const GESTURES = ['pointerdown', 'touchstart', 'keydown'];

let ctx = null;
let master = null;
let unlocked = false;
let enabled = false;
let listening = false;
const listeners = new Set();

try {
    enabled = localStorage.getItem(KEY) === '1';
} catch (e) {
    enabled = false;
}

function createContext() {
    const Ctor = typeof window !== 'undefined' ? window.AudioContext || window.webkitAudioContext : null;
    if (!Ctor) return null;
    try {
        ctx = new Ctor();
        master = ctx.createGain();
        master.gain.value = 0.8;
        master.connect(ctx.destination);
    } catch (e) {
        ctx = null;
        master = null;
    }

    return ctx;
}

function onGesture() {
    stopListening();
    unlocked = true;
    if (enabled) ready();
}

function stopListening() {
    if (!listening || typeof window === 'undefined') return;
    GESTURES.forEach((g) => window.removeEventListener(g, onGesture, true));
    listening = false;
}

/** Espera el primer gesto del usuario (en móvil, el primer toque). */
export function listenForUnlock() {
    if (listening || unlocked || typeof window === 'undefined') return;
    GESTURES.forEach((g) => window.addEventListener(g, onGesture, { capture: true, passive: true }));
    listening = true;
}

/** Contexto listo para sonar, o null si no hay gesto, está en silencio o no hay Web Audio. */
export function ready() {
    if (!enabled || !unlocked) return null;
    if (!ctx && !createContext()) return null;
    if (ctx.state === 'suspended') ctx.resume?.();

    return ctx;
}

export const output = () => master;
export const isEnabled = () => enabled;
export const isUnlocked = () => unlocked;

export function setEnabled(value) {
    enabled = !!value;
    try {
        localStorage.setItem(KEY, enabled ? '1' : '0');
    } catch (e) {
        // sin almacenamiento: dura lo que la página
    }
    listeners.forEach((fn) => fn(enabled));
    if (enabled) ready();

    return enabled;
}

/** Avisa de cambios de silencio (la música se para al desactivar). */
export function onEnabledChange(fn) {
    listeners.add(fn);

    return () => listeners.delete(fn);
}

/** Solo para tests. */
export function __reset() {
    stopListening();
    ctx = null;
    master = null;
    unlocked = false;
    enabled = false;
    listeners.clear();
}

listenForUnlock();

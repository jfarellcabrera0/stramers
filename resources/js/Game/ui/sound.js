// Sonido chiptune sintetizado (sin archivos). Desactivado por defecto; se recuerda en localStorage.
let ctx = null;
let on = false;
try {
    on = localStorage.getItem('stramers-sfx') === '1';
} catch (e) {
    on = false;
}

function ensure() {
    if (!ctx) {
        try {
            ctx = new (window.AudioContext || window.webkitAudioContext)();
        } catch (e) {
            on = false;

            return;
        }
    }
    if (ctx.state === 'suspended') ctx.resume();
}

function tone(freq, dur, type = 'square', vol = 0.05, slide = 0, delay = 0) {
    const t = ctx.currentTime + delay;
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();
    osc.type = type;
    osc.frequency.setValueAtTime(freq, t);
    if (slide) osc.frequency.linearRampToValueAtTime(Math.max(30, freq + slide), t + dur);
    gain.gain.setValueAtTime(vol, t);
    gain.gain.exponentialRampToValueAtTime(0.0001, t + dur);
    osc.connect(gain).connect(ctx.destination);
    osc.start(t);
    osc.stop(t + dur + 0.03);
}

const seq = (notes, dur, type, vol, gap) => notes.forEach((f, i) => tone(f, dur, type, vol, 0, i * gap));

const SOUNDS = {
    play: () => seq([440, 660], 0.07, 'square', 0.04, 0.06),
    hit: () => tone(200, 0.12, 'square', 0.06, -90),
    face: () => tone(150, 0.2, 'sawtooth', 0.06, -70),
    ko: () => tone(320, 0.28, 'triangle', 0.08, -260),
    heal: () => seq([523, 784], 0.1, 'triangle', 0.06, 0.08),
    buff: () => seq([392, 523, 659], 0.06, 'square', 0.035, 0.05),
    bit: () => seq([988, 1319], 0.08, 'square', 0.04, 0.06),
    turn: () => seq([523, 659], 0.06, 'square', 0.03, 0.07),
    tick: () => tone(880, 0.05, 'square', 0.03),
    stage: () => seq([330, 247, 392, 523], 0.08, 'square', 0.045, 0.06),
    combo: () => seq([523, 659, 784, 1047, 1319], 0.12, 'square', 0.05, 0.09),
    win: () => seq([523, 659, 784, 1047, 784, 1047], 0.14, 'square', 0.05, 0.12),
    lose: () => seq([392, 330, 262, 196], 0.22, 'triangle', 0.07, 0.18),
};

export const sound = {
    get on() {
        return on;
    },
    toggle() {
        on = !on;
        try {
            localStorage.setItem('stramers-sfx', on ? '1' : '0');
        } catch (e) {
            // sin almacenamiento: el sonido solo dura lo que la página
        }
        if (on) {
            ensure();
            SOUNDS.turn();
        }

        return on;
    },
    play(name) {
        if (!on) return;
        ensure();
        if (ctx) SOUNDS[name]?.();
    },
};

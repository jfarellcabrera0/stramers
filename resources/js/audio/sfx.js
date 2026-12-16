import { ready, output } from './engine.js';

const VARIATION = 0.03; // ±3 % de tono por disparo
let expansion = null;

// Cada nota: [frecuencia, duración, onda, volumen, deslizamiento, retardo]
const n = (f, d, type = 'square', vol = 0.05, slide = 0, delay = 0) => ({ f, d, type, vol, slide, delay });
const seq = (freqs, d, type, vol, gap) => freqs.map((f, i) => n(f, d, type, vol, 0, i * gap));

export const SOUNDS = {
    // interfaz
    clic: [n(660, 0.04, 'square', 0.03)],
    escenario: seq([330, 247, 392, 523], 0.08, 'square', 0.045, 0.06),
    tick: [n(880, 0.05, 'square', 0.03)],
    turno: seq([523, 659], 0.06, 'square', 0.03, 0.07),
    // combate
    elegir: seq([440, 660], 0.07, 'square', 0.04, 0.06),
    embestida: [n(180, 0.18, 'sawtooth', 0.05, 320)],
    golpe: [n(200, 0.12, 'square', 0.06, -90)],
    golpeCara: [n(150, 0.2, 'sawtooth', 0.06, -70)],
    muerte: [n(320, 0.28, 'triangle', 0.08, -260)],
    curar: seq([523, 784], 0.1, 'triangle', 0.06, 0.08),
    mejora: seq([392, 523, 659], 0.06, 'square', 0.035, 0.05),
    bit: seq([988, 1319], 0.08, 'square', 0.04, 0.06),
    combo: seq([523, 659, 784, 1047, 1319], 0.12, 'square', 0.05, 0.09),
    // sobres
    temblor: [n(90, 0.3, 'sawtooth', 0.04, 25), n(95, 0.3, 'square', 0.02, -15)],
    rasgado: [n(1400, 0.22, 'sawtooth', 0.04, -1100)],
    destello: [n(1200, 0.3, 'triangle', 0.05, 900)],
    // revelado por rareza
    plop: [n(300, 0.08, 'triangle', 0.06, 200)],
    ding: seq([1047, 1568], 0.18, 'triangle', 0.05, 0.07),
    acorde: [n(523, 0.5, 'triangle', 0.04), n(659, 0.5, 'triangle', 0.04), n(784, 0.5, 'triangle', 0.04)],
    fanfarria: seq([523, 523, 523, 659, 784, 1047], 0.16, 'square', 0.05, 0.12),
    // resultado
    victoria: seq([523, 659, 784, 1047, 784, 1047], 0.14, 'square', 0.05, 0.12),
    derrota: seq([392, 330, 262, 196], 0.22, 'triangle', 0.07, 0.18),
};

// Nombres antiguos de visuals.js
export const ALIASES = { play: 'elegir', hit: 'golpe', face: 'golpeCara', ko: 'muerte', heal: 'curar', buff: 'mejora', turn: 'turno', stage: 'escenario', win: 'victoria', lose: 'derrota' };

/** Sintetiza una nota en `ctx` a partir de `t0`. */
export function voice(ctx, dest, note, t0, pitch = 1) {
    const t = t0 + note.delay;
    const f = note.f * pitch;
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();
    osc.type = note.type;
    osc.frequency.setValueAtTime(f, t);
    if (note.slide) osc.frequency.linearRampToValueAtTime(Math.max(30, f + note.slide * pitch), t + note.d);
    gain.gain.setValueAtTime(note.vol, t);
    gain.gain.exponentialRampToValueAtTime(0.0001, t + note.d);
    osc.connect(gain);
    gain.connect(dest);
    osc.start(t);
    osc.stop(t + note.d + 0.03);
}

export const sfx = {
    /** Suena en el acto (mismo fotograma que su animación). No lanza sin contexto de audio. */
    play(name, { volume = 1, delay = 0 } = {}) {
        const notes = SOUNDS[ALIASES[name] ?? name];
        if (!notes) return false;
        const ctx = ready();
        if (!ctx) return false;
        const pitch = 1 + (Math.random() * 2 - 1) * VARIATION;
        const dest = output() ?? ctx.destination;
        notes.forEach((note) => voice(ctx, dest, volume === 1 ? note : { ...note, vol: note.vol * volume }, ctx.currentTime + delay, pitch));

        return true;
    },
    /** Expansión activa: reservada para variar los timbres (sin efecto sonoro aún). */
    setExpansion(id) {
        expansion = id ?? null;
    },
    get expansion() {
        return expansion;
    },
};

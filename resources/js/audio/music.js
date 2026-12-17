import { ready, output, onEnabledChange } from './engine.js';

// Pistas sintetizadas (sin archivos). Decisión P3: solo «C · lo-fi» y «D · sombría»; el menú va sin música.
export const TRACKS = {
    lofi: { bpm: 80, root: 196, steps: [0, 3, 7, 10, 7, 3, 5, 3], wave: 'triangle', vol: 0.03 },
    sombria: { bpm: 76, root: 146.8, steps: [0, 7, 3, 10, 0, 8, 3, 7], wave: 'sine', vol: 0.035, strings: true, vinyl: true },
};
const MATCH_TRACKS = Object.keys(TRACKS);

const AHEAD = 0.25; // segundos que se programan por adelantado
let timer = null;
let current = null; // { name, step, next, tension }

const hz = (root, semis) => root * 2 ** (semis / 12);

function schedule() {
    const ctx = ready();
    if (!ctx || !current) return;
    const track = TRACKS[current.name];
    const beat = 60 / track.bpm / 2;
    const dest = output() ?? ctx.destination;
    if (current.next < ctx.currentTime) current.next = ctx.currentTime;
    while (current.next < ctx.currentTime + AHEAD) {
        const semis = track.steps[current.step % track.steps.length];
        note(ctx, dest, hz(track.root, semis), current.next, beat * 0.9, track.wave, track.vol);
        // capa de tensión: pulso grave en cada tiempo
        if (current.tension && current.step % 2 === 0) note(ctx, dest, track.root / 2, current.next, beat * 1.6, 'square', track.vol * 1.4);
        // cuerdas (D): pad largo una octava por debajo cada compás
        if (track.strings && current.step % 8 === 0) note(ctx, dest, track.root / 2, current.next, beat * 8, 'sawtooth', track.vol * 0.35);
        if (track.vinyl && current.step % 8 === 0) vinyl(ctx, dest, current.next, beat * 8, 0.02);
        current.next += beat;
        current.step += 1;
    }
}

function vinyl(ctx, dest, t, d, vol) {
    if (!ctx.createBuffer || !ctx.createBufferSource) return;
    const len = Math.max(1, Math.floor((ctx.sampleRate ?? 44100) * d));
    const buf = ctx.createBuffer(1, len, ctx.sampleRate ?? 44100);
    const data = buf.getChannelData?.(0);
    if (data) for (let i = 0; i < len; i++) data[i] = (Math.random() * 2 - 1) * (Math.random() < 0.002 ? 1 : 0.08);
    const src = ctx.createBufferSource();
    const gain = ctx.createGain();
    src.buffer = buf;
    gain.gain.setValueAtTime(vol, t);
    src.connect(gain);
    gain.connect(dest);
    src.start(t);
}

function note(ctx, dest, f, t, d, type, vol) {
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();
    osc.type = type;
    osc.frequency.setValueAtTime(f, t);
    gain.gain.setValueAtTime(vol, t);
    gain.gain.exponentialRampToValueAtTime(0.0001, t + d);
    osc.connect(gain);
    gain.connect(dest);
    osc.start(t);
    osc.stop(t + d + 0.02);
}

function halt() {
    if (timer) clearInterval(timer);
    timer = null;
}

onEnabledChange((on) => {
    if (!on) halt();
    else if (current) timer = timer ?? setInterval(schedule, 100);
});

export const music = {
    /** Nombre de la pista en curso (o null). */
    get playing() {
        return current?.name ?? null;
    },
    /** Arranca música de partida (`partida` elige al azar entre las pistas) o una pista concreta; `tension` añade la capa grave (poca vida). */
    play(name, { tension = false } = {}) {
        if (name === 'partida') {
            name = MATCH_TRACKS.includes(current?.name) ? current.name : MATCH_TRACKS[Math.floor(Math.random() * MATCH_TRACKS.length)];
        }
        if (!TRACKS[name]) return false;
        if (current?.name === name) {
            current.tension = !!tension;

            return true;
        }
        halt();
        current = { name, step: 0, next: 0, tension: !!tension };
        if (!ready()) return false; // sin gesto o en silencio: no se crea ningún nodo
        schedule();
        timer = setInterval(schedule, 100);

        return true;
    },
    setTension(value) {
        if (current) current.tension = !!value;
    },
    stop() {
        halt();
        current = null;
    },
};

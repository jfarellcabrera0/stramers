import { ready, output, onEnabledChange } from './engine.js';

// Pistas sintetizadas (sin archivos). «partida» = «A · épica» del banco de pruebas (GAP-090).
export const TRACKS = {
    menu: { bpm: 96, root: 220, steps: [0, 7, 12, 7, 3, 7, 10, 7], wave: 'triangle', vol: 0.025 },
    partida: { bpm: 128, root: 164.8, steps: [0, 0, 7, 0, 5, 0, 7, 10], wave: 'sawtooth', vol: 0.02 },
};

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
        current.next += beat;
        current.step += 1;
    }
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
    /** Arranca una pista; `tension` añade la capa grave (poca vida). */
    play(name, { tension = false } = {}) {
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

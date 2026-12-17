// @vitest-environment happy-dom
import { beforeEach, describe, expect, it, vi } from 'vitest';

// Doble de AudioContext: la integración con el audio real del navegador queda pendiente (prueba manual).
let created;
let freqs;
function installContext() {
    created = { contexts: 0, nodes: 0 };
    freqs = [];
    const param = (rec) => ({ value: 0, setValueAtTime: (v) => rec && freqs.push(v), linearRampToValueAtTime() {}, exponentialRampToValueAtTime() {} });
    class FakeCtx {
        constructor() {
            created.contexts++;
            this.currentTime = 0;
            this.state = 'running';
            this.destination = {};
        }
        createGain() { created.nodes++; return { gain: param(false), connect() {} }; }
        createOscillator() { created.nodes++; return { frequency: param(true), connect() {}, start() {}, stop() {} }; }
    }
    window.AudioContext = FakeCtx;
}

async function load() {
    vi.resetModules();
    const engine = await import('../engine.js');
    engine.__reset();
    engine.listenForUnlock();
    const audio = await import('../index.js');
    return { engine, ...audio };
}

describe('audio', () => {
    beforeEach(() => {
        localStorage.clear();
        installContext();
    });

    it('API: sfx.play no lanza sin contexto de audio', async () => {
        const { sfx, setEnabled } = await load();
        delete window.AudioContext;
        setEnabled(true);
        window.dispatchEvent(new Event('pointerdown'));
        expect(() => sfx.play('golpe')).not.toThrow();
        expect(sfx.play('golpe')).toBe(false);
    });

    it('API: sfx.play(golpe) suena tras el gesto', async () => {
        const { sfx, setEnabled } = await load();
        setEnabled(true);
        window.dispatchEvent(new Event('pointerdown'));
        expect(sfx.play('golpe')).toBe(true);
        expect(created.nodes).toBeGreaterThan(0);
        expect(sfx.play('inexistente')).toBe(false);
    });

    it('alias antiguos de visuals.js (stage, turn) suenan', async () => {
        const { sfx, setEnabled } = await load();
        setEnabled(true);
        window.dispatchEvent(new Event('pointerdown'));
        expect(sfx.play('stage')).toBe(true);
        expect(sfx.play('turn')).toBe(true);
    });

    it('Variación: dos disparos difieren en tono dentro de ±3 %', async () => {
        const { sfx, setEnabled } = await load();
        setEnabled(true);
        window.dispatchEvent(new Event('pointerdown'));
        const ratios = [];
        for (let i = 0; i < 20; i++) {
            freqs = [];
            sfx.play('golpe');
            ratios.push(freqs[0] / 200);
        }
        ratios.forEach((r) => expect(Math.abs(r - 1)).toBeLessThanOrEqual(0.03));
        expect(new Set(ratios).size).toBeGreaterThan(1);
    });

    it('Desbloqueo: antes del primer gesto no suena; después, sí', async () => {
        const { sfx, setEnabled } = await load();
        setEnabled(true);
        expect(sfx.play('golpe')).toBe(false);
        expect(created.contexts).toBe(0);
        window.dispatchEvent(new Event('touchstart'));
        expect(sfx.play('golpe')).toBe(true);
        expect(created.contexts).toBe(1);
    });

    it('Silencio: con el sonido desactivado no se crea ningún nodo', async () => {
        const { sfx, music } = await load();
        window.dispatchEvent(new Event('pointerdown'));
        sfx.play('golpe');
        music.play('partida');
        expect(created.contexts).toBe(0);
        expect(created.nodes).toBe(0);
    });

    it('música: no hay pista de menú y la partida elige lofi o sombria al azar', async () => {
        const { music } = await load();
        const { TRACKS } = await import('../music.js');
        expect(Object.keys(TRACKS).sort()).toEqual(['lofi', 'sombria']);
        expect(TRACKS.lofi.bpm).toBe(80);
        expect(TRACKS.sombria.bpm).toBe(76);
        expect(music.play('menu')).toBe(false);
        const rnd = vi.spyOn(Math, 'random');
        rnd.mockReturnValueOnce(0.1);
        music.play('partida');
        expect(music.playing).toBe('lofi');
        music.stop();
        rnd.mockReturnValueOnce(0.9);
        music.play('partida');
        expect(music.playing).toBe('sombria');
        music.stop();
        rnd.mockRestore();
    });

    it('música: programa notas y se para al silenciar', async () => {
        vi.useFakeTimers();
        const { music, setEnabled } = await load();
        setEnabled(true);
        window.dispatchEvent(new Event('pointerdown'));
        expect(music.play('partida', { tension: true })).toBe(true);
        expect(created.nodes).toBeGreaterThan(0);
        setEnabled(false);
        const n = created.nodes;
        vi.advanceTimersByTime(1000);
        expect(created.nodes).toBe(n);
        music.stop();
        vi.useRealTimers();
    });
});

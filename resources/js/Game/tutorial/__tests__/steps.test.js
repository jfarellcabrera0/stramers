import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import { describe, expect, it } from 'vitest';
import cards from '../../../../../database/data/cartas.json';
import { coachFor } from '../coach.js';
import { placeBubble, selectorFor } from '../placement.js';
import { ACTION_STEPS, allows, STEPS, stepAt } from '../steps.js';
import fixture from './fixture.json';

const CLI = fileURLToPath(new URL('../../server/cli.js', import.meta.url));
// El mismo contrato que Laravel: una ejecución de Node por petición, con el catálogo de la siembra (sin los campos que no van al motor).
const snapshot = cards.map(({ obtainable, image_url: image, ...card }) => card);
const run = (request) => JSON.parse(execFileSync('node', [CLI], { input: JSON.stringify({ snapshot, difficulty: 'normal', ...request }) }).toString());
const create = () => run({ op: 'create', tutorial: true, playerDeck: fixture.player_deck, aiDeck: fixture.ai_deck, seed: fixture.seed });
const act = (response, action) => run({ op: 'act', state: response.state, action });

describe('pasos guiados del tutorial', () => {
    it('CAP22_F01_AC02 los pasos cubren bits, jugar, objetivo, atacar, viewers y pasar turno, y la partida fija llega al final con ellos', () => {
        expect(STEPS.map((s) => s.id)).toEqual(['bits', 'play', 'sleep', 'target', 'attack', 'viewers', 'end']);

        let response = create();
        expect(response.view.firstChannel).toBe(0); // empieza el jugador (GAP-066)
        expect(response.tutorial).toEqual({ step: 0, total: ACTION_STEPS.length, done: false });
        for (const step of ACTION_STEPS) {
            // Solo la acción del paso se ofrece, y es la que el paso permite.
            expect(response.legalActions).toHaveLength(1);
            expect(allows(step.allow, response.legalActions[0])).toBe(true);
            response = act(response, response.legalActions[0]);
            expect(response.error).toBeUndefined();
        }
        expect(response.tutorial.done).toBe(true);
        expect(response.legalActions).toEqual([]);
        expect(response.over).toBeNull();
    });

    it('CAP22_F01_AC02 el motor rechaza una acción legal que no es la del paso (red-proof: sin la comprobación pasaría)', () => {
        const start = create();
        const first = run({ op: 'view', state: start.state });
        expect(first.legalActions).toHaveLength(1);
        // `endTurn` es legal en el motor en cualquier momento, pero el paso 1 pide jugar a Streamer.
        expect(act(start, { type: 'endTurn' })).toEqual({ error: 'illegal_action' });
        expect(act(start, { type: 'play', handIndex: 0, targets: [] })).toEqual({ error: 'illegal_action' });
        // El paso no avanza con lo rechazado.
        expect(run({ op: 'view', state: start.state }).tutorial.step).toBe(0);
    });

    it('CAP22_F01_AC02 la vista del tutorial no lleva la mano de la IA ni la semilla', () => {
        const json = JSON.stringify(create().view);
        expect(create().view.channels[1].hand).toBeUndefined();
        expect(json).not.toContain(fixture.seed);
    });

    it('CAP22_F01_AC02 los avisos informativos preceden a su paso de acción y se pasan con «Siguiente»', () => {
        expect(stepAt(0).intro.map((s) => s.id)).toEqual(['bits']);
        expect(stepAt(0).step.id).toBe('play');
        expect(stepAt(4).intro.map((s) => s.id)).toEqual(['viewers']);
        expect(stepAt(ACTION_STEPS.length).step).toBeNull();

        const t = { step: 0, done: false };
        expect(coachFor(t, 0, false)).toMatchObject({ highlight: 'bits', next: true });
        expect(coachFor(t, 1, false)).toMatchObject({ highlight: 'hand:2', next: false });
        expect(coachFor({ step: 3, done: false }, 0, false)).toMatchObject({ highlight: 'unit:50', next: false });
        expect(coachFor({ step: 3, done: false }, 0, true)).toMatchObject({ highlight: 'rival-viewers' }); // elegir objetivo
        expect(coachFor({ step: 5, done: true }, 0, false)).toBeNull();
        expect(coachFor(null, 0, false)).toBeNull();
    });
});

describe('avisos a 390 px', () => {
    const viewport = { width: 390, height: 664 };
    const bubble = { width: 358, height: 96 };
    const overlap = (a, b) => a.left < b.left + b.width && b.left < a.left + a.width && a.top < b.top + b.height && b.top < a.top + a.height;

    it.each([
        ['bits arriba', { top: 120, left: 20, width: 90, height: 28 }],
        ['mano abajo', { top: 560, left: 100, width: 80, height: 100 }],
        ['viewers del rival', { top: 70, left: 12, width: 366, height: 60 }],
        ['pasar turno al centro', { top: 320, left: 250, width: 130, height: 44 }],
    ])('CAP22_F01_AC06 la burbuja no tapa lo señalado ni se sale de la pantalla (%s)', (_name, target) => {
        const place = placeBubble(target, bubble, viewport);
        expect(overlap({ ...place }, target)).toBe(false);
        expect(place.left).toBeGreaterThanOrEqual(16);
        expect(place.left + place.width).toBeLessThanOrEqual(viewport.width - 16);
        expect(place.top).toBeGreaterThanOrEqual(0);
        expect(place.top + place.height).toBeLessThanOrEqual(viewport.height);
    });

    it('CAP22_F01_AC06 si no cabe por ningún lado, la burbuja se recorta pero ni tapa lo señalado ni se sale de la pantalla', () => {
        const target = { top: 100, left: 20, width: 350, height: 460 };
        const place = placeBubble(target, { width: 358, height: 140 }, viewport);

        expect(place.height).toBeLessThan(140);
        expect(overlap({ ...place }, target)).toBe(false);
        expect(place.top).toBeGreaterThanOrEqual(0);
        expect(place.top + place.height).toBeLessThanOrEqual(viewport.height);
    });

    it('CAP22_F01_AC06 elige arriba si abajo no cabe', () => {
        expect(placeBubble({ top: 560, left: 100, width: 80, height: 100 }, bubble, viewport).side).toBe('above');
        expect(placeBubble({ top: 70, left: 12, width: 366, height: 60 }, bubble, viewport).side).toBe('below');
    });

    it('CAP22_F01_AC06 los textos caben en 2 líneas a 390 px y usan los términos del glosario', () => {
        for (const step of STEPS) {
            for (const text of [step.text, step.pick?.text].filter(Boolean)) {
                expect(text.length).toBeLessThanOrEqual(60);
                expect(text).not.toMatch(/energía|maná|hype|\bvida\b|guía/i); // sinónimos prohibidos de Bits, Viewers y Tutorial
            }
        }
    });

    it('CAP22_F01_AC02 cada paso señala algo que existe en la pantalla (selectores)', () => {
        for (const step of STEPS) expect(selectorFor(step.highlight)).toMatch(/^(\[data-(hand|unit|tut)="[^"]+"\]|#endTurn)$/);
    });
});

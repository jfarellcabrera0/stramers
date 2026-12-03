// Pasos guiados del tutorial como datos (CAP22-F01-AC02, arquitectura v0.4). Los lee el navegador (para señalar cada concepto)
// y el motor del servidor (`server/tutorial.js`, para aceptar solo la acción del paso actual): una sola fuente, JavaScript puro.
//
// Cada paso: `{ id, highlight, text, allow, pick? }`.
//  - `highlight`: qué señala el aviso: `bits`, `hand:<i>` (carta de la mano), `unit:<uid>` (creador propio), `rival-board`,
//    `rival-viewers` o `end-turn`.
//  - `allow`: la acción que acepta el servidor en ese paso (`{ type, handIndex?, targets?, attacker?, target? }`); cada clave dada
//    debe ser igual en la acción. Sin `allow` el paso solo informa y el navegador lo avanza con «Siguiente»: el servidor no lo cuenta.
//  - `pick`: si la acción pide elegir un objetivo, el segundo aviso, que sale con la carta o el creador ya elegido.
//
// La semilla y los mazos fijos de `config/stramers.php` (`tutorial.*`) hacen que `handIndex` y los `uid` de aquí sean siempre los
// mismos. `Game/tutorial/__tests__/steps.test.js` y `TutorialTest.php` comprueban que la partida fija llega al final con ellos (GAP-078).
export const STEPS = [
    { id: 'bits', highlight: 'bits', text: 'Tus bits son tu energía: cada carta cuesta bits y ganas uno más cada turno.', allow: null },
    {
        id: 'play', highlight: 'hand:2', text: 'Juega a Streamer: cuesta 1 bit.', allow: { type: 'play', handIndex: 2, targets: [] },
    },
    {
        id: 'sleep', highlight: 'end-turn', text: 'Tu creador necesita un turno para despertar. Pasa el turno.', allow: { type: 'endTurn' },
    },
    {
        id: 'target',
        highlight: 'hand:3',
        text: 'Cállate silencia a un creador rival. Juégala.',
        allow: { type: 'play', handIndex: 3, targets: [52] },
        pick: { highlight: 'rival-board', text: 'Elige a quién silenciar: el creador marcado.' },
    },
    {
        id: 'attack',
        highlight: 'unit:50',
        text: 'Tu creador ya puede atacar. Tócalo.',
        allow: { type: 'attack', attacker: 50, target: 'face' },
        pick: { highlight: 'rival-viewers', text: 'Ataca a los viewers del rival.' },
    },
    { id: 'viewers', highlight: 'rival-viewers', text: 'Los viewers son tu vida: a 0 pierdes el directo. Los del rival han bajado.', allow: null },
    {
        id: 'end', highlight: 'end-turn', text: 'Pasa el turno para terminar el tutorial.', allow: { type: 'endTurn' },
    },
];

/** Los pasos que piden una acción: el servidor guarda en `state.tutorialStep` cuántos lleva hechos. */
export const ACTION_STEPS = STEPS.filter((step) => step.allow);

/** ¿Cumple la acción lo que permite el paso? Todas las claves de `allow` deben ser iguales en la acción. */
export function allows(allow, action) {
    return !!allow && Object.entries(allow).every(([key, value]) => JSON.stringify(action?.[key]) === JSON.stringify(value));
}

/**
 * Lo que toca mostrar con `done` pasos de acción hechos: los avisos informativos que preceden al paso de acción (`intro`, que
 * avanzan con «Siguiente») y el paso de acción (`step`). Con todos hechos no hay paso: `step` es null.
 */
export function stepAt(done) {
    const step = ACTION_STEPS[done] ?? null;
    const index = step ? STEPS.indexOf(step) : STEPS.length;
    const before = done > 0 ? STEPS.indexOf(ACTION_STEPS[done - 1]) + 1 : 0;

    return { step, intro: STEPS.slice(before, index) };
}

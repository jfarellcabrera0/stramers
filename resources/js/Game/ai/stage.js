// Valoración de escenarios para la IA (CAP19-F04). Compartida por las tres dificultades: Normal la usa para decidir
// qué escenario juega y cuándo echa el del rival; Difícil la suma a la evaluación de la mesa.
// Con el experimento apagado (`state.experiments.stage` falso) nada de esto se consulta y la IA no cambia.

/** Lo que vale cada efecto de escenario para quien lo disfruta (ajuste de la IA, no valor de carta). */
const STAGE_WEIGHTS = { heal: 1.5, bonusBits: 4, memeDraw: 2, topAtkDamage: 2, duelBonus: 1.5 };

const creators = (ch) => ch.board.filter((u) => !u.building);

/** Cuánto vale para el canal `index` el escenario `stage` ({ slug, owner }); negativo si le perjudica. */
export function stageValue(state, stage, index) {
    const effect = stage ? state.cards[stage.slug]?.stage : null;
    if (!effect) return 0;
    const me = state.channels[index];
    const rival = state.channels[1 - index];
    const mine = stage.owner === index ? 1 : -1;
    let value = 0;

    // Efectos que solo favorecen a su dueño.
    if (effect.heal) value += mine * effect.heal * STAGE_WEIGHTS.heal;
    if (effect.bonusBits) value += mine * effect.bonusBits * STAGE_WEIGHTS.bonusBits;
    if (effect.memeDraw) value += mine * effect.memeDraw * STAGE_WEIGHTS.memeDraw;
    // Reglas para los dos: pesan según quién tiene creadores en mesa (a quién le duele o le sirve).
    if (effect.topAtkDamage) {
        value += (Math.min(creators(rival).length, 1) - Math.min(creators(me).length, 1)) * effect.topAtkDamage * STAGE_WEIGHTS.topAtkDamage;
    }
    if (effect.duelBonus) {
        value += Math.sign(creators(me).length - creators(rival).length) * effect.duelBonus * STAGE_WEIGHTS.duelBonus;
    }

    return value;
}

/**
 * Lo que gana el canal `index` al jugar el escenario `slug`: valor del nuevo menos el del actual, que se echa.
 * Si el actual es del rival y le perjudica, echarlo cuenta a favor; si es propio y bueno, no se cambia por uno peor.
 */
export function stagePlayGain(state, slug, index) {
    return stageValue(state, { slug, owner: index }, index) - stageValue(state, state.stage, index);
}

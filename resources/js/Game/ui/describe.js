// De los eventos del motor al registro de la partida: líneas de texto en español para el chat del directo.
// El motor no conoce los textos; aquí se redactan a partir de sus eventos.

const channelName = (channel) => (channel === 0 ? 'Tu canal' : 'El rival');
const faceName = (channel) => (channel === 1 ? 'los viewers del rival' : 'tus viewers');

/** Nombre de un creador por su uid, mirando los dos estados y los creadores que entran en la acción. */
export function makeNameOf(before, after, events, cards) {
    const names = new Map();
    for (const state of [before, after]) {
        for (const ch of state.channels) for (const u of ch.board) names.set(u.uid, u.name);
    }
    for (const e of events) if (e.type === 'enter') names.set(e.uid, cards[e.card]?.name ?? e.card);

    return (uid) => names.get(uid) ?? 'un creador';
}

const effectText = (e, nameOf, cards) => {
    const card = (slug) => cards[slug]?.name ?? slug;
    switch (e.card) {
        case 'jagger': return 'Mr. Jagger arrasa la mesa.';
        case 'dross': return e.count ? `Dross trae de vuelta a ${e.count} creador${e.count > 1 ? 'es' : ''} caído${e.count > 1 ? 's' : ''}.` : 'Dross no encuentra a nadie caído.';
        case 'xokas': return `ElXokas manda callar a ${nameOf(e.target)}.`;
        case 'willy': return 'Willyrex invoca un Golem NFT.';
        case 'dalas': return `Dalas destruye a ${nameOf(e.target)}.`;
        case 'millor': return e.channel === 0 ? `Slots: te toca ${e.gained ? card(e.gained) : 'una carta'}.` : 'Slots: el rival se lleva una carta al azar.';
        case 'shylily': return 'Shylily se duplica.';
        case 'patentado': return `${nameOf(e.target)} es inmune hasta tu próximo turno.`;
        case 'impuestos': return `${channelName(1 - e.channel)} pierde 1 bit máximo.`;
        case 'lag': return `${nameOf(e.target)} sufre lag y no podrá atacar en su próximo turno.`;
        case 'raid': return `Raid: llegan ${e.count} espectadores.`;
        case 'polimorf': return `${nameOf(e.target)} se convierte en un Roedor.`;
        case 'tonachot': return '¡Tonacho terrorista explota!';
        default: return null;
    }
};

/** Líneas del registro para los eventos de una acción. */
export function logLines(events, nameOf, cards) {
    const lines = [];
    const attacked = events.some((e) => e.type === 'attack');
    const card = (slug) => cards[slug]?.name ?? slug;

    for (const e of events) {
        let text = null;
        switch (e.type) {
            case 'play': text = cards[e.card]?.isUnit ? `${channelName(e.channel)} juega ${card(e.card)}.` : null; break;
            case 'cast': text = `${channelName(e.channel)} usa ${card(e.card)}.`; break;
            case 'attack':
                text = e.target === 'face'
                    ? `${nameOf(e.attacker)} ataca a ${faceName(1 - e.channel)}: −${e.damage}.`
                    : `${nameOf(e.attacker)} ataca a ${nameOf(e.target)}.`;
                break;
            case 'damage':
                if (attacked) break; // el choque ya lo cuenta el ataque
                text = `${card(e.source)} hace ${e.amount} de daño a ${e.target === 'face' ? faceName(e.channel) : nameOf(e.target)}.`;
                break;
            case 'death': text = `${nameOf(e.uid)} (${channelName(e.channel)}) se desconecta.`; break;
            case 'fatigue': text = `${channelName(e.channel)}: sin cartas en el mazo, pierde ${e.amount} viewers.`; break;
            case 'burn': text = `${channelName(e.channel)}: mano llena, se quema ${e.card ? card(e.card) : 'una carta'}.`; break;
            case 'comeback': text = e.channel === 1 ? 'El chat del rival se pone de su parte y le dona 1 bit.' : null; break;
            case 'combo': text = '¡COMBO! LMDShow y CameraCafé invocan a IlloJuan.'; break;
            case 'buff': text = e.quiet ? null : `${nameOf(e.uid)} gana +${e.atk}/+${e.hp}.`; break;
            case 'immune': text = `${nameOf(e.uid)} es inmune.`; break;
            case 'evade': text = `${nameOf(e.uid)} esquiva el golpe.`; break;
            case 'heal': text = e.target === 'face' ? `${channelName(e.channel)} recupera ${e.amount} viewers.` : null; break;
            case 'gacha':
                text = e.roll === 0 ? 'Gacha: 2 de daño a todos los rivales.' : e.roll === 2 ? `Gacha: ${e.channel === 0 ? 'robas' : 'el rival roba'} una carta épica.` : null;
                break;
            case 'record': text = `TheGrefg lleva ${e.turns}/3 turnos de récord.`; break;
            case 'over': text = e.reason === 'grefg' ? '¡TheGrefg bate el récord! Victoria por directo.' : null; break;
            case 'effect': text = effectText(e, nameOf, cards); break;
        }
        if (text) lines.push(text);
    }

    return lines;
}

// De los eventos del motor a lo que se ve y se oye: números flotantes, avisos, sonidos y el temblor.
// Es lógica pura (sin DOM); el dibujo está en effects.js.

const faceKey = (channel) => `face${channel}`;

/**
 * @param {Array} events eventos de una acción
 * @param {Record<string, {name: string}>} cards cartas del motor (por slug)
 * @param {number} me canal de quien mira (0 contra la IA; 0 o 1 entre amigos)
 * @returns {{floats: Array, stageSwap: ?{out: string, in: string}, played: Array<{rarity: string, key: string}>, dying: number[], entered: number[], hit: number[], shake: boolean, sounds: string[]}}
 */
export function visualsFor(events, cards, me = 0) {
    const v = { floats: [], dying: [], entered: [], hit: [], played: [], shake: false, stageSwap: null, sounds: [] };
    const float = (key, text, kind) => v.floats.push({ key: String(key), text, kind });

    for (const e of events) {
        switch (e.type) {
            case 'damage':
                if (e.target === 'face') {
                    float(faceKey(e.channel), `-${e.amount}`, 'dmg');
                    if (e.attacker !== undefined && e.amount >= 5) v.shake = true;
                } else {
                    float(e.target, `-${e.amount}`, 'dmg');
                    v.hit.push(e.target);
                }
                break;
            case 'immune': float(e.uid, 'INMUNE', 'info'); break;
            case 'evade': float(e.uid, 'ESQUIVA', 'info'); break;
            case 'heal': float(e.target === 'face' ? faceKey(e.channel) : e.target, `+${e.amount}`, 'heal'); break;
            case 'buff': float(e.uid, `+${e.atk}/+${e.hp}`, 'buff'); break;
            case 'destroy': float(e.uid, 'KO', 'dmg'); v.hit.push(e.uid); break;
            case 'fatigue': float(faceKey(e.channel), `-${e.amount}`, 'dmg'); break;
            case 'bits': float(faceKey(e.channel), `+${e.amount} bits`, 'bit'); break;
            case 'comeback': float(faceKey(e.channel), '+1 bit', 'bit'); break;
            case 'cast': float('center', cards[e.card]?.name ?? e.card, 'cast'); break;
            case 'turnStart': float('center', e.channel === me ? 'TU TURNO' : 'TURNO RIVAL', 'banner'); break;
            case 'combo': float('center', '¡COMBO! ILLOJUAN', 'banner'); v.shake = true; v.sounds.push('combo'); break;
            case 'stageSet':
                // Solo se anima al echar un escenario (CAP19-F03-AC02); poner el primero no echa a nadie.
                if (e.replaced) { v.stageSwap = { out: e.replaced, in: e.card }; v.sounds.push('stage'); }
                break;
            case 'death': v.dying.push(e.uid); break;
            case 'play': v.played.push({ rarity: cards[e.card]?.rarity ?? 'comun', card: e.card, key: 'center' }); break;
            case 'enter': {
                v.entered.push(e.uid);
                const p = v.played.find((x) => x.key === 'center' && x.card === e.card && !x.unit);
                if (p) Object.assign(p, { key: String(e.uid), unit: true });
                break;
            }
            case 'over': v.sounds.push(e.result === 'win' ? 'win' : 'lose'); break;
        }
    }

    const sounds = new Set(v.sounds);
    if (v.dying.length) sounds.add('ko');
    for (const f of v.floats) {
        if (f.kind === 'dmg') sounds.add(f.key.startsWith('face') ? 'face' : 'hit');
        else if (f.kind === 'heal') sounds.add('heal');
        else if (f.kind === 'bit') sounds.add('bit');
        else if (f.kind === 'buff') sounds.add('buff');
        else if (f.kind === 'cast') sounds.add('play');
        else if (f.kind === 'banner' && !f.text.includes('COMBO')) sounds.add('turn');
    }
    if (v.entered.length) sounds.add('play');
    v.sounds = [...sounds];

    return v;
}

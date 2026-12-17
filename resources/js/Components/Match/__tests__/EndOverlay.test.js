// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import EndOverlay from '../EndOverlay.vue';

const show = (props) => mount(EndOverlay, { props });

describe('fin de la partida', () => {
    it.each([
        ['win', '¡Has ganado!', 'El canal rival se ha quedado sin viewers.'],
        ['lose', 'Has perdido', 'Tu canal se ha quedado sin viewers.'],
        ['draw', 'Empate', 'Los dos canales se han quedado sin viewers a la vez.'],
    ])('CAP08_F01_AC06 %s muestra el resultado, «Otra partida» y «Volver al menú»', (result, title, message) => {
        const wrapper = show({ result });

        expect(wrapper.get('[data-testid=end-title]').text()).toBe(title);
        expect(wrapper.get('[data-testid=end-message]').text()).toBe(message);
        expect(wrapper.findAll('button').map((b) => b.text())).toEqual(['Otra partida', 'Volver al menú']);
    });

    it('CAP08_F01_AC06 TheGrefg: el motivo cambia el mensaje', () => {
        expect(show({ result: 'win', reason: 'grefg' }).get('[data-testid=end-message]').text()).toBe('Tu TheGrefg ha batido el récord.');
        expect(show({ result: 'lose', reason: 'grefg' }).get('[data-testid=end-message]').text()).toBe('El TheGrefg del rival ha batido el récord.');
    });

    it('CAP11_F02_AC01 una victoria con monedas muestra «+N monedas»', () => {
        const wrapper = show({ result: 'win', reward: { coins: 100, dailyCapReached: false } });

        expect(wrapper.get('[data-testid=reward-coins]').text()).toBe('+100 monedas');
        expect(wrapper.find('[data-testid=reward-cap]').exists()).toBe(false);
    });

    it('GAP095 una victoria con sobre ganado lo avisa y derrota o empate no', () => {
        const won = show({ result: 'win', reward: { coins: 0, dailyCapReached: true, pack: 'normal' } });
        expect(won.get('[data-testid=reward-pack]').text()).toBe('+1 sobre Normal sin abrir');
        expect(show({ result: 'lose', reward: { coins: 0, dailyCapReached: false, pack: null } }).find('[data-testid=reward-pack]').exists()).toBe(false);
    });

    it('CAP11_F02_AC02 una victoria sin monedas por el tope avisa de que ya llegó al máximo de hoy', () => {
        const wrapper = show({ result: 'win', reward: { coins: 0, dailyCapReached: true } });

        expect(wrapper.find('[data-testid=reward-coins]').exists()).toBe(false);
        expect(wrapper.get('[data-testid=reward-cap]').text()).toBe('Ya has llegado al máximo de monedas de hoy');
    });

    it.each(['lose', 'draw'])('CAP11_F02_AC03 %s no muestra monedas ni aviso', (result) => {
        const wrapper = show({ result, reward: { coins: 0, dailyCapReached: false } });

        expect(wrapper.find('[data-testid=reward-coins]').exists()).toBe(false);
        expect(wrapper.find('[data-testid=reward-cap]').exists()).toBe(false);
    });

    it.each(['win', 'lose', 'draw'])('CAP13_F01_AC01 %s muestra «+N XP»', (result) => {
        expect(show({ result, xp: 45 }).get('[data-testid=reward-xp]').text()).toBe('+45 XP');
        expect(show({ result }).find('[data-testid=reward-xp]').exists()).toBe(false);
    });

    it('CAP13_F01_AC03 una subida de nivel muestra «¡Nivel N!» y las monedas del nivel', () => {
        const wrapper = show({ result: 'win', levelUp: { from: 1, level: 2, levels: [2], coins: 200 } });

        expect(wrapper.get('[data-testid=level-up]').text()).toBe('¡Nivel 2!');
        expect(wrapper.get('[data-testid=level-up-coins]').text()).toBe('+200 monedas por subir de nivel');
        expect(wrapper.find('[data-testid=level-up-count]').exists()).toBe(false);
    });

    it('CAP13_F01_AC03 varios niveles de golpe muestran el último, cuántos son y todas las monedas', () => {
        const wrapper = show({ result: 'win', levelUp: { from: 1, level: 3, levels: [2, 3], coins: 400 } });

        expect(wrapper.get('[data-testid=level-up]').text()).toBe('¡Nivel 3!');
        expect(wrapper.get('[data-testid=level-up-count]').text()).toBe('Has subido 2 niveles');
        expect(wrapper.get('[data-testid=level-up-coins]').text()).toBe('+400 monedas por subir de nivel');
    });

    it('CAP13_F01_AC03 con recompensa 0 celebra el nivel sin monedas; sin subida no muestra nada', () => {
        const zero = show({ result: 'lose', levelUp: { from: 1, level: 2, levels: [2], coins: 0 } });
        expect(zero.get('[data-testid=level-up]').text()).toBe('¡Nivel 2!');
        expect(zero.find('[data-testid=level-up-coins]').exists()).toBe(false);

        expect(show({ result: 'win', levelUp: null }).find('[data-testid=level-up]').exists()).toBe(false);
    });

    it('CAP08_F01_AC06 los botones avisan al pulsarlos', async () => {
        const wrapper = show({ result: 'win' });

        await wrapper.get('[data-testid=again]').trigger('click');
        await wrapper.get('[data-testid=back]').trigger('click');

        expect(wrapper.emitted('again')).toHaveLength(1);
        expect(wrapper.emitted('back')).toHaveLength(1);
    });

    it('CAP14_F01_AC05 lista los logros nuevos y no muestra nada si no hay', () => {
        const achievements = [{ slug: 'victoria_dificil', name: 'Duro de roer', icon: 'x', reward: 250 }, { slug: 'primera_victoria', name: 'Primera victoria', icon: 'y', reward: 100 }];

        expect(show({ result: 'win', achievements }).findAll('[data-testid=achievement]').map((a) => a.text())).toEqual(['Logro: Duro de roer (+250)', 'Logro: Primera victoria (+100)']);
        expect(show({ result: 'win' }).find('[data-testid=achievement]').exists()).toBe(false);
    });

    it('CAP18_F03_AC03 entre amigos: «Revancha» y «Volver al menú», sin «Otra partida», y «Revancha» avisa al pulsarla', async () => {
        const wrapper = show({ result: 'draw', friend: true, rivalNick: 'Luis' });

        expect(wrapper.findAll('button').map((b) => b.text())).toEqual(['Revancha', 'Volver al menú']);
        expect(wrapper.get('[data-testid=end-title]').text()).toBe('Empate');
        await wrapper.get('[data-testid=rematch]').trigger('click');
        expect(wrapper.emitted('rematch')).toHaveLength(1);
    });

    it('CAP18_F03_AC04 con el rival eliminado: «Jugador eliminado» en gris, como texto, y sin poder pedir la revancha', () => {
        const wrapper = show({ result: 'win', friend: true, rivalNick: 'Jugador eliminado', rivalDeleted: true });

        expect(wrapper.get('[data-testid=end-rival]').text()).toBe('Contra Jugador eliminado');
        expect(wrapper.get('[data-testid=end-rival]').attributes('style')).toContain('--muted');
        expect(wrapper.find('a').exists()).toBe(false);
        expect(wrapper.get('[data-testid=rematch]').attributes('disabled')).toBeDefined();
        expect(wrapper.get('[data-testid=rematch-unavailable]').text()).toBe('Jugador eliminado: no se puede pedir la revancha');
        expect(show({ result: 'win', friend: true, rivalNick: 'Luis' }).find('[data-testid=rematch-unavailable]').exists()).toBe(false);
        expect(show({ result: 'win', friend: true, rivalNick: 'Luis' }).get('[data-testid=end-rival]').attributes('style')).toBeUndefined();
    });

    it('CAP23_F01_AC01 cifras: muestra turnos, daño y cartas jugadas', () => {
        const wrapper = show({ result: 'win', summary: { turns: 7, damage: 22, cardsPlayed: 9, topDamageSource: null } });

        expect(wrapper.findAll('[data-testid=end-stats] li').map((li) => li.text())).toEqual(['7 turnos', '22 daño', '9 cartas jugadas']);
        expect(show({ result: 'win' }).find('[data-testid=end-stats]').exists()).toBe(false);
    });

    it('CAP23_F01_AC02 recompensas: monedas, XP y barra de nivel', () => {
        const wrapper = show({ result: 'win', xp: 45, reward: { coins: 100, dailyCapReached: false }, progress: { level: 2, into: 50, needed: 200, ratio: 0.25, max: false } });

        expect(wrapper.get('[data-testid=reward-coins]').text()).toBe('+100 monedas');
        expect(wrapper.get('[data-testid=reward-xp]').text()).toBe('+45 XP');
        expect(wrapper.get('[data-testid=end-level]').text()).toContain('Nivel 2');
        expect(wrapper.get('[data-testid=end-level-xp]').text()).toBe('50/200 XP');
        expect(wrapper.get('[role=progressbar]').attributes('aria-valuenow')).toBe('25');
    });

    it('CAP23_F01_AC03 la derrota es amable y dice qué carta hizo más daño', () => {
        const wrapper = show({ result: 'lose', rivalViewers: 3, topCardName: 'Xokas' });

        expect(wrapper.get('[data-testid=end-message]').text()).toBe('Casi. Al rival le quedaban 3 viewers.');
        expect(wrapper.get('[data-testid=end-top-damage]').text()).toBe('La carta que más daño te hizo: Xokas');
        expect(show({ result: 'win', topCardName: 'Xokas' }).find('[data-testid=end-top-damage]').exists()).toBe(false);
    });

    it('CAP23_F01_AC04 otra partida: «Otra partida» avisa para repetir mazo y dificultad', async () => {
        const wrapper = show({ result: 'lose' });

        await wrapper.get('[data-testid=again]').trigger('click');
        expect(wrapper.emitted('again')).toHaveLength(1);
    });

    it('CAP23_F01_AC05 movimiento reducido: sin rebote ni brillo', () => {
        const original = window.matchMedia;
        try {
            window.matchMedia = () => ({ matches: true });
            expect(show({ result: 'win' }).get('[data-testid=end-box]').classes()).not.toContain('res-fx');
            window.matchMedia = () => ({ matches: false });
            expect(show({ result: 'win' }).get('[data-testid=end-box]').classes()).toContain('res-fx');
        } finally {
            window.matchMedia = original;
        }
    });

    it('CAP23 v0.6/41 la victoria se ve como el diseño: título grande, turno, recompensas con icono y botón discontinuo', () => {
        const wrapper = show({ result: 'win', xp: 120, reward: { coins: 60, dailyCapReached: false }, summary: { turns: 9, cardsPlayed: 11, damage: 34 }, progress: { level: 6, into: 340, needed: 500, ratio: 0.68, max: false } });

        expect(wrapper.get('[data-testid=end-banner]').text()).toBe('VICTORIA');
        expect(wrapper.get('[data-testid=end-turn]').text()).toBe('Has ganado en el turno 9');
        expect(wrapper.get('[data-testid=reward-xp]').find('[data-icon=star]').exists()).toBe(true);
        expect(wrapper.get('[data-testid=end-level-xp]').text()).toBe('340/500 XP');
        expect(wrapper.get('[data-testid=back]').classes()).toContain('res-back');
    });

    it('CAP23 v0.6/41 la derrota muestra «DERROTA» y «Lo que te ganó»', () => {
        const wrapper = show({ result: 'lose', topCardName: 'TheGrefg' });

        expect(wrapper.get('[data-testid=end-banner]').text()).toBe('DERROTA');
        expect(wrapper.text()).toContain('Lo que te ganó');
    });
});

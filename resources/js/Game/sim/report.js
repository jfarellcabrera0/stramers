// Informe de equilibrio: partidas Normal contra Normal con semilla. Lee el catálogo del JSON de la siembra
// (no necesita servidor) y escribe docs/tech/equilibrio.md. Uso: npm run sim:report -- --games 4000 --seed 1 [--stage on|off]
import { readFileSync, writeFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { STAGE_ONLY } from '../engine/mechanics.js';
import { simulate } from './simulate.js';

const ROOT = new URL('../../../../', import.meta.url);
export const CATALOG_PATH = fileURLToPath(new URL('database/data/cartas.json', ROOT));
export const REPORT_PATH = fileURLToPath(new URL('docs/tech/equilibrio.md', ROOT));

const pct = (w, g) => (g ? `${((100 * w) / g).toFixed(1)} %` : '—');

/** Datos del informe: tasa de quien empieza y, por carta obtenible, victorias en mazo y jugada. */
export function buildReport(cards, { games = 4000, seed = 1, stage = false } = {}) {
    const result = simulate(cards, { games, seed, stage });
    const finished = games - result.capped;
    const rows = cards
        .filter((c) => c.obtainable && (stage || !STAGE_ONLY.has(c.slug))) // sin el experimento, los escenarios nuevos no se juegan
        .map((c) => {
            const s = result.stats[c.slug] || { deckG: 0, deckW: 0, playG: 0, playW: 0 };

            return { slug: c.slug, name: c.name, rarity: c.rarity, cost: c.cost, ...s };
        });

    return {
        games,
        seed,
        stage,
        ...result,
        stagePlayedPct: finished ? (100 * result.stageGames) / finished : 0,
        stageReplacedPerGame: finished ? result.stageReplaced / finished : 0,
        rows,
    };
}

/** Markdown determinista (sin fechas): la misma semilla da el mismo texto. */
export function formatReport(r) {
    const lines = [
        '# Informe de equilibrio',
        '',
        `Generado con \`npm run sim:report -- --games ${r.games} --seed ${r.seed} --stage ${r.stage ? 'on' : 'off'}\` (${r.stage ? 'con' : 'sin'} escenarios, IA Normal contra IA Normal, catálogo de \`database/data/cartas.json\`).`,
        '',
        '## Quien empieza',
        '',
        `- Partidas: ${r.games} (decididas: ${r.decided}, empates: ${r.draws}, cortadas por límite de turnos: ${r.capped}).`,
        `- Victorias de quien empieza: ${(100 * r.firstWinRate).toFixed(1)} %.`,
        `- Duración media: ${r.avgTurns.toFixed(1)} turnos.`,
        `- Partidas con algún escenario: ${r.stagePlayedPct.toFixed(1)} %.`,
        `- Escenarios echados por partida: ${r.stageReplacedPerGame.toFixed(2)}.`,
        '',
        '## Cómo leerlo',
        '',
        '- **Mazos con la carta:** mazos de canal (en partidas decididas) que llevaban la carta, y la tasa de victoria de ese canal.',
        '- **Canales que la jugaron:** canales (en partidas decididas) que llegaron a jugar la carta, y su tasa de victoria.',
        '- Cada partida cuenta una vez por canal: una misma partida puede contar hasta dos veces para una carta, una por cada canal.',
        '- Twitch cuenta como jugada aunque no esté en el mazo, porque se la da gratis a quien no empieza; su tasa mezcla carta y ventaja.',
        '- Una tasa cercana al 50 % es equilibrio; con pocas partidas la tasa es poco fiable.',
        '- La tasa de la carta jugada suele ser mayor que la de mazo: jugarla indica que la partida va bien.',
        '',
        '## Por carta obtenible',
        '',
        '| Carta | Rareza | Coste | Mazos con la carta | Victoria en mazo | Canales que la jugaron | Victoria jugada |',
        '|---|---|---|---|---|---|---|',
        ...r.rows.map(
            (c) =>
                `| ${c.name} (\`${c.slug}\`) | ${c.rarity} | ${c.cost} | ${c.deckG} | ${pct(c.deckW, c.deckG)} | ${c.playG} | ${pct(c.playW, c.playG)} |`,
        ),
        '',
    ];

    return lines.join('\n');
}

function arg(argv, name, fallback) {
    const i = argv.indexOf(`--${name}`);

    return i >= 0 ? Number(argv[i + 1]) : fallback;
}

/** `--stage on|off`; sin la opción, el informe sale con y sin escenarios (primero sin). */
function stageModes(argv) {
    const i = argv.indexOf('--stage');
    if (i < 0) return [false, true];

    return [argv[i + 1] === 'on'];
}

function main(argv) {
    const cards = JSON.parse(readFileSync(CATALOG_PATH, 'utf8'));
    const options = { games: arg(argv, 'games', 4000), seed: arg(argv, 'seed', 1) };
    const text = stageModes(argv)
        .map((stage) => formatReport(buildReport(cards, { ...options, stage })))
        .join('\n');
    console.log(text);
    writeFileSync(REPORT_PATH, text);
}

if (process.argv[1] && fileURLToPath(import.meta.url) === process.argv[1]) main(process.argv.slice(2));

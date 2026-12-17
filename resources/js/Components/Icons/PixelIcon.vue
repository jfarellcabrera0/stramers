<script setup>
import { computed } from 'vue';

// Juego único de iconos pixelados (CAP21-F02-AC04): mapas de 8×8 píxeles lógicos en un lienzo SVG de 16×16.
// Un concepto, un icono: bits, viewers, daño, vida y monedas se dibujan siempre desde aquí.
const props = defineProps({
    name: { type: String, required: true },
    size: { type: Number, default: 24 },
});

const MAPS = {
    bits: ['########', '#......#', '#.####.#', '#.#..#.#', '#.#..#.#', '#.####.#', '#......#', '########'],
    viewers: ['..####..', '..####..', '..####..', '...##...', '.######.', '########', '########', '########'],
    atk: ['......##', '.....###', '....###.', '#..###..', '.####...', '..##....', '.#.##...', '#...#...'],
    hp: ['.##..##.', '########', '########', '########', '.######.', '..####..', '...##...', '........'],
    coins: ['..####..', '.######.', '###..###', '##.##.##', '##.##.##', '###..###', '.######.', '..####..'],
    star: ['...##...', '...##...', '########', '.######.', '..####..', '.######.', '.##..##.', '##....##'],
    sound: ['...#....', '..##.#..', '####..#.', '####.#.#', '####.#.#', '####..#.', '..##.#..', '...#....'],
    mute: ['...#....', '..##.#.#', '####..#.', '####..#.', '####.#.#', '####....', '..##....', '...#....'],
    exit: ['.####...', '.#......', '.#..#...', '.#..##..', '.#.#####', '.#..##..', '.#..#...', '.####...'],
};

const path = computed(() =>
    (MAPS[props.name] ?? [])
        .flatMap((row, y) => [...row].map((c, x) => (c === '#' ? `M${x * 2} ${y * 2}h2v2h-2z` : '')))
        .join(''),
);
</script>

<template>
    <svg :width="size" :height="size" viewBox="0 0 16 16" fill="currentColor" shape-rendering="crispEdges" aria-hidden="true" :data-icon="name" data-testid="pixel-icon">
        <path :d="path" />
    </svg>
</template>

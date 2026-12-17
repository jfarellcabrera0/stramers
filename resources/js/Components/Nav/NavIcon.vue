<script setup>
import { computed } from 'vue';

// Iconos pixelados: mapas de 8×8 píxeles lógicos en un lienzo SVG de 16×16 (cada píxel mide 2).
const props = defineProps({
    name: { type: String, required: true },
    size: { type: Number, default: 24 },
});

const MAPS = {
    menu: ['...##...', '..####..', '.######.', '########', '.##..##.', '.##..##.', '.##..##.', '.######.'],
    collection: ['........', '.###.###', '.#.#.#.#', '.###.###', '........', '.###.###', '.#.#.#.#', '.###.###'],
    decks: ['.######.', '.#....#.', '###.####', '#.#....#', '#.#.##.#', '#.#.##.#', '#.#....#', '.######.'],
    shop: ['..####..', '..#..#..', '.######.', '########', '########', '########', '########', '.######.'],
    friends: ['.##..##.', '.##..##.', '........', '####.###', '####.###', '####.###', '####.###', '#..#.#..'],
    more: ['........', '........', '........', '##.##.##', '##.##.##', '........', '........', '........'],
};

const path = computed(() =>
    (MAPS[props.name] ?? [])
        .flatMap((row, y) => [...row].map((c, x) => (c === '#' ? `M${x * 2} ${y * 2}h2v2h-2z` : '')))
        .join(''),
);
</script>

<template>
    <svg :width="size" :height="size" viewBox="0 0 16 16" fill="currentColor" shape-rendering="crispEdges" aria-hidden="true" data-testid="nav-icon">
        <path :d="path" />
    </svg>
</template>

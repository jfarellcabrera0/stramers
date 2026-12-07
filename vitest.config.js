import { fileURLToPath } from 'node:url';
import vue from '@vitejs/plugin-vue';
import { defineConfig } from 'vitest/config';

// Tests de JavaScript (OT-003). El motor, la IA y la simulación no necesitan DOM; los componentes Vue
// declaran `// @vitest-environment happy-dom` en su fichero.
export default defineConfig({
    plugins: [vue()],
    resolve: { alias: { '@': fileURLToPath(new URL('./resources/js', import.meta.url)) } },
    test: {
        include: ['resources/js/**/__tests__/**/*.test.js', 'resources/css/__tests__/**/*.test.js'],
        environment: 'node',
    },
});

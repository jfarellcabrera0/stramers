import { defineConfig } from 'vitest/config';

// Tests de JavaScript (OT-003). Los del motor, la IA y la simulación no necesitan DOM.
export default defineConfig({
    test: {
        include: ['resources/js/**/__tests__/**/*.test.js'],
        environment: 'node',
    },
});

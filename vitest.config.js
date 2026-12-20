import { defineConfig } from 'vitest/config';
import viteConfig from './vite.config.js';

export default defineConfig({
    resolve: viteConfig.resolve,
    test: {
        include: ['tests/js/**/*.test.js'],
        environment: 'jsdom',
        restoreMocks: true,
        unstubGlobals: true,
    },
});

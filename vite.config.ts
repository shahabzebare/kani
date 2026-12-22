import { fileURLToPath } from 'node:url';

import inertia from '@inertiajs/vite';
import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vitest/config';

export default defineConfig({
    plugins: [laravel({ input: 'resources/js/app.tsx', refresh: true }), inertia({ ssr: false }), react()],
    resolve: {
        alias: { '@': fileURLToPath(new URL('resources/js', import.meta.url)) },
    },
    build: {
        rolldownOptions: {
            output: {
                codeSplitting: {
                    // Changes only when a library is updated, so it stays in the browser's cache between releases.
                    groups: [{ name: 'vendor', test: /node_modules[\\/](react|react-dom|scheduler|@inertiajs|es-toolkit|laravel-precognition)[\\/]/ }],
                },
            },
        },
    },
    test: {
        environment: 'jsdom',
        include: ['tests/js/**/*.test.{ts,tsx}', 'Modules/*/tests/js/**/*.test.{ts,tsx}'],
        setupFiles: ['tests/js/setup.ts'],
    },
});

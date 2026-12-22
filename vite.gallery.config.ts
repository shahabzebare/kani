import { fileURLToPath } from 'node:url';

import react from '@vitejs/plugin-react';
import { defineConfig } from 'vite';

const path = (relative: string): string => fileURLToPath(new URL(relative, import.meta.url));

/** The component gallery: the real components with sample data, and no server behind them. */
export default defineConfig({
    root: path('resources/gallery'),
    base: './',
    publicDir: false,
    plugins: [react()],
    resolve: {
        alias: {
            '@': path('resources/js'),
            '@inertiajs/react': path('resources/gallery/inertia.tsx'),
        },
    },
    build: { outDir: path('dist-gallery'), emptyOutDir: true },
});
